<?php
require_once "../config/koneksi.php";

$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($koneksi, "
    DELETE FROM barang WHERE id_barang = ?
");

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {
    header("Location: index.php");
    exit;
}

if (mysqli_errno($koneksi) == 1451) {
    die("Produk tidak bisa dihapus karena sudah tercatat dalam transaksi. <a href='index.php'>Kembali</a>");
}

die("Gagal menghapus produk.");
?>
