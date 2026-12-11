<?php
require_once "../config/koneksi.php";

// Mengambil riwayat penambahan stok
$query = "
    SELECT
        sm.id_stok_masuk,
        sm.tanggal,
        sm.jumlah,
        sm.harga_beli,
        sm.keterangan,
        b.nama_barang
    FROM stok_masuk sm
    INNER JOIN barang b ON sm.id_barang = b.id_barang
    ORDER BY sm.tanggal DESC, sm.id_stok_masuk DESC
";

$result = mysqli_query($koneksi, $query);

if (!$result) {
    die("Gagal mengambil riwayat stok: " . mysqli_error($koneksi));
}

// Menghitung total riwayat dan total pembelian
$query_ringkasan = "
    SELECT
        COUNT(*) AS total_restok,
        COALESCE(SUM(jumlah), 0) AS total_barang,
        COALESCE(SUM(jumlah * harga_beli), 0) AS total_pembelian
    FROM stok_masuk
";

$result_ringkasan = mysqli_query($koneksi, $query_ringkasan);
$ringkasan = mysqli_fetch_assoc($result_ringkasan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Stok - EQ CELL</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        .summary-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 13px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 18px rgba(30,55,90,0.04);
        }

        .summary-card p {
            color: #8995a8;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .summary-card h2 {
            color: #172b4d;
            font-size: 23px;
            margin: 0;
        }

        .content-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 18px rgba(30,55,90,0.04);
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            gap: 12px;
        }

        .content-header h2 {
            color: #172b4d;
            font-size: 18px;
        }

        .content-header p {
            color: #8995a8;
            font-size: 13px;
            margin-top: 5px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #f4f7fc;
            color: #53637a;
            font-size: 12px;
            font-weight: 650;
            text-align: left;
            padding: 15px 13px;
        }

        td {
            padding: 15px 13px;
            border-bottom: 1px solid #edf1f6;
            color: #40516c;
            font-size: 13px;
        }

        .badge-masuk {
            background: #e8f8ee;
            color: #21864b;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }

        .empty-data {
            text-align: center;
            padding: 35px;
            color: #8995a8;
        }

        .total-price {
            color: #2563eb;
            font-weight: 650;
        }

        @media (max-width: 900px) {
            .summary-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="logo">EQ <span>CELL.</span></div>
        <div class="sidebar-desc">Management System</div>

        <div class="menu-title">Menu Utama</div>

        <nav>
            <a href="index.php" class="menu">
                <i class="fa-solid fa-gauge-high"></i>
                Dashboard
            </a>

            <a href="data_barang.php" class="menu">
                <i class="fa-solid fa-boxes-stacked"></i>
                Data Barang
            </a>

            <a href="laporan_keuangan.php" class="menu">
                <i class="fa-solid fa-chart-line"></i>
                Laporan Keuangan
            </a>

            <a href="riwayat_stok.php" class="menu active">
                <i class="fa-solid fa-clipboard-list"></i>
                Riwayat Stok
            </a>
        </nav>

        <div class="sidebar-footer">
            EQ CELL<br>
            Sistem Manajemen Toko
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Riwayat Stok</h1>
                <p>Catatan seluruh penambahan stok barang EQ CELL.</p>
            </div>

            <div class="admin-info">👤 Administrator</div>
        </div>

        <!-- RINGKASAN -->
        <div class="summary-container">

            <div class="summary-card">
                <p>Total Aktivitas Restok</p>
                <h2>
                    <?= number_format($ringkasan['total_restok'], 0, ',', '.') ?>
                </h2>
            </div>

            <div class="summary-card">
                <p>Total Barang Masuk</p>
                <h2>
                    <?= number_format($ringkasan['total_barang'], 0, ',', '.') ?>
                </h2>
            </div>

            <div class="summary-card">
                <p>Total Pembelian</p>
                <h2>
                    Rp <?= number_format($ringkasan['total_pembelian'], 0, ',', '.') ?>
                </h2>
            </div>

        </div>

        <!-- TABEL RIWAYAT -->
        <div class="content-card">

            <div class="content-header">
                <div>
                    <h2>Daftar Riwayat Penambahan Stok</h2>
                    <p>Informasi tanggal, barang, jumlah, dan keterangan restok.</p>
                </div>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Restok</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Harga Beli</th>
                            <th>Total Pembelian</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($result) > 0) { ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= date(
                                            'd-m-Y H:i',
                                            strtotime($row['tanggal'])
                                        ) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($row['nama_barang']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= number_format($row['jumlah'], 0, ',', '.') ?>
                                    </td>

                                    <td>
                                        Rp <?= number_format($row['harga_beli'], 0, ',', '.') ?>
                                    </td>

                                    <td class="total-price">
                                        Rp <?= number_format(
                                            $row['jumlah'] * $row['harga_beli'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= $row['keterangan'] !== ''
                                            ? htmlspecialchars($row['keterangan'])
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <span class="badge-masuk">
                                            Barang Masuk
                                        </span>
                                    </td>
                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="8" class="empty-data">
                                    Belum ada riwayat penambahan stok.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </main>

</div>

</body>
</html>
