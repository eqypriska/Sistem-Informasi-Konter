<?php
require_once "../config/koneksi.php";

// Menentukan jenis laporan
$jenis = $_GET['jenis'] ?? 'harian';

if ($jenis !== 'harian' && $jenis !== 'bulanan') {
    $jenis = 'harian';
}

// Menentukan tanggal dan periode
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$bulan = $_GET['bulan'] ?? date('Y-m');

// Validasi tanggal
$tanggalObj = DateTime::createFromFormat('!Y-m-d', $tanggal);

if (!$tanggalObj || $tanggalObj->format('Y-m-d') !== $tanggal) {
    $tanggal = date('Y-m-d');
}

// Menentukan rentang tanggal
if ($jenis === 'harian') {

    $awal = $tanggal;
    $akhir = date('Y-m-d', strtotime($tanggal . ' +1 day'));
    $periode = date('d-m-Y', strtotime($tanggal));

} else {

    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
        $bulan = date('Y-m');
    }

    $awal = $bulan . '-01';
    $akhir = date('Y-m-d', strtotime($awal . ' +1 month'));

    $namaBulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    $nomorBulan = (int) date('n', strtotime($awal));
    $periode = $namaBulan[$nomorBulan] . ' ' . date('Y', strtotime($awal));
}

// Mengambil ringkasan laporan keuangan dari penjualan
$query = "SELECT
            COUNT(*) AS jumlah_transaksi,
            COALESCE(SUM(total_harga), 0) AS pendapatan,
            COALESCE(SUM(total_modal), 0) AS modal,
            COALESCE(SUM(keuntungan), 0) AS keuntungan
          FROM transaksi
          WHERE tanggal >= ? AND tanggal < ?";

$stmt = mysqli_prepare($koneksi, $query);

mysqli_stmt_bind_param($stmt, "ss", $awal, $akhir);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$laporan = mysqli_fetch_assoc($result);

// Menghitung modal dari barang yang keluar bukan karena penjualan
$query_modal_keluar = "SELECT
                         COALESCE(SUM(sk.jumlah * b.harga_beli), 0) AS total_modal_keluar
                       FROM stok_keluar sk
                       JOIN barang b ON sk.id_barang = b.id_barang
                       WHERE sk.tanggal >= ? AND sk.tanggal < ?";

$stmt_modal = mysqli_prepare($koneksi, $query_modal_keluar);

mysqli_stmt_bind_param($stmt_modal, "ss", $awal, $akhir);
mysqli_stmt_execute($stmt_modal);

$result_modal = mysqli_stmt_get_result($stmt_modal);
$data_modal_keluar = mysqli_fetch_assoc($result_modal);

// Menambahkan modal stok keluar ke total modal
$laporan['modal'] += $data_modal_keluar['total_modal_keluar'];

// Mengambil rincian barang terjual dan stok keluar manual
$query_detail = "SELECT
                    b.id_barang,
                    b.nama_barang,
                    COALESCE(j.jumlah_terjual, 0) AS jumlah_terjual,
                    COALESCE(j.harga_jual, 0) AS harga_jual,
                    COALESCE(j.subtotal, 0) AS subtotal,
                    COALESCE(j.total_modal, 0) AS total_modal,
                    COALESCE(k.jumlah_stok_keluar, 0) AS stok_keluar,
                    COALESCE(k.modal_keluar, 0) AS modal_keluar

                 FROM barang b

                 LEFT JOIN (
                    SELECT
                        dt.id_barang,
                        SUM(dt.jumlah) AS jumlah_terjual,
                        SUM(dt.subtotal) / NULLIF(SUM(dt.jumlah), 0) AS harga_jual,
                        SUM(dt.subtotal) AS subtotal,
                        SUM(dt.jumlah * dt.harga_beli) AS total_modal
                    FROM detail_transaksi dt
                    JOIN transaksi t
                        ON dt.id_transaksi = t.id_transaksi
                    WHERE t.tanggal >= ? AND t.tanggal < ?
                    GROUP BY dt.id_barang
                 ) j ON b.id_barang = j.id_barang

                 LEFT JOIN (
                    SELECT
                        sk.id_barang,
                        SUM(sk.jumlah) AS jumlah_stok_keluar,
                        SUM(sk.jumlah * br.harga_beli) AS modal_keluar
                    FROM stok_keluar sk
                    JOIN barang br
                        ON sk.id_barang = br.id_barang
                    WHERE sk.tanggal >= ? AND sk.tanggal < ?
                    GROUP BY sk.id_barang
                 ) k ON b.id_barang = k.id_barang

                 WHERE COALESCE(j.jumlah_terjual, 0) > 0
                    OR COALESCE(k.jumlah_stok_keluar, 0) > 0

                 ORDER BY b.nama_barang ASC";

$stmt_detail = mysqli_prepare($koneksi, $query_detail);

mysqli_stmt_bind_param(
    $stmt_detail,
    "ssss",
    $awal,
    $akhir,
    $awal,
    $akhir
);

mysqli_stmt_execute($stmt_detail);

$result_detail = mysqli_stmt_get_result($stmt_detail);

