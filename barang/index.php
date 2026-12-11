<?php
require_once "../config/koneksi.php";

// TOTAL JENIS BARANG
$query_barang = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM barang");
$data_barang = mysqli_fetch_assoc($query_barang);
$total_barang = $data_barang['total'];

// TOTAL STOK
$query_stok = mysqli_query($koneksi, "SELECT SUM(stok) AS total FROM barang");
$data_stok = mysqli_fetch_assoc($query_stok);
$total_stok = $data_stok['total'] ?? 0;

// PENDAPATAN HARI INI
$query_pendapatan = mysqli_query($koneksi, "
    SELECT SUM(total_harga) AS total
    FROM transaksi
    WHERE DATE(tanggal) = CURDATE()
");
$data_pendapatan = mysqli_fetch_assoc($query_pendapatan);
$pendapatan_hari_ini = $data_pendapatan['total'] ?? 0;

// TRANSAKSI HARI INI
$query_transaksi = mysqli_query($koneksi, "
    SELECT COUNT(*) AS total
    FROM transaksi
    WHERE DATE(tanggal) = CURDATE()
");
$data_transaksi = mysqli_fetch_assoc($query_transaksi);
$total_transaksi = $data_transaksi['total'];

// GRAFIK KATEGORI TERLARIS
$query_kategori = mysqli_query($koneksi, "
    SELECT kategori.nama_kategori, SUM(detail_transaksi.jumlah) AS total_terjual
    FROM detail_transaksi
    JOIN barang ON detail_transaksi.id_barang = barang.id_barang
    JOIN kategori ON barang.id_kategori = kategori.id_kategori
    GROUP BY kategori.id_kategori, kategori.nama_kategori
    ORDER BY total_terjual DESC
");

$label_kategori = [];
$data_kategori = [];

while ($row = mysqli_fetch_assoc($query_kategori)) {
    $label_kategori[] = $row['nama_kategori'];
    $data_kategori[] = (int) $row['total_terjual'];
}

// GRAFIK PENDAPATAN 7 HARI
$query_grafik = mysqli_query($koneksi, "
    SELECT DATE(tanggal) AS tanggal, SUM(total_harga) AS pendapatan
    FROM transaksi
    WHERE tanggal >= CURDATE() - INTERVAL 6 DAY
      AND tanggal < CURDATE() + INTERVAL 1 DAY
    GROUP BY DATE(tanggal)
    ORDER BY tanggal ASC
");

$pendapatan_per_hari = [];

while ($row = mysqli_fetch_assoc($query_grafik)) {
    $pendapatan_per_hari[$row['tanggal']] = (float) $row['pendapatan'];
}

$label_hari = [];
$data_pendapatan = [];

for ($i = 6; $i >= 0; $i--) {
    $tanggal = date('Y-m-d', strtotime("-$i days"));
    $label_hari[] = date('d/m', strtotime($tanggal));
    $data_pendapatan[] = $pendapatan_per_hari[$tanggal] ?? 0;
}

// TRANSAKSI TERBARU
$query_terbaru = mysqli_query($koneksi, "
    SELECT transaksi.id_transaksi,
           transaksi.tanggal,
           transaksi.total_harga,
           GROUP_CONCAT(barang.nama_barang SEPARATOR ', ') AS nama_barang
    FROM transaksi
    JOIN detail_transaksi
        ON transaksi.id_transaksi = detail_transaksi.id_transaksi
    JOIN barang
        ON detail_transaksi.id_barang = barang.id_barang
    GROUP BY transaksi.id_transaksi,
             transaksi.tanggal,
             transaksi.total_harga
    ORDER BY transaksi.tanggal DESC
    LIMIT 5
");

// BARANG HABIS
$query_habis = mysqli_query($koneksi, "
    SELECT nama_barang
    FROM barang
    WHERE stok = 0
    ORDER BY nama_barang ASC
");

// FORMAT RUPIAH
function rupiah($angka) {
    return 'Rp' . number_format($angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EQ CELL</title>

    <link rel="stylesheet" href="../assets/style.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* KARTU DASHBOARD */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 22px;
        }

        .dashboard-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border: 1px solid #edf0f5;
        }

        .dashboard-card p {
            color: #777;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .dashboard-card h2 {
            font-size: 23px;
            color: #172554;
        }

        /* GRAFIK */
        .dashboard-charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 22px;
        }

        .chart-box {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border: 1px solid #edf0f5;
        }

        .chart-box h2 {
            font-size: 17px;
            margin-bottom: 20px;
            color: #263449;
        }

        .chart-area {
            position: relative;
            height: 270px;
        }

        /* TABEL DASHBOARD */
        .dashboard-table {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border: 1px solid #edf0f5;
            margin-bottom: 22px;
        }

        .dashboard-table h2 {
            font-size: 18px;
            margin-bottom: 18px;
        }

        .dashboard-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .dashboard-table th,
        .dashboard-table td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
        }

        .dashboard-table th {
            background: #f8fafc;
            color: #555;
        }

        .status-habis {
            color: #dc2626;
            font-weight: 600;
        }

        .data-kosong {
            color: #888;
            padding: 15px;
        }

        @media (max-width: 1100px) {
            .dashboard-cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .dashboard-charts {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .dashboard-cards {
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
            <a href="index.php" class="menu active">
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

            <a href="riwayat_stok.php" class="menu">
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

        <!-- TOPBAR -->
        <div class="topbar">

            <div class="page-heading">
                <h1>Dashboard</h1>
                <p>Ringkasan informasi dan aktivitas penjualan EQ CELL.</p>
            </div>

            <div class="admin-info">
                👤 Administrator
            </div>

        </div>


        <!-- KARTU RINGKASAN -->
        <section class="dashboard-cards">

            <div class="dashboard-card">
                <p>Total Jenis Barang</p>
                <h2><?= number_format($total_barang, 0, ',', '.') ?></h2>
            </div>

            <div class="dashboard-card">
                <p>Total Stok Barang</p>
                <h2><?= number_format($total_stok, 0, ',', '.') ?></h2>
            </div>

            <div class="dashboard-card">
                <p>Pendapatan Hari Ini</p>
                <h2><?= rupiah($pendapatan_hari_ini) ?></h2>
            </div>

            <div class="dashboard-card">
                <p>Transaksi Hari Ini</p>
                <h2><?= number_format($total_transaksi, 0, ',', '.') ?></h2>
            </div>

        </section>


        <!-- GRAFIK -->
        <section class="dashboard-charts">

            <div class="chart-box">
                <h2>Grafik Kategori Terlaris</h2>

                <div class="chart-area">
                    <canvas id="grafikKategori"></canvas>
                </div>
            </div>

            <div class="chart-box">
                <h2>Grafik Pendapatan 7 Hari Terakhir</h2>

                <div class="chart-area">
                    <canvas id="grafikPendapatan"></canvas>
                </div>
            </div>

        </section>


        <!-- TRANSAKSI TERBARU -->
        <section class="dashboard-table">

            <h2>Transaksi Terbaru</h2>

            <div class="table-wrapper">
                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Tanggal dan Jam</th>
                            <th>Total Harga</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($query_terbaru) > 0) { ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($query_terbaru)) { ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($row['nama_barang']) ?>
                                    </td>

                                    <td>
                                        <?= date('d-m-Y H:i', strtotime($row['tanggal'])) ?>
                                    </td>

                                    <td>
                                        <?= rupiah($row['total_harga']) ?>
                                    </td>
                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="4" class="data-kosong">
                                    Belum ada transaksi.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>
            </div>

        </section>


        <!-- BARANG HABIS -->
        <section class="dashboard-table">

            <h2>Daftar Barang Habis</h2>

            <div class="table-wrapper">
                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($query_habis) > 0) { ?>

                            <?php $no = 1; ?>

                            <?php while ($row = mysqli_fetch_assoc($query_habis)) { ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= htmlspecialchars($row['nama_barang']) ?>
                                    </td>

                                    <td class="status-habis">
                                        Stok Habis
                                    </td>
                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="3" class="data-kosong">
                                    Tidak ada barang yang stoknya habis.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>
            </div>

        </section>

    </main>

</div>


<!-- JAVASCRIPT GRAFIK -->
<script>

// GRAFIK KATEGORI TERLARIS
const labelKategori = <?= json_encode($label_kategori) ?>;
const dataKategori = <?= json_encode($data_kategori) ?>;

new Chart(document.getElementById('grafikKategori'), {
    type: 'bar',

    data: {
        labels: labelKategori,

        datasets: [{
            label: 'Jumlah Terjual',
            data: dataKategori,
            backgroundColor: '#3b82f6',
            borderRadius: 6
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});


// GRAFIK PENDAPATAN
const labelHari = <?= json_encode($label_hari) ?>;
const dataPendapatan = <?= json_encode($data_pendapatan) ?>;

new Chart(document.getElementById('grafikPendapatan'), {
    type: 'line',

    data: {
        labels: labelHari,

        datasets: [{
            label: 'Pendapatan',
            data: dataPendapatan,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.12)',
            fill: true,
            tension: 0.3
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        scales: {
            y: {
                beginAtZero: true,

                ticks: {
                    callback: function(value) {
                        return 'Rp' + Number(value).toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});

</script>

</body>
</html>