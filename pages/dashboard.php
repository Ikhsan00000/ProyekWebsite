<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
requireLogin();

// Hitung ringkasan statistik perpustakaan
$stats = [
    'buku'       => 0,
    'kategori'   => 0,
    'anggota'    => 0,
    'peminjaman' => 0,
];

$statQueries = [
    'buku'       => "SELECT COUNT(*) AS total FROM buku",
    'kategori'   => "SELECT COUNT(*) AS total FROM kategori",
    'anggota'    => "SELECT COUNT(*) AS total FROM anggota WHERE status = 'Aktif'",
    'peminjaman' => "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'Dipinjam'",
];

foreach ($statQueries as $key => $sqlStat) {
    $res = mysqli_query($conn, $sqlStat);
    if ($res) {
        $rowStat = mysqli_fetch_assoc($res);
        $stats[$key] = (int) ($rowStat['total'] ?? 0);
    }
}

// Ambil daftar kategori untuk filter
$kategoriList = [];
$resKat = mysqli_query($conn, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
if ($resKat) {
    while ($row = mysqli_fetch_assoc($resKat)) {
        $kategoriList[] = $row;
    }
}

// Pencarian & filter buku dengan Prepared Statement
$keyword = trim($_GET['keyword'] ?? '');
$kategoriId = (int) ($_GET['kategori'] ?? 0);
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

renderAdminHeader('Dashboard & Data Buku', 'dashboard');
?>

<section class="page-section" aria-label="Ringkasan Perpustakaan">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Judul Buku</div>
            <div class="stat-value"><?= $stats['buku']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Jumlah Kategori</div>
            <div class="stat-value"><?= $stats['kategori']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Anggota Aktif</div>
            <div class="stat-value"><?= $stats['anggota']; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Sedang Dipinjam</div>
            <div class="stat-value"><?= $stats['peminjaman']; ?></div>
        </div>
    </div>
</section>

<section class="page-section" aria-label="Manajemen Data Buku">
    <div class="page-header">
        <div>
            <h1>Manajemen Data Buku</h1>
            <p class="page-subtitle">Kelola koleksi buku, kategori, dan sampul buku perpustakaan.</p>
        </div>
        <a href="tambah.php" class="btn btn-primary">+ Tambah Buku</a>
    </div>

    <form method="GET" action="dashboard.php" class="filter-bar">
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
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($keyword !== '' || $kategoriId > 0) : ?>
            <a href="dashboard.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Sampul</th>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Kategori</th>
                    <th>Penulis &amp; Penerbit</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bukuList)) : ?>
                    <tr>
                        <td colspan="8" class="empty-state">Belum ada data buku yang sesuai.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($bukuList as $index => $buku) : ?>
                        <tr>
                            <td><?= $index + 1; ?></td>
                            <td>
                                <?php if (!empty($buku['sampul']) && is_file('../resource/image/' . basename($buku['sampul']))) : ?>
                                    <img
                                        src="../resource/image/<?= e(basename($buku['sampul'])); ?>"
                                        alt="Sampul <?= e($buku['judul']); ?>"
                                        class="table-cover"
                                    >
                                <?php else : ?>
                                    <span class="form-hint">Tidak ada</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e($buku['kode_buku']); ?></strong></td>
                            <td><?= e($buku['judul']); ?></td>
                            <td><span class="badge badge-info"><?= e($buku['nama_kategori']); ?></span></td>
                            <td>
                                <?= e($buku['penulis']); ?><br>
                                <small class="form-hint"><?= e($buku['penerbit']); ?> (<?= e($buku['tahun_terbit']); ?>)</small>
                            </td>
                            <td>
                                <?php if ((int) $buku['stok'] > 0) : ?>
                                    <span class="badge badge-success"><?= (int) $buku['stok']; ?></span>
                                <?php else : ?>
                                    <span class="badge badge-danger">0</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="edit.php?id=<?= (int) $buku['id_buku']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <form
                                        method="POST"
                                        action="hapus.php"
                                        class="inline-form"
                                        onsubmit="return confirm('Yakin ingin menghapus buku ini?');"
                                    >
                                        <input type="hidden" name="id_buku" value="<?= (int) $buku['id_buku']; ?>">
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