// Format rupiah
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - EQ CELL</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        .report-tabs {
            display: flex;
            gap: 12px;
            margin: 25px 0;
        }

        .report-tabs a {
            padding: 11px 22px;
            text-decoration: none;
            border-radius: 9px;
            background: #e8eef8;
            color: #253b60;
            font-weight: 600;
        }

        .report-tabs a.active {
            background: #2457a7;
            color: white;
        }

        .filter-box {
            background: white;
            padding: 22px;
            border-radius: 13px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .filter-box form {
            display: flex;
            align-items: end;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-box label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .filter-box input {
            padding: 11px;
            border: 1px solid #dce3ee;
            border-radius: 8px;
            font-size: 14px;
        }

        .btn-filter {
            background: #2457a7;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 8px;
            cursor: pointer;
        }

        .report-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 20px;
        }

        .report-card {
            background: white;
            padding: 24px;
            border-radius: 13px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .report-card p {
            color: #718096;
            margin: 0 0 12px;
        }

        .report-card h2 {
            color: #253b60;
            font-size: 23px;
            margin: 0;
        }

        .report-card.profit h2 {
            color: #15966a;
        }

        .report-info {
            background: #edf4ff;
            color: #2457a7;
            padding: 17px;
            border-radius: 10px;
            margin-top: 25px;
        }

        .detail-box {
            background: white;
            padding: 22px;
            border-radius: 13px;
            margin-top: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
            overflow-x: auto;
        }

        .detail-box h3 {
            color: #253b60;
            margin-top: 0;
        }

        .detail-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .detail-table th,
        .detail-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
        }

        .detail-table th {
            background: #f3f6fb;
            color: #253b60;
        }

        .empty-data {
            text-align: center;
            color: #718096;
            padding: 25px;
        }

        @media (max-width: 800px) {
            .report-cards {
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

            <a href="laporan_keuangan.php" class="menu active">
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

        <div class="topbar">

            <div>
                <h1>Laporan Keuangan</h1>
                <p>Ringkasan pendapatan dan keuntungan EQ CELL.</p>
            </div>

        </div>

        <!-- PILIH JENIS LAPORAN -->
        <div class="report-tabs">

            <a href="?jenis=harian"
               class="<?php echo $jenis === 'harian' ? 'active' : ''; ?>">
                Laporan Harian
            </a>

            <a href="?jenis=bulanan"
               class="<?php echo $jenis === 'bulanan' ? 'active' : ''; ?>">
                Laporan Bulanan
            </a>

        </div>

        <!-- FILTER LAPORAN -->
        <div class="filter-box">

            <form method="GET">

                <input type="hidden"
                       name="jenis"
                       value="<?php echo htmlspecialchars($jenis); ?>">

                <?php if ($jenis === 'harian') { ?>

                    <div>
                        <label>Pilih Tanggal</label>

                        <input type="date"
                               name="tanggal"
                               value="<?php echo htmlspecialchars($tanggal); ?>"
                               required>
                    </div>

                <?php } else { ?>

                    <div>
                        <label>Pilih Bulan</label>

                        <input type="month"
                               name="bulan"
                               value="<?php echo htmlspecialchars($bulan); ?>"
                               required>
                    </div>

                <?php } ?>

                <button type="submit" class="btn-filter">
                    Tampilkan Laporan
                </button>

            </form>

        </div>

        <!-- RINGKASAN -->
        <h3>
            Ringkasan
            <?php echo htmlspecialchars($jenis === 'harian' ? 'Harian' : 'Bulanan'); ?>
        </h3>

        <p>
            Periode:
            <strong><?php echo htmlspecialchars($periode); ?></strong>
        </p>

        <div class="report-cards">

            <div class="report-card">
                <p>Total Pendapatan</p>
                <h2><?php echo rupiah($laporan['pendapatan']); ?></h2>
            </div>

            <div class="report-card">
                <p>Total Modal</p>
                <h2><?php echo rupiah($laporan['modal']); ?></h2>
            </div>

            <div class="report-card profit">
                <p>Total Keuntungan</p>
                <h2><?php echo rupiah($laporan['keuntungan']); ?></h2>
            </div>

        </div>

        <!-- JUMLAH TRANSAKSI -->
        <div class="report-info">

            <strong>Jumlah Transaksi:</strong>

            <?php echo number_format($laporan['jumlah_transaksi']); ?>
            transaksi

        </div>

        <!-- RINCIAN BARANG -->
        <div class="detail-box">

            <h3>Rincian Barang Terjual dan Stok Keluar</h3>

            <p>
                Daftar jumlah barang terjual dan barang yang dikurangi
                secara manual pada periode
                <?php echo htmlspecialchars($periode); ?>.
            </p>

            <table class="detail-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Barang</th>
                        <th>Jumlah Terjual</th>
                        <th>Stok Keluar</th>
                        <th>Harga Jual</th>
                        <th>Total Modal</th>
                        <th>Subtotal Pendapatan</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result_detail) > 0) { ?>

                        <?php $no = 1; ?>

                        <?php while ($detail = mysqli_fetch_assoc($result_detail)) { ?>

                            <tr>

                                <td>
                                    <?php echo $no++; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($detail['nama_barang']); ?>
                                </td>

                                <td>
                                    <?php echo number_format($detail['jumlah_terjual']); ?>
                                </td>

                                <td>
                                    <?php echo number_format($detail['stok_keluar']); ?>
                                </td>

                                <td>
                                    <?php
                                    echo $detail['jumlah_terjual'] > 0
                                        ? rupiah($detail['harga_jual'])
                                        : '-';
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo rupiah(
                                        $detail['total_modal'] + $detail['modal_keluar']
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo rupiah($detail['subtotal']); ?>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="7" class="empty-data">
                                Belum ada penjualan atau stok keluar pada periode ini.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </main>

</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
mysqli_stmt_close($stmt_modal);
mysqli_stmt_close($stmt_detail);
mysqli_close($koneksi);
?>