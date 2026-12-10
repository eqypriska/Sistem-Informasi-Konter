
<?php
require_once "../config/koneksi.php";

$id_barang = (int) ($_POST['id_barang'] ?? 0);
$jumlah = 1;
$id_user = 1;
$keterangan = "Pengurangan stok manual";

if ($id_barang <= 0) {
    header("Location: data_barang.php?status_stok=gagal");
    exit;
}

mysqli_begin_transaction($koneksi);

try {
    // Memeriksa stok barang
    $query = mysqli_prepare($koneksi,
        "SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE"
    );

    mysqli_stmt_bind_param($query, "i", $id_barang);
    mysqli_stmt_execute($query);

    $result = mysqli_stmt_get_result($query);
    $barang = mysqli_fetch_assoc($result);

    if (!$barang || $barang['stok'] < $jumlah) {
        throw new Exception("Stok tidak mencukupi.");
    }

    // Mengurangi stok barang
    $update = mysqli_prepare($koneksi,
        "UPDATE barang SET stok = stok - ?
         WHERE id_barang = ? AND stok >= ?"
    );

    mysqli_stmt_bind_param(
        $update, "iii", $jumlah, $id_barang, $jumlah
    );

    if (!mysqli_stmt_execute($update) ||
        mysqli_stmt_affected_rows($update) !== 1) {
        throw new Exception("Gagal mengurangi stok.");
    }

    // Menyimpan riwayat stok keluar
    $insert = mysqli_prepare($koneksi,
        "INSERT INTO stok_keluar
        (id_barang, jumlah, keterangan, id_user)
        VALUES (?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $insert, "iisi",
        $id_barang, $jumlah, $keterangan, $id_user
    );

    if (!mysqli_stmt_execute($insert)) {
        throw new Exception("Gagal menyimpan riwayat stok.");
    }

    mysqli_commit($koneksi);

    header("Location: data_barang.php?status_stok=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($koneksi);
    header("Location: data_barang.php?status_stok=gagal");
    exit;
}
