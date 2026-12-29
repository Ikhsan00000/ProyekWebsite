<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$id = (int) ($_POST['id_buku'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'ID buku tidak valid.');
    header('Location: dashboard.php');
    exit;
}

// Ambil info buku termasuk nama file sampul
$stmtGet = mysqli_prepare($conn, "SELECT id_buku, sampul FROM buku WHERE id_buku = ? LIMIT 1");
mysqli_stmt_bind_param($stmtGet, 'i', $id);
mysqli_stmt_execute($stmtGet);
$res = mysqli_stmt_get_result($stmtGet);
$buku = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmtGet);

if (!$buku) {
    setFlash('error', 'Data buku tidak ditemukan.');
    header('Location: dashboard.php');
    exit;
}

// Cegah penghapusan jika buku masih terikat riwayat peminjaman
$stmtCek = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE id_buku = ?");
mysqli_stmt_bind_param($stmtCek, 'i', $id);
mysqli_stmt_execute($stmtCek);
$resCek = mysqli_stmt_get_result($stmtCek);
$rowCek = mysqli_fetch_assoc($resCek);
mysqli_stmt_close($stmtCek);

if ((int) ($rowCek['total'] ?? 0) > 0) {
    setFlash('error', 'Buku tidak dapat dihapus karena masih memiliki riwayat peminjaman.');
    header('Location: dashboard.php');
    exit;
}

$stmtDel = mysqli_prepare($conn, "DELETE FROM buku WHERE id_buku = ?");
mysqli_stmt_bind_param($stmtDel, 'i', $id);

if (mysqli_stmt_execute($stmtDel)) {
    mysqli_stmt_close($stmtDel);
    hapusFileSampul($buku['sampul']);
    setFlash('success', 'Data buku berhasil dihapus.');
} else {
    mysqli_stmt_close($stmtDel);
    setFlash('error', 'Gagal menghapus data buku.');
}

header('Location: dashboard.php');
exit;
