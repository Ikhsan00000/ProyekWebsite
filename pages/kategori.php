<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
requireLogin();

$error = '';
$editId = (int) ($_GET['edit'] ?? 0);
$form = [
    'id_kategori'   => 0,
    'nama_kategori' => '',
    'deskripsi'     => '',
];

// Jika sedang mode edit, ambil data kategori
if ($editId > 0) {
    $stmtGet = mysqli_prepare($conn, "SELECT * FROM kategori WHERE id_kategori = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtGet, 'i', $editId);
    mysqli_stmt_execute($stmtGet);
    $resGet = mysqli_stmt_get_result($stmtGet);
    $katEdit = mysqli_fetch_assoc($resGet);
    mysqli_stmt_close($stmtGet);

    if ($katEdit) {
        $form = [
            'id_kategori'   => (int) $katEdit['id_kategori'],
            'nama_kategori' => $katEdit['nama_kategori'],
            'deskripsi'     => $katEdit['deskripsi'] ?? '',
        ];
    } else {
        setFlash('error', 'Data kategori tidak ditemukan.');
        header('Location: kategori.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $idHapus = (int) ($_POST['id_kategori'] ?? 0);

        $stmtCek = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM buku WHERE id_kategori = ?");
        mysqli_stmt_bind_param($stmtCek, 'i', $idHapus);
        mysqli_stmt_execute($stmtCek);
        $resCek = mysqli_stmt_get_result($stmtCek);
        $rowCek = mysqli_fetch_assoc($resCek);
        mysqli_stmt_close($stmtCek);

        if ((int) ($rowCek['total'] ?? 0) > 0) {
            setFlash('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh data buku.');
        } else {
            $stmtDel = mysqli_prepare($conn, "DELETE FROM kategori WHERE id_kategori = ?");
            mysqli_stmt_bind_param($stmtDel, 'i', $idHapus);
            if (mysqli_stmt_execute($stmtDel)) {
                setFlash('success', 'Kategori berhasil dihapus.');
            } else {
                setFlash('error', 'Gagal menghapus kategori.');
            }
            mysqli_stmt_close($stmtDel);
        }

        header('Location: kategori.php');
        exit;
    }

    if ($aksi === 'simpan') {
        $idKategori   = (int) ($_POST['id_kategori'] ?? 0);
        $namaKategori = trim($_POST['nama_kategori'] ?? '');
        $deskripsi    = trim($_POST['deskripsi'] ?? '');

        $form = [
            'id_kategori'   => $idKategori,
            'nama_kategori' => $namaKategori,
            'deskripsi'     => $deskripsi,
        ];

        if ($namaKategori === '') {
            $error = 'Nama kategori wajib diisi.';
        } else {
            // Cek duplikasi nama kategori
            $cekStmt = mysqli_prepare($conn, "SELECT id_kategori FROM kategori WHERE nama_kategori = ? AND id_kategori != ? LIMIT 1");
            mysqli_stmt_bind_param($cekStmt, 'si', $namaKategori, $idKategori);
            mysqli_stmt_execute($cekStmt);
            mysqli_stmt_store_result($cekStmt);

            if (mysqli_stmt_num_rows($cekStmt) > 0) {
                $error = 'Nama kategori sudah ada.';
                mysqli_stmt_close($cekStmt);
            } else {
                mysqli_stmt_close($cekStmt);

                if ($idKategori > 0) {
                    $stmt = mysqli_prepare($conn, "UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?");
                    mysqli_stmt_bind_param($stmt, 'ssi', $namaKategori, $deskripsi, $idKategori);
                    $suksesMsg = 'Kategori berhasil diperbarui.';
                } else {
                    $stmt = mysqli_prepare($conn, "INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
                    mysqli_stmt_bind_param($stmt, 'ss', $namaKategori, $deskripsi);
                    $suksesMsg = 'Kategori baru berhasil ditambahkan.';
                }

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    setFlash('success', $suksesMsg);
                    header('Location: kategori.php');
                    exit;
                } else {
                    mysqli_stmt_close($stmt);
                    $error = 'Gagal menyimpan data kategori.';
                }
            }
        }
    }
}

// Ambil daftar semua kategori beserta jumlah bukunya
$kategoriList = [];
$sqlList = "SELECT k.*, COUNT(b.id_buku) AS jumlah_buku
            FROM kategori k
            LEFT JOIN buku b ON k.id_kategori = b.id_kategori
            GROUP BY k.id_kategori
            ORDER BY k.nama_kategori ASC";
$resList = mysqli_query($conn, $sqlList);
if ($resList) {
    while ($row = mysqli_fetch_assoc($resList)) {
        $kategoriList[] = $row;
    }
}

renderAdminHeader('Manajemen Kategori', 'kategori');
?>

<section class="page-section">
    <div class="page-header">
        <div>
            <h1>Manajemen Kategori Buku</h1>
            <p class="page-subtitle">Kelola kategori yang terhubung dengan tabel buku.</p>
        </div>
    </div>

    <?php if ($error !== '') : ?>
        <div class="alert alert-error" role="alert"><?= e($error); ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom: 1.5rem;">
        <h2 class="card-title"><?= ($form['id_kategori'] > 0) ? 'Edit Kategori' : 'Tambah Kategori Baru'; ?></h2>
        <form method="POST" action="kategori.php">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_kategori" value="<?= (int) $form['id_kategori']; ?>">

            <div class="form-grid">
                <div class="form-group full-width">
                    <label for="nama_kategori">Nama Kategori *</label>
                    <input type="text" id="nama_kategori" name="nama_kategori" value="<?= e($form['nama_kategori']); ?>" required>
                </div>

                <div class="form-group full-width">
                    <label for="deskripsi">Deskripsi (Opsional)</label>
                    <textarea id="deskripsi" name="deskripsi"><?= e($form['deskripsi']); ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= ($form['id_kategori'] > 0) ? 'Simpan Perubahan' : 'Tambah Kategori'; ?>
                </button>
                <?php if ($form['id_kategori'] > 0) : ?>
                    <a href="kategori.php" class="btn btn-secondary">Batal Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Buku</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($kategoriList)) : ?>
                    <tr>
                        <td colspan="5" class="empty-state">Belum ada data kategori.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($kategoriList as $index => $kat) : ?>
                        <tr>
                            <td><?= $index + 1; ?></td>
                            <td><strong><?= e($kat['nama_kategori']); ?></strong></td>
                            <td><?= $kat['deskripsi'] ? e($kat['deskripsi']) : '<span class="form-hint">-</span>'; ?></td>
                            <td><span class="badge badge-info"><?= (int) $kat['jumlah_buku']; ?> buku</span></td>
                            <td>
                                <div class="table-actions">
                                    <a href="kategori.php?edit=<?= (int) $kat['id_kategori']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <form
                                        method="POST"
                                        action="kategori.php"
                                        class="inline-form"
                                        onsubmit="return confirm('Yakin ingin menghapus kategori ini?');"
                                    >
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_kategori" value="<?= (int) $kat['id_kategori']; ?>">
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
