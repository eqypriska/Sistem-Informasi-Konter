
<?php
require_once "../config/koneksi.php";

$id_barang = (int) ($_POST['id_barang'] ?? 0);
$jumlah = 1;
$id_user = 1;

if ($id_barang <= 0) {
    header("Location: data_barang.php?status=gagal");
    exit;
}

mysqli_begin_transaction($koneksi);

try {
    // Ambil data barang dan kunci stok
    $query = mysqli_prepare($koneksi,
        "SELECT * FROM barang WHERE id_barang = ? FOR UPDATE"
    );
    mysqli_stmt_bind_param($query, "i", $id_barang);
    mysqli_stmt_execute($query);

    $result = mysqli_stmt_get_result($query);
    $barang = mysqli_fetch_assoc($result);

    if (!$barang) {
        throw new Exception("Barang tidak ditemukan.");
    }

    if ($barang['stok'] < 1) {
        throw new Exception("Stok barang habis.");
    }

    $harga_beli = (float) $barang['harga_beli'];
    $harga_jual = (float) $barang['harga_jual'];

    $total_modal = $harga_beli;
    $total_harga = $harga_jual;
    $keuntungan = $total_harga - $total_modal;

    // Buat kode transaksi
    $kode_transaksi = 'TRX' . date('YmdHis') . random_int(100, 999);

    // Simpan transaksi
    $query_transaksi = mysqli_prepare($koneksi,
        "INSERT INTO transaksi
        (kode_transaksi, total_harga, total_modal, keuntungan, id_user)
        VALUES (?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $query_transaksi,
        "sdddi",
        $kode_transaksi,
        $total_harga,
        $total_modal,
        $keuntungan,
        $id_user
    );

    if (!mysqli_stmt_execute($query_transaksi)) {
        throw new Exception(mysqli_error($koneksi));
    }

    $id_transaksi = mysqli_insert_id($koneksi);

    // Simpan detail transaksi
    $query_detail = mysqli_prepare($koneksi,
        "INSERT INTO detail_transaksi
        (id_transaksi, id_barang, jumlah, harga_beli, harga_jual, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $query_detail,
        "iiiddd",
        $id_transaksi,
        $id_barang,
        $jumlah,
        $harga_beli,
        $harga_jual,
        $total_harga
    );

    if (!mysqli_stmt_execute($query_detail)) {
        throw new Exception(mysqli_error($koneksi));
    }

    // Kurangi stok satu
    $query_stok = mysqli_prepare($koneksi,
        "UPDATE barang SET stok = stok - 1
         WHERE id_barang = ? AND stok >= 1"
    );

    mysqli_stmt_bind_param($query_stok, "i", $id_barang);

    if (!mysqli_stmt_execute($query_stok) ||
        mysqli_stmt_affected_rows($query_stok) !== 1) {
        throw new Exception("Gagal mengurangi stok.");
    }

    mysqli_commit($koneksi);

    header("Location: data_barang.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($koneksi);
    header("Location: data_barang.php?status=gagal");
    exit;
}
