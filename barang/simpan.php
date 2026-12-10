<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../config/koneksi.php";

// Mengambil data dari form
$nama_barang = $_POST['nama_barang'] ?? '';
$id_kategori = $_POST['id_kategori'] ?? '';
$harga_beli  = $_POST['harga_beli'] ?? '';
$harga_jual  = $_POST['harga_jual'] ?? '';
$stok        = $_POST['stok'] ?? '';
$satuan      = $_POST['satuan'] ?? '';

// Query menyimpan barang
$query = "INSERT INTO barang
(nama_barang, id_kategori, harga_beli, harga_jual, stok, satuan)
VALUES (?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    die("Gagal membuat query: " . mysqli_error($koneksi));
}

// Menghubungkan data dengan query
mysqli_stmt_bind_param(
    $stmt,
    "siddis",
    $nama_barang,
    $id_kategori,
    $harga_beli,
    $harga_jual,
    $stok,
    $satuan
);

// Menjalankan query
if (mysqli_stmt_execute($stmt)) {

    echo "<script>
        alert('Data barang berhasil ditambahkan!');
        window.location.href='index.php';
    </script>";

} else {

    die("Gagal menyimpan barang: " . mysqli_stmt_error($stmt));

}

mysqli_stmt_close($stmt);
mysqli_close($koneksi);

?>
