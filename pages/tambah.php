<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
requireLogin();

// Ambil daftar kategori untuk pilihan dropdown
$kategoriList = [];
$resKat = mysqli_query($conn, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
if ($resKat) {
    while ($row = mysqli_fetch_assoc($resKat)) {
        $kategoriList[] = $row;
    }
}

$error = '';
$form = [
    'kode_buku'    => '',
    'id_kategori'  => 0,
    'judul'        => '',
    'penulis'      => '',
    'penerbit'     => '',
    'tahun_terbit' => date('Y'),
    'stok'         => '1',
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
        // Cek duplikasi kode_buku
        $cekStmt = mysqli_prepare($conn, "SELECT id_buku FROM buku WHERE kode_buku = ? LIMIT 1");
        mysqli_stmt_bind_param($cekStmt, 's', $form['kode_buku']);
        mysqli_stmt_execute($cekStmt);
        mysqli_stmt_store_result($cekStmt);

        if (mysqli_stmt_num_rows($cekStmt) > 0) {
            $error = 'Kode buku sudah digunakan. Gunakan kode buku lain.';
            mysqli_stmt_close($cekStmt);
        } else {
            mysqli_stmt_close($cekStmt);

            $upload = uploadSampul($_FILES['sampul'] ?? null);
            if (!$upload['status']) {
                $error = $upload['message'];
            } else {
                $sampul = $upload['filename'];
                $sql = "INSERT INTO buku (id_kategori, kode_buku, judul, penulis, penerbit, tahun_terbit, stok, sampul)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param(
                    $stmt,
                    'issssiis',
                    $form['id_kategori'],
                    $form['kode_buku'],
                    $form['judul'],
                    $form['penulis'],
                    $form['penerbit'],
                    $tahun,
                    $stok,
                    $sampul
                );

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    setFlash('success', 'Data buku berhasil ditambahkan.');
                    header('Location: dashboard.php');
                    exit;
                } else {
                    mysqli_stmt_close($stmt);
                    hapusFileSampul($sampul);
                    $error = 'Gagal menyimpan data buku ke database.';
                }
            }
        }
    }
}

renderAdminHeader('Tambah Buku', 'dashboard');
?>

<section class="page-section">
    <div class="page-header">
        <div>
            <h1>Tambah Data Buku</h1>
            <p class="page-subtitle">Tambahkan buku baru ke koleksi perpustakaan.</p>
        </div>
        <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
    </div>

    <?php if (empty($kategoriList)) : ?>
        <div class="alert alert-error">
            Belum ada kategori buku. Silakan tambahkan kategori terlebih dahulu di halaman <a href="kategori.php">Kategori</a>.
        </div>
    <?php endif; ?>

    <?php if ($error !== '') : ?>
        <div class="alert alert-error" role="alert"><?= e($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="tambah.php" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_buku">Kode Buku *</label>
                    <input type="text" id="kode_buku" name="kode_buku" placeholder="Contoh: BK-006" value="<?= e($form['kode_buku']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="id_kategori">Kategori *</label>
                    <select id="id_kategori" name="id_kategori" required>
                        <option value="">-- Pilih Kategori --</option>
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
                    <label for="sampul">Sampul Buku (Opsional)</label>
                    <input type="file" id="sampul" name="sampul" accept=".jpg,.jpeg,.png,.webp">
                    <small class="form-hint">Format yang diizinkan: JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</small>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary" <?= empty($kategoriList) ? 'disabled' : ''; ?>>Simpan Buku</button>
                <a href="dashboard.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php renderAdminFooter(); ?>
