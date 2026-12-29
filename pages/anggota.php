<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
requireLogin();

$error = '';
$editId = (int) ($_GET['edit'] ?? 0);
$keyword = trim($_GET['keyword'] ?? '');

$form = [
    'id_anggota'    => 0,
    'kode_anggota'  => '',
    'nama_anggota'  => '',
    'jenis_kelamin' => 'Laki-laki',
    'no_telepon'    => '',
    'alamat'        => '',
    'status'        => 'Aktif',
];

// Jika mode edit, muat data anggota
if ($editId > 0) {
    $stmtGet = mysqli_prepare($conn, "SELECT * FROM anggota WHERE id_anggota = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtGet, 'i', $editId);
    mysqli_stmt_execute($stmtGet);
    $resGet = mysqli_stmt_get_result($stmtGet);
    $rowEdit = mysqli_fetch_assoc($resGet);
    mysqli_stmt_close($stmtGet);

    if ($rowEdit) {
        $form = [
            'id_anggota'    => (int) $rowEdit['id_anggota'],
            'kode_anggota'  => $rowEdit['kode_anggota'],
            'nama_anggota'  => $rowEdit['nama_anggota'],
            'jenis_kelamin' => $rowEdit['jenis_kelamin'],
            'no_telepon'    => $rowEdit['no_telepon'],
            'alamat'        => $rowEdit['alamat'],
            'status'        => $rowEdit['status'],
        ];
    } else {
        setFlash('error', 'Data anggota tidak ditemukan.');
        header('Location: anggota.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $idHapus = (int) ($_POST['id_anggota'] ?? 0);

        $stmtCek = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE id_anggota = ?");
        mysqli_stmt_bind_param($stmtCek, 'i', $idHapus);
        mysqli_stmt_execute($stmtCek);
        $resCek = mysqli_stmt_get_result($stmtCek);
        $rowCek = mysqli_fetch_assoc($resCek);
        mysqli_stmt_close($stmtCek);

        if ((int) ($rowCek['total'] ?? 0) > 0) {
            setFlash('error', 'Anggota tidak dapat dihapus karena masih memiliki riwayat peminjaman.');
        } else {
            $stmtDel = mysqli_prepare($conn, "DELETE FROM anggota WHERE id_anggota = ?");
            mysqli_stmt_bind_param($stmtDel, 'i', $idHapus);
            if (mysqli_stmt_execute($stmtDel)) {
                setFlash('success', 'Data anggota berhasil dihapus.');
            } else {
                setFlash('error', 'Gagal menghapus data anggota.');
            }
            mysqli_stmt_close($stmtDel);
        }

        header('Location: anggota.php');
        exit;
    }

    if ($aksi === 'simpan') {
        $idAnggota    = (int) ($_POST['id_anggota'] ?? 0);
        $kodeAnggota  = trim($_POST['kode_anggota'] ?? '');
        $namaAnggota  = trim($_POST['nama_anggota'] ?? '');
        $jenisKelamin = $_POST['jenis_kelamin'] ?? 'Laki-laki';
        $noTelepon    = trim($_POST['no_telepon'] ?? '');
        $alamat       = trim($_POST['alamat'] ?? '');
        $status       = $_POST['status'] ?? 'Aktif';

        $form = [
            'id_anggota'    => $idAnggota,
            'kode_anggota'  => $kodeAnggota,
            'nama_anggota'  => $namaAnggota,
            'jenis_kelamin' => $jenisKelamin,
            'no_telepon'    => $noTelepon,
            'alamat'        => $alamat,
            'status'        => $status,
        ];

        $validJK     = in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true);
        $validStatus = in_array($status, ['Aktif', 'Nonaktif'], true);

        if ($kodeAnggota === '' || $namaAnggota === '' || $noTelepon === '' || $alamat === '') {
            $error = 'Semua kolom wajib diisi.';
        } elseif (!$validJK || !$validStatus) {
            $error = 'Pilihan jenis kelamin atau status tidak valid.';
        } else {
            $cekStmt = mysqli_prepare($conn, "SELECT id_anggota FROM anggota WHERE kode_anggota = ? AND id_anggota != ? LIMIT 1");
            mysqli_stmt_bind_param($cekStmt, 'si', $kodeAnggota, $idAnggota);
            mysqli_stmt_execute($cekStmt);
            mysqli_stmt_store_result($cekStmt);

            if (mysqli_stmt_num_rows($cekStmt) > 0) {
                $error = 'Kode anggota sudah terdaftar.';
                mysqli_stmt_close($cekStmt);
            } else {
                mysqli_stmt_close($cekStmt);

                if ($idAnggota > 0) {
                    $sql = "UPDATE anggota
                            SET kode_anggota = ?, nama_anggota = ?, jenis_kelamin = ?, no_telepon = ?, alamat = ?, status = ?
                            WHERE id_anggota = ?";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'ssssssi', $kodeAnggota, $namaAnggota, $jenisKelamin, $noTelepon, $alamat, $status, $idAnggota);
                    $suksesMsg = 'Data anggota berhasil diperbarui.';
                } else {
                    $sql = "INSERT INTO anggota (kode_anggota, nama_anggota, jenis_kelamin, no_telepon, alamat, status)
                            VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, 'ssssss', $kodeAnggota, $namaAnggota, $jenisKelamin, $noTelepon, $alamat, $status);
                    $suksesMsg = 'Anggota baru berhasil ditambahkan.';
                }

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    setFlash('success', $suksesMsg);
                    header('Location: anggota.php');
                    exit;
                } else {
                    mysqli_stmt_close($stmt);
                    $error = 'Gagal menyimpan data anggota.';
                }
            }
        }
    }
}

