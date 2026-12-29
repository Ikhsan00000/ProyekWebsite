<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
requireLogin();

$error = '';
$keyword = trim($_GET['keyword'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$form = [
    'kode_peminjaman'     => 'PJM-' . date('His'),
    'id_anggota'          => 0,
    'id_buku'             => 0,
    'jumlah'              => 1,
    'tanggal_pinjam'      => date('Y-m-d'),
    'tanggal_jatuh_tempo' => date('Y-m-d', strtotime('+7 days')),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // 1. Proses catat peminjaman baru
    if ($aksi === 'pinjam') {
        $form['kode_peminjaman']     = trim($_POST['kode_peminjaman'] ?? '');
        $form['id_anggota']          = (int) ($_POST['id_anggota'] ?? 0);
        $form['id_buku']             = (int) ($_POST['id_buku'] ?? 0);
        $form['jumlah']              = (int) ($_POST['jumlah'] ?? 1);
        $form['tanggal_pinjam']      = trim($_POST['tanggal_pinjam'] ?? '');
        $form['tanggal_jatuh_tempo'] = trim($_POST['tanggal_jatuh_tempo'] ?? '');

        if ($form['kode_peminjaman'] === '' || $form['id_anggota'] <= 0 || $form['id_buku'] <= 0 || $form['tanggal_pinjam'] === '' || $form['tanggal_jatuh_tempo'] === '') {
            $error = 'Semua field peminjaman wajib diisi.';
        } elseif ($form['jumlah'] < 1) {
            $error = 'Jumlah buku yang dipinjam minimal 1.';
        } elseif ($form['tanggal_jatuh_tempo'] < $form['tanggal_pinjam']) {
            $error = 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                // Cek kode peminjaman unik
                $cekKode = mysqli_prepare($conn, "SELECT id_peminjaman FROM peminjaman WHERE kode_peminjaman = ? LIMIT 1");
                mysqli_stmt_bind_param($cekKode, 's', $form['kode_peminjaman']);
                mysqli_stmt_execute($cekKode);
                mysqli_stmt_store_result($cekKode);
                $kodeAda = mysqli_stmt_num_rows($cekKode) > 0;
                mysqli_stmt_close($cekKode);

                if ($kodeAda) {
                    throw new Exception('Kode peminjaman sudah digunakan.');
                }

                // Cek status anggota aktif
                $cekAgt = mysqli_prepare($conn, "SELECT status FROM anggota WHERE id_anggota = ? LIMIT 1");
                mysqli_stmt_bind_param($cekAgt, 'i', $form['id_anggota']);
                mysqli_stmt_execute($cekAgt);
                $resAgt = mysqli_stmt_get_result($cekAgt);
                $dataAgt = mysqli_fetch_assoc($resAgt);
                mysqli_stmt_close($cekAgt);

                if (!$dataAgt || $dataAgt['status'] !== 'Aktif') {
                    throw new Exception('Anggota tidak valid atau sedang nonaktif.');
                }

                // Cek & kurangi stok buku secara atomik
                $updStok = mysqli_prepare($conn, "UPDATE buku SET stok = stok - ? WHERE id_buku = ? AND stok >= ?");
                mysqli_stmt_bind_param($updStok, 'iii', $form['jumlah'], $form['id_buku'], $form['jumlah']);
                mysqli_stmt_execute($updStok);
                $affectedStok = mysqli_stmt_affected_rows($updStok);
                mysqli_stmt_close($updStok);

                if ($affectedStok !== 1) {
                    throw new Exception('Stok buku tidak mencukupi untuk peminjaman ini.');
                }

                // Simpan transaksi peminjaman
                $idUser = (int) $_SESSION['user_id'];
                $insPjm = mysqli_prepare(
                    $conn,
                    "INSERT INTO peminjaman (kode_peminjaman, id_anggota, id_buku, id_user, jumlah, tanggal_pinjam, tanggal_jatuh_tempo, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'Dipinjam')"
                );
                mysqli_stmt_bind_param(
                    $insPjm,
                    'siiiiss',
                    $form['kode_peminjaman'],
                    $form['id_anggota'],
                    $form['id_buku'],
                    $idUser,
                    $form['jumlah'],
                    $form['tanggal_pinjam'],
                    $form['tanggal_jatuh_tempo']
                );

                if (!mysqli_stmt_execute($insPjm)) {
                    mysqli_stmt_close($insPjm);
                    throw new Exception('Gagal menyimpan transaksi peminjaman.');
                }
                mysqli_stmt_close($insPjm);

                mysqli_commit($conn);
                setFlash('success', 'Transaksi peminjaman berhasil dicatat dan stok buku diperbarui.');
                header('Location: peminjaman.php');
                exit;
            } catch (Exception $ex) {
                mysqli_rollback($conn);
                $error = $ex->getMessage();
            }
        }
    }

    // 2. Proses pengembalian buku (hitung denda Rp 1.000/hari + kembalikan stok)
    if ($aksi === 'kembalikan') {
        $idPinjam = (int) ($_POST['id_peminjaman'] ?? 0);

        mysqli_begin_transaction($conn);
        try {
            $stmtGet = mysqli_prepare(
                $conn,
                "SELECT id_buku, jumlah, tanggal_jatuh_tempo, status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE"
            );
            mysqli_stmt_bind_param($stmtGet, 'i', $idPinjam);
            mysqli_stmt_execute($stmtGet);
            $resGet = mysqli_stmt_get_result($stmtGet);
            $pjm = mysqli_fetch_assoc($resGet);
            mysqli_stmt_close($stmtGet);

            if (!$pjm || $pjm['status'] !== 'Dipinjam') {
                throw new Exception('Transaksi peminjaman tidak valid atau sudah dikembalikan.');
            }

            $tglKembali = date('Y-m-d');
            $selisihDetik = strtotime($tglKembali) - strtotime($pjm['tanggal_jatuh_tempo']);
            $hariTelat = ($selisihDetik > 0) ? (int) floor($selisihDetik / 86400) : 0;
            $denda = $hariTelat * 1000;

            $updPjm = mysqli_prepare(
                $conn,
                "UPDATE peminjaman SET tanggal_kembali = ?, denda = ?, status = 'Dikembalikan' WHERE id_peminjaman = ?"
            );
            mysqli_stmt_bind_param($updPjm, 'sii', $tglKembali, $denda, $idPinjam);
            mysqli_stmt_execute($updPjm);
            mysqli_stmt_close($updPjm);

            $updStok = mysqli_prepare($conn, "UPDATE buku SET stok = stok + ? WHERE id_buku = ?");
            mysqli_stmt_bind_param($updStok, 'ii', $pjm['jumlah'], $pjm['id_buku']);
            mysqli_stmt_execute($updStok);
            mysqli_stmt_close($updStok);

            mysqli_commit($conn);
            $pesan = 'Buku berhasil dikembalikan.';
            if ($denda > 0) {
                $pesan .= ' Keterlambatan ' . $hariTelat . ' hari (Denda: ' . formatRupiah($denda) . ').';
            }
            setFlash('success', $pesan);
        } catch (Exception $ex) {
            mysqli_rollback($conn);
            setFlash('error', $ex->getMessage());
        }

        header('Location: peminjaman.php');
        exit;
    }

    // 3. Proses hapus transaksi
    if ($aksi === 'hapus') {
        $idPinjam = (int) ($_POST['id_peminjaman'] ?? 0);

        mysqli_begin_transaction($conn);
        try {
            $stmtGet = mysqli_prepare($conn, "SELECT id_buku, jumlah, status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE");
            mysqli_stmt_bind_param($stmtGet, 'i', $idPinjam);
            mysqli_stmt_execute($stmtGet);
            $resGet = mysqli_stmt_get_result($stmtGet);
            $pjm = mysqli_fetch_assoc($resGet);
            mysqli_stmt_close($stmtGet);

            if (!$pjm) {
                throw new Exception('Data peminjaman tidak ditemukan.');
            }

            // Jika buku masih berstatus Dipinjam, kembalikan stoknya dulu sebelum dihapus
            if ($pjm['status'] === 'Dipinjam') {
                $updStok = mysqli_prepare($conn, "UPDATE buku SET stok = stok + ? WHERE id_buku = ?");
                mysqli_stmt_bind_param($updStok, 'ii', $pjm['jumlah'], $pjm['id_buku']);
                mysqli_stmt_execute($updStok);
                mysqli_stmt_close($updStok);
            }

            $delStmt = mysqli_prepare($conn, "DELETE FROM peminjaman WHERE id_peminjaman = ?");
            mysqli_stmt_bind_param($delStmt, 'i', $idPinjam);
            mysqli_stmt_execute($delStmt);
            mysqli_stmt_close($delStmt);

            mysqli_commit($conn);
            setFlash('success', 'Riwayat peminjaman berhasil dihapus.');
        } catch (Exception $ex) {
            mysqli_rollback($conn);
            setFlash('error', $ex->getMessage());
        }

        header('Location: peminjaman.php');
        exit;
    }
}

// Ambil anggota aktif & buku dengan stok > 0 untuk form peminjaman
$anggotaAktif = [];
$resAnggota = mysqli_query($conn, "SELECT id_anggota, kode_anggota, nama_anggota FROM anggota WHERE status = 'Aktif' ORDER BY nama_anggota ASC");
if ($resAnggota) {
    while ($row = mysqli_fetch_assoc($resAnggota)) {
        $anggotaAktif[] = $row;
    }
}

$bukuTersedia = [];
$resBuku = mysqli_query($conn, "SELECT id_buku, kode_buku, judul, stok FROM buku WHERE stok > 0 ORDER BY judul ASC");
if ($resBuku) {
    while ($row = mysqli_fetch_assoc($resBuku)) {
        $bukuTersedia[] = $row;
    }
}

// Query daftar peminjaman dengan pencarian & filter status
$like = '%' . $keyword . '%';
$validStatus = in_array($statusFilter, ['Dipinjam', 'Dikembalikan'], true);

if ($validStatus) {
    $sqlList = "SELECT p.*, a.kode_anggota, a.nama_anggota, b.kode_buku, b.judul, u.nama_lengkap AS nama_petugas
                FROM peminjaman p
                JOIN anggota a ON p.id_anggota = a.id_anggota
                JOIN buku b ON p.id_buku = b.id_buku
                LEFT JOIN users u ON p.id_user = u.id_user
                WHERE (p.kode_peminjaman LIKE ? OR a.nama_anggota LIKE ? OR b.judul LIKE ?)
                  AND p.status = ?
                ORDER BY p.id_peminjaman DESC";
    $stmtList = mysqli_prepare($conn, $sqlList);
    mysqli_stmt_bind_param($stmtList, 'ssss', $like, $like, $like, $statusFilter);
} else {
    $sqlList = "SELECT p.*, a.kode_anggota, a.nama_anggota, b.kode_buku, b.judul, u.nama_lengkap AS nama_petugas
                FROM peminjaman p
                JOIN anggota a ON p.id_anggota = a.id_anggota
                JOIN buku b ON p.id_buku = b.id_buku
                LEFT JOIN users u ON p.id_user = u.id_user
                WHERE (p.kode_peminjaman LIKE ? OR a.nama_anggota LIKE ? OR b.judul LIKE ?)
                ORDER BY p.id_peminjaman DESC";
    $stmtList = mysqli_prepare($conn, $sqlList);
    mysqli_stmt_bind_param($stmtList, 'sss', $like, $like, $like);
}

mysqli_stmt_execute($stmtList);
$resList = mysqli_stmt_get_result($stmtList);
$peminjamanList = [];
while ($row = mysqli_fetch_assoc($resList)) {
    $peminjamanList[] = $row;
}
mysqli_stmt_close($stmtList);

renderAdminHeader('Peminjaman & Pengembalian', 'peminjaman');
?>

<section class="page-section">
    <div class="page-header">
        <div>
            <h1>Peminjaman &amp; Pengembalian Buku</h1>
            <p class="page-subtitle">Catat transaksi peminjaman, pengembalian, serta perhitungan denda otomatis (Rp 1.000/hari).</p>
        </div>
    </div>

    <?php if ($error !== '') : ?>
        <div class="alert alert-error" role="alert"><?= e($error); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom: 1.5rem;">
        <h2 class="card-title">Catat Peminjaman Baru</h2>
        <form method="POST" action="peminjaman.php">
            <input type="hidden" name="aksi" value="pinjam">

            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_peminjaman">Kode Peminjaman *</label>
                    <input type="text" id="kode_peminjaman" name="kode_peminjaman" value="<?= e($form['kode_peminjaman']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_anggota">Anggota Peminjam *</label>
                    <select id="id_anggota" name="id_anggota" required>
                        <option value="">-- Pilih Anggota Aktif --</option>
                        <?php foreach ($anggotaAktif as $agt) : ?>
                            <option value="<?= (int) $agt['id_anggota']; ?>" <?= ($form['id_anggota'] === (int) $agt['id_anggota']) ? 'selected' : ''; ?>>
                                <?= e($agt['kode_anggota'] . ' - ' . $agt['nama_anggota']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_buku">Buku yang Dipinjam *</label>
                    <select id="id_buku" name="id_buku" required>
                        <option value="">-- Pilih Buku Tersedia --</option>
                        <?php foreach ($bukuTersedia as $bk) : ?>
                            <option value="<?= (int) $bk['id_buku']; ?>" <?= ($form['id_buku'] === (int) $bk['id_buku']) ? 'selected' : ''; ?>>
                                <?= e($bk['kode_buku'] . ' - ' . $bk['judul'] . ' (Stok: ' . $bk['stok'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jumlah">Jumlah Pinjam *</label>
                    <input type="number" id="jumlah" name="jumlah" min="1" value="<?= (int) $form['jumlah']; ?>" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_pinjam">Tanggal Pinjam *</label>
                    <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" value="<?= e($form['tanggal_pinjam']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="tanggal_jatuh_tempo">Tanggal Jatuh Tempo *</label>
                    <input type="date" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" value="<?= e($form['tanggal_jatuh_tempo']); ?>" required>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Catat Peminjaman</button>
            </div>
        </form>
    </div>

    <form method="GET" action="peminjaman.php" class="filter-bar">
        <input type="text" name="keyword" placeholder="Cari kode transaksi, nama anggota, atau judul buku..." value="<?= e($keyword); ?>">
        <select name="status" aria-label="Filter Status Peminjaman">
            <option value="">-- Semua Status --</option>
            <option value="Dipinjam" <?= ($statusFilter === 'Dipinjam') ? 'selected' : ''; ?>>Dipinjam</option>
            <option value="Dikembalikan" <?= ($statusFilter === 'Dikembalikan') ? 'selected' : ''; ?>>Dikembalikan</option>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($keyword !== '' || $statusFilter !== '') : ?>
            <a href="peminjaman.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Anggota</th>
                    <th>Buku</th>
                    <th>Jml</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Tgl Kembali</th>
                    <th>Denda</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($peminjamanList)) : ?>
                    <tr>
                        <td colspan="10" class="empty-state">Belum ada data transaksi peminjaman.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($peminjamanList as $pjm) : ?>
                        <tr>
                            <td>
                                <strong><?= e($pjm['kode_peminjaman']); ?></strong><br>
                                <small class="form-hint">Oleh: <?= e($pjm['nama_petugas'] ?? '-'); ?></small>
                            </td>
                            <td>
                                <?= e($pjm['nama_anggota']); ?><br>
                                <small class="form-hint"><?= e($pjm['kode_anggota']); ?></small>
                            </td>
                            <td>
                                <?= e($pjm['judul']); ?><br>
                                <small class="form-hint"><?= e($pjm['kode_buku']); ?></small>
                            </td>
                            <td><?= (int) $pjm['jumlah']; ?></td>
                            <td><?= formatTanggal($pjm['tanggal_pinjam']); ?></td>
                            <td><?= formatTanggal($pjm['tanggal_jatuh_tempo']); ?></td>
                            <td><?= formatTanggal($pjm['tanggal_kembali']); ?></td>
                            <td><?= formatRupiah($pjm['denda']); ?></td>
                            <td>
                                <?php if ($pjm['status'] === 'Dipinjam') : ?>
                                    <span class="badge badge-warning">Dipinjam</span>
                                <?php else : ?>
                                    <span class="badge badge-success">Dikembalikan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($pjm['status'] === 'Dipinjam') : ?>
                                        <form
                                            method="POST"
                                            action="peminjaman.php"
                                            class="inline-form"
                                            onsubmit="return confirm('Konfirmasi pengembalian buku ini?');"
                                        >
                                            <input type="hidden" name="aksi" value="kembalikan">
                                            <input type="hidden" name="id_peminjaman" value="<?= (int) $pjm['id_peminjaman']; ?>">
                                            <button type="submit" class="btn btn-success btn-sm">Kembalikan</button>
                                        </form>
                                    <?php endif; ?>

                                    <form
                                        method="POST"
                                        action="peminjaman.php"
                                        class="inline-form"
                                        onsubmit="return confirm('Yakin ingin menghapus data transaksi ini?');"
                                    >
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_peminjaman" value="<?= (int) $pjm['id_peminjaman']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php renderAdminFooter(); ?>
