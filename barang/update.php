
<?php
require_once "../config/koneksi.php";

// Mengambil data dari form
$id = (int) ($_POST['id_barang'] ?? 0);
$nama = trim($_POST['nama_barang'] ?? '');
$kategori = (int) ($_POST['id_kategori'] ?? 0);
$beli = (float) ($_POST['harga_beli'] ?? 0);
$jual = (float) ($_POST['harga_jual'] ?? 0);
$stok = (int) ($_POST['stok'] ?? 0);

// Validasi data
if (
    $id <= 0 ||
    $nama === '' ||
    $kategori <= 0 ||
    $beli < 0 ||
    $jual < 0 ||
    $stok < 0
) {
    die("Data tidak valid. Periksa kembali data yang dimasukkan.");
}

// Query update barang
$query = "UPDATE barang SET
            nama_barang = ?,
            id_kategori = ?,
            harga_beli = ?,
            harga_jual = ?,
            stok = ?
          WHERE id_barang = ?";

$stmt = mysqli_prepare($koneksi, $query);

if (!$stmt) {
    die("Query gagal: " . mysqli_error($koneksi));
}

// Menghubungkan parameter
mysqli_stmt_bind_param(
    $stmt,
    "siddii",
    $nama,
    $kategori,
    $beli,
    $jual,
    $stok,
    $id
);

// Menjalankan update
if (mysqli_stmt_execute($stmt)) {

    header("Location: data_barang.php?status=berhasil_edit");
    exit;

} else {

    echo "Gagal memperbarui barang: " .
         htmlspecialchars(mysqli_stmt_error($stmt));
}

mysqli_stmt_close($stmt);
mysqli_close($koneksi);
?>