// Pencarian anggota menggunakan Prepared Statement (LIKE)
$like = '%' . $keyword . '%';
$stmtList = mysqli_prepare(
    $conn,
    "SELECT * FROM anggota
     WHERE kode_anggota LIKE ? OR nama_anggota LIKE ? OR no_telepon LIKE ?
     ORDER BY id_anggota DESC"
);
mysqli_stmt_bind_param($stmtList, 'sss', $like, $like, $like);
mysqli_stmt_execute($stmtList);
$resList = mysqli_stmt_get_result($stmtList);
$anggotaList = [];
while ($row = mysqli_fetch_assoc($resList)) {
    $anggotaList[] = $row;
}
mysqli_stmt_close($stmtList);

renderAdminHeader('Manajemen Anggota', 'anggota');
?>

<section class="page-section">
    <div class="page-header">
        <div>
            <h1>Manajemen Data Anggota</h1>
            <p class="page-subtitle">Kelola data anggota peminjam buku perpustakaan.</p>
        </div>
    </div>

    <?php if ($error !== '') : ?>
        <div class="alert alert-error" role="alert"><?= e($error); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom: 1.5rem;">
        <h2 class="card-title"><?= ($form['id_anggota'] > 0) ? 'Edit Anggota' : 'Tambah Anggota Baru'; ?></h2>
        <form method="POST" action="anggota.php">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_anggota" value="<?= (int) $form['id_anggota']; ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_anggota">Kode Anggota / NIM *</label>
                    <input type="text" id="kode_anggota" name="kode_anggota" placeholder="Contoh: AGT-004" value="<?= e($form['kode_anggota']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama_anggota">Nama Lengkap *</label>
                    <input type="text" id="nama_anggota" name="nama_anggota" value="<?= e($form['nama_anggota']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin *</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="Laki-laki" <?= ($form['jenis_kelamin'] === 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                        <option value="Perempuan" <?= ($form['jenis_kelamin'] === 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="no_telepon">No. Telepon *</label>
                    <input type="text" id="no_telepon" name="no_telepon" value="<?= e($form['no_telepon']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="status">Status Keanggotaan *</label>
                    <select id="status" name="status" required>
                        <option value="Aktif" <?= ($form['status'] === 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                        <option value="Nonaktif" <?= ($form['status'] === 'Nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="alamat">Alamat *</label>
                    <textarea id="alamat" name="alamat" required><?= e($form['alamat']); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= ($form['id_anggota'] > 0) ? 'Simpan Perubahan' : 'Tambah Anggota'; ?>
                </button>
                <?php if ($form['id_anggota'] > 0) : ?>
                    <a href="anggota.php" class="btn btn-secondary">Batal Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <form method="GET" action="anggota.php" class="filter-bar">
        <input type="text" name="keyword" placeholder="Cari kode, nama, atau no. telepon anggota..." value="<?= e($keyword); ?>">
        <button type="submit" class="btn btn-primary">Cari Anggota</button>
        <?php if ($keyword !== '') : ?>
            <a href="anggota.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Anggota</th>
                    <th>L/P</th>
                    <th>No. Telepon</th>
                    <th>Alamat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($anggotaList)) : ?>
                    <tr>
                        <td colspan="8" class="empty-state">Tidak ada data anggota yang sesuai.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($anggotaList as $index => $agt) : ?>
                        <tr>
                            <td><?= $index + 1; ?></td>
                            <td><strong><?= e($agt['kode_anggota']); ?></strong></td>
                            <td><?= e($agt['nama_anggota']); ?></td>
                            <td><?= e($agt['jenis_kelamin']); ?></td>
                            <td><?= e($agt['no_telepon']); ?></td>
                            <td><?= e($agt['alamat']); ?></td>
                            <td>
                                <?php if ($agt['status'] === 'Aktif') : ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else : ?>
                                    <span class="badge badge-danger">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="anggota.php?edit=<?= (int) $agt['id_anggota']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <form
                                        method="POST"
                                        action="anggota.php"
                                        class="inline-form"
                                        onsubmit="return confirm('Yakin ingin menghapus anggota ini?');"
                                    >
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_anggota" value="<?= (int) $agt['id_anggota']; ?>">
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
