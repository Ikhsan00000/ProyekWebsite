<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
requireLogin();

$id = (int) ($_GET['id'] ?? $_POST['id_buku'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'ID buku tidak valid.');
    header('Location: dashboard.php');
    exit;
}

// Ambil data buku yang akan diubah
$stmtGet = mysqli_prepare($conn, "SELECT * FROM buku WHERE id_buku = ? LIMIT 1");
mysqli_stmt_bind_param($stmtGet, 'i', $id);
mysqli_stmt_execute($stmtGet);
$resGet = mysqli_stmt_get_result($stmtGet);
$buku = mysqli_fetch_assoc($resGet);
mysqli_stmt_close($stmtGet);

if (!$buku) {
    setFlash('error', 'Data buku tidak ditemukan.');
    header('Location: dashboard.php');
    exit;
}

// Ambil daftar kategori
$kategoriList = [];
$resKat = mysqli_query($conn, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
if ($resKat) {
    while ($row = mysqli_fetch_assoc($resKat)) {
        $kategoriList[] = $row;
    }
}

$error = '';
$form = [
    'kode_buku'    => $buku['kode_buku'],
    'id_kategori'  => (int) $buku['id_kategori'],
    'judul'        => $buku['judul'],
    'penulis'      => $buku['penulis'],
    'penerbit'     => $buku['penerbit'],
    'tahun_terbit' => (string) $buku['tahun_terbit'],
    'stok'         => (string) $buku['stok'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['kode_buku']    = trim($_POST['kode_buku'] ?? '');
    $form['id_kategori']  = (int) ($_POST['id_kategori'] ?? 0);
    $form['judul']        = trim($_POST['judul'] ?? '');
    $form['penulis']      = trim($_POST['penulis'] ?? '');
    $form['penerbit']     = trim($_POST['penerbit'] ?? '');
    $form['tahun_terbit'] = trim($_POST['tahun_terbit'] ?? '');
    $form['stok']         = trim($_POST['stok'] ?? '0');

    $tahun = (int) $form['tahun_terbit'];
    $stok  = (int) $form['stok'];

    if ($form['kode_buku'] === '' || $form['id_kategori'] <= 0 || $form['judul'] === '' || $form['penulis'] === '' || $form['penerbit'] === '') {
        $error = 'Semua field bertanda wajib harus diisi.';
    } elseif ($tahun < 1901 || $tahun > 2155) {
        $error = 'Tahun terbit harus antara 1901 sampai 2155.';
    } elseif (!is_numeric($form['stok']) || $stok < 0) {
        $error = 'Stok buku tidak boleh kurang dari 0.';
    } else {
        // Cek duplikasi kode_buku selain buku yang sedang diedit
        $cekStmt = mysqli_prepare($conn, "SELECT id_buku FROM buku WHERE kode_buku = ? AND id_buku != ? LIMIT 1");
        mysqli_stmt_bind_param($cekStmt, 'si', $form['kode_buku'], $id);
        mysqli_stmt_execute($cekStmt);
        mysqli_stmt_store_result($cekStmt);

        if (mysqli_stmt_num_rows($cekStmt) > 0) {
            $error = 'Kode buku sudah digunakan oleh buku lain.';
            mysqli_stmt_close($cekStmt);
        } else {
            mysqli_stmt_close($cekStmt);

            $adaUploadBaru = isset($_FILES['sampul']) && $_FILES['sampul']['error'] !== UPLOAD_ERR_NO_FILE;
            $sampulBaru = $buku['sampul'];

            if ($adaUploadBaru) {
                $upload = uploadSampul($_FILES['sampul']);
                if (!$upload['status']) {
                    $error = $upload['message'];
                } else {
                    $sampulBaru = $upload['filename'];
                }
            }

            if ($error === '') {
                $sql = "UPDATE buku
                        SET id_kategori = ?, kode_buku = ?, judul = ?, penulis = ?, penerbit = ?, tahun_terbit = ?, stok = ?, sampul = ?
                        WHERE id_buku = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt,
                    'issssiisi',
                    $form['id_kategori'],
                    $form['kode_buku'],
                    $form['judul'],
                    $form['penulis'],
                    $form['penerbit'],
                    $tahun,
                    $stok,
                    $sampulBaru,
                    $id
                );

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    if ($adaUploadBaru && !empty($buku['sampul'])) {
                        hapusFileSampul($buku['sampul']);
                    }
                    setFlash('success', 'Data buku berhasil diperbarui.');
                    header('Location: dashboard.php');
                    exit;
                } else {
                    mysqli_stmt_close($stmt);
                    if ($adaUploadBaru) {
                        hapusFileSampul($sampulBaru);
                    }
                    $error = 'Gagal memperbarui data buku.';
                }
            }
        }
    }
}

renderAdminHeader('Edit Buku', 'dashboard');
?>

<section class="page-section">
    <div class="page-header">
        <div>
            <h1>Edit Data Buku</h1>
            <p class="page-subtitle">Perbarui informasi buku <strong><?= e($buku['judul']); ?></strong>.</p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </div>

    <?php if ($error !== '') : ?>
        <div class="alert alert-error" role="alert"><?= e($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="edit.php?id=<?= $id; ?>" enctype="multipart/form-data">
            <input type="hidden" name="id_buku" value="<?= $id; ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_buku">Kode Buku *</label>
                    <input type="text" id="kode_buku" name="kode_buku" value="<?= e($form['kode_buku']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_kategori">Kategori *</label>
                    <select id="id_kategori" name="id_kategori" required>
                        <?php foreach ($kategoriList as $kat) : ?>
                            <option value="<?= (int) $kat['id_kategori']; ?>" <?= ($form['id_kategori'] === (int) $kat['id_kategori']) ? 'selected' : ''; ?>>
                                <?= e($kat['nama_kategori']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="judul">Judul Buku *</label>
                    <input type="text" id="judul" name="judul" value="<?= e($form['judul']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="penulis">Penulis *</label>
                    <input type="text" id="penulis" name="penulis" value="<?= e($form['penulis']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="penerbit">Penerbit *</label>
                    <input type="text" id="penerbit" name="penerbit" value="<?= e($form['penerbit']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="tahun_terbit">Tahun Terbit *</label>
                    <input type="number" id="tahun_terbit" name="tahun_terbit" min="1901" max="2155" value="<?= e($form['tahun_terbit']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="stok">Stok Buku *</label>
                    <input type="number" id="stok" name="stok" min="0" value="<?= e($form['stok']); ?>" required>
                </div>

                <div class="form-group full-width">
                    <label for="sampul">Ganti Sampul Buku (Opsional)</label>
                    <input type="file" id="sampul" name="sampul" accept=".jpg,.jpeg,.png,.webp">
                    <small class="form-hint">Biarkan kosong jika tidak ingin mengganti sampul. Maksimal 2 MB.</small>

                    <?php if (!empty($buku['sampul']) && is_file('../resource/image/' . basename($buku['sampul']))) : ?>
                        <img
                            src="../resource/image/<?= e(basename($buku['sampul'])); ?>"
                            alt="Sampul Saat Ini"
                            class="preview-img"
                        >
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="dashboard.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php renderAdminFooter(); ?>
