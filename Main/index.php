<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????

$keyword = trim($_GET['keyword'] ?? '');
$kategoriId = (int) ($_GET['kategori'] ?? 0);

// Ambil daftar kategori
$kategoriList = [];
$resKategori = mysqli_query($conn, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
if ($resKategori) {
    while ($row = mysqli_fetch_assoc($resKategori)) {
        $kategoriList[] = $row;
    }
}

// Query pencarian & filter kategori dengan Prepared Statement
$like = '%' . $keyword . '%';
if ($kategoriId > 0) {
    $sql = "SELECT b.*, k.nama_kategori
            FROM buku b
            JOIN kategori k ON b.id_kategori = k.id_kategori
            WHERE (b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ?)
              AND b.id_kategori = ?
            ORDER BY b.id_buku DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'sssi', $like, $like, $like, $kategoriId);
} else {
    $sql = "SELECT b.*, k.nama_kategori
            FROM buku b
            JOIN kategori k ON b.id_kategori = k.id_kategori
            WHERE (b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ?)
            ORDER BY b.id_buku DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$bukuList = [];
while ($row = mysqli_fetch_assoc($result)) {
    $bukuList[] = $row;
}
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Buku - Aplikasi Perpustakaan Sederhana</title>
    <link rel="stylesheet" href="../resource/Style/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <nav class="navbar" aria-label="Navigasi Utama">
                <a href="index.php" class="brand">Perpustakaan Digital</a>
                <ul class="nav-links">
                    <li><a href="index.php" class="active">Katalog Buku</a></li>
                    <?php if (isLoggedIn()) : ?>
                        <li><a href="../pages/dashboard.php">Dashboard</a></li>
                        <li><a href="../Auth/logout.php">Logout</a></li>
                    <?php else : ?>
                        <li><a href="../Auth/login.php">Login</a></li>
                        <li><a href="../Auth/register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <section class="hero-banner">
                <h1>Selamat Datang di Aplikasi Perpustakaan</h1>
                <p>Jelajahi koleksi buku tersedia, cari berdasarkan judul atau penulis, dan saring sesuai kategori yang Anda butuhkan.</p>
            </section>

            <section class="page-section" aria-label="Pencarian dan Filter Buku">
                <form method="GET" action="index.php" class="filter-bar">
                    <input
                        type="text"
                        name="keyword"
                        placeholder="Cari judul, penulis, atau kode buku..."
                        value="<?= e($keyword); ?>"
                    >
                    <select name="kategori" aria-label="Filter Kategori">
                        <option value="0">-- Semua Kategori --</option>
                        <?php foreach ($kategoriList as $kat) : ?>
                            <option value="<?= (int) $kat['id_kategori']; ?>" <?= ($kategoriId === (int) $kat['id_kategori']) ? 'selected' : ''; ?>>
                                <?= e($kat['nama_kategori']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Cari Buku</button>
                    <?php if ($keyword !== '' || $kategoriId > 0) : ?>
                        <a href="index.php" class="btn btn-secondary">Reset</a>
                    <?php endif; ?>
                </form>

                <?php if (empty($bukuList)) : ?>
                    <div class="card empty-state">
                        <p>Buku yang Anda cari tidak ditemukan.</p>
                    </div>
                <?php else : ?>
                    <div class="book-grid">
                        <?php foreach ($bukuList as $buku) : ?>
                            <article class="book-card">
                                <?php if (!empty($buku['sampul']) && is_file('../resource/image/' . basename($buku['sampul']))) : ?>
                                    <img
                                        src="../resource/image/<?= e(basename($buku['sampul'])); ?>"
                                        alt="Sampul <?= e($buku['judul']); ?>"
                                        class="book-cover"
                                    >
                                <?php else : ?>
                                    <div class="book-cover-placeholder">
                                        <span><?= e($buku['kode_buku']); ?></span>
                                        <small>Sampul Belum Tersedia</small>
                                    </div>
                                <?php endif; ?>

                                <div class="book-body">
                                    <div>
                                        <span class="badge badge-info"><?= e($buku['nama_kategori']); ?></span>
                                    </div>
                                    <h2 class="book-title"><?= e($buku['judul']); ?></h2>
                                    <p class="book-meta">Penulis: <?= e($buku['penulis']); ?></p>
                                    <p class="book-meta">Penerbit: <?= e($buku['penerbit']); ?> (<?= e($buku['tahun_terbit']); ?>)</p>

                                    <div class="book-footer">
                                        <span>Kode: <strong><?= e($buku['kode_buku']); ?></strong></span>
                                        <?php if ((int) $buku['stok'] > 0) : ?>
                                            <span class="badge badge-success">Stok: <?= (int) $buku['stok']; ?></span>
                                        <?php else : ?>
                                            <span class="badge badge-danger">Habis</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y'); ?> Aplikasi Perpustakaan Sederhana &mdash; Pemrograman Web Dasar</p>
        </div>
    </footer>
</body>
</html>
