<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "../config/koneksi.php";

// Mengambil data dari form
$nama_barang = $_POST['nama_barang'] ?? '';
$id_kategori = $_POST['id_kategori'] ?? '';
$harga_beli  = $_POST['harga_beli'] ?? 0;
$harga_jual  = $_POST['harga_jual'] ?? 0;
$stok        = $_POST['stok'] ?? 0;
$keterangan  = $_POST['keterangan'] ?? '';

$id_user = 1;

mysqli_begin_transaction($koneksi);

try {

    // Menyimpan data barang
    $query = "INSERT INTO barang
    (nama_barang, id_kategori, harga_beli, harga_jual, stok)
    VALUES (?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($koneksi, $query);

    if (!$stmt) {
        throw new Exception(mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "siddi",
        $nama_barang,
        $id_kategori,
        $harga_beli,
        $harga_jual,
        $stok
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    $id_barang = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);

    // Mencatat stok awal ke riwayat stok
    if ((int)$stok > 0) {

        $query_stok = "INSERT INTO stok_masuk
        (id_barang, jumlah, harga_beli, keterangan, id_user)
        VALUES (?, ?, ?, ?, ?)";

        $stmt_stok = mysqli_prepare($koneksi, $query_stok);

        if (!$stmt_stok) {
            throw new Exception(mysqli_error($koneksi));
        }

        mysqli_stmt_bind_param(
            $stmt_stok,
            "iidsi",
            $id_barang,
            $stok,
            $harga_beli,
            $keterangan,
            $id_user
        );

        if (!mysqli_stmt_execute($stmt_stok)) {
            throw new Exception(mysqli_stmt_error($stmt_stok));
        }

        mysqli_stmt_close($stmt_stok);
    }

    mysqli_commit($koneksi);

    echo "<script>
        alert('Data barang berhasil ditambahkan!');
        window.location.href='index.php';
    </script>";

} catch (Exception $e) {

    mysqli_rollback($koneksi);
    die("Gagal menyimpan data: " . $e->getMessage());

}

mysqli_close($koneksi);

?>
