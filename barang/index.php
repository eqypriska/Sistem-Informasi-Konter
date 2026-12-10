<?php
require_once "../config/koneksi.php";

// Mengambil data barang dan kategori
$query = "SELECT barang.*, kategori.nama_kategori
          FROM barang
          JOIN kategori ON barang.id_kategori = kategori.id_kategori
          ORDER BY barang.id_barang DESC";

$result = mysqli_query($koneksi, $query);

// Menghitung total barang
$total_barang = mysqli_num_rows(
    mysqli_query($koneksi, "SELECT * FROM barang")
);

// Menghitung total stok
$data_stok = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT SUM(stok) AS total FROM barang")
);

$total_stok = $data_stok['total'] ?? 0;

// Menghitung barang yang stoknya habis
$stok_kosong = mysqli_num_rows(
    mysqli_query($koneksi, "SELECT * FROM barang WHERE stok = 0")
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EQ CELL</title>
    <link rel="stylesheet" href="../assets/style.css">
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
                ▦ &nbsp; Dashboard
            </a>

            <a href="data_barang.php" class="menu">
                ▤ &nbsp; Data Barang
            </a>

            <a href="laporan_keuangan.php" class="menu">
                ▣ &nbsp; Laporan Keuangan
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

            <div class="page-heading">
                <h1>Dashboard</h1>
                <p>Selamat datang di sistem manajemen EQ CELL.</p>
            </div>

            <div class="admin-info">
                👤 Administrator
            </div>

        </div>

        <!-- RINGKASAN -->
        <div class="cards">

            <div class="card">
                <div class="card-icon icon-blue">▤</div>
                <div class="card-label">Total Jenis Barang</div>
                <div class="card-number">
                    <?php echo $total_barang; ?>
                </div>
                <div class="card-note">Jumlah produk terdaftar</div>
            </div>

            <div class="card">
                <div class="card-icon icon-purple">▦</div>
                <div class="card-label">Total Stok Barang</div>
                <div class="card-number">
                    <?php echo $total_stok; ?>
                </div>
                <div class="card-note">Jumlah seluruh stok tersedia</div>
            </div>

            <div class="card">
                <div class="card-icon icon-orange">!</div>
                <div class="card-label">Barang Habis</div>
                <div class="card-number">
                    <?php echo $stok_kosong; ?>
                </div>
                <div class="card-note">Produk dengan stok nol</div>
            </div>

        </div>

        <!-- DATA BARANG -->
        <section class="table-section">

            <div class="table-header">

                <div>
                    <h2>Daftar Barang</h2>
                    <p>Kelola seluruh produk yang tersedia di EQ CELL.</p>
                </div>

                <a href="tambah.php" class="btn">
                    + Tambah Barang
                </a>

            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Harga Beli</th>
                            <th>Harga Jual</th>
                            <th>Stok</th>
                            <th>Satuan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    if (mysqli_num_rows($result) > 0) {

                        while ($row = mysqli_fetch_assoc($result)) {
                    ?>

                        <tr>

                            <td><?php echo $no++; ?></td>

                            <td class="product-name">
                                <?php echo htmlspecialchars($row['nama_barang']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['nama_kategori']); ?>
                            </td>

                            <td>
                                Rp<?php echo number_format($row['harga_beli'], 0, ',', '.'); ?>
                            </td>

                            <td>
                                Rp<?php echo number_format($row['harga_jual'], 0, ',', '.'); ?>
                            </td>

                            <!-- STOK -->
                            <td>
                                <div class="stock-control">

                                    <form action="kurangi_stok.php" method="POST">
                                        <input type="hidden" name="id_barang"
                                            value="<?php echo $row['id_barang']; ?>">

                                        <button type="submit"
                                            class="btn-minus"
                                            <?php echo $row['stok'] <= 0 ? 'disabled' : ''; ?>>
                                            −
                                        </button>
                                    </form>

                                    <span class="stock-badge <?php echo $row['stok'] == 0 ? 'stock-empty' : ''; ?>">
                                        <?php echo $row['stok']; ?>
                                    </span>

                                </div>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['satuan']); ?>
                            </td>

                            <!-- AKSI -->
                            <td>

                                <a class="action action-edit"
                                   href="edit.php?id=<?php echo $row['id_barang']; ?>">
                                    Edit
                                </a>

                                <a class="action action-stock"
                                   href="stok.php?id=<?php echo $row['id_barang']; ?>">
                                    Stok
                                </a>

                                <a class="action action-delete"
                                   href="hapus.php?id=<?php echo $row['id_barang']; ?>"
                                   onclick="return confirm('Yakin ingin menghapus barang ini?')">
                                    Hapus
                                </a>

                            </td>

                        </tr>

                    <?php
                        }

                    } else {
                    ?>

                        <tr>
                            <td colspan="8" class="empty-data">
                                Belum ada barang yang ditambahkan.
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
