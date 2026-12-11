<?php
require_once "../config/koneksi.php";

$query = "SELECT barang.*, kategori.nama_kategori
          FROM barang
          JOIN kategori ON barang.id_kategori = kategori.id_kategori
          ORDER BY barang.id_barang DESC";

$result = mysqli_query($koneksi, $query);

$kategori = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang - EQ CELL</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        .action-jual {
            background: #e5f7ed;
            color: #16834d;
            padding: 7px 12px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            margin: 2px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }

        .action-jual:hover {
            background: #16834d;
            color: white;
        }

        .action-jual:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* NOTIFIKASI MELAYANG */
        .notifikasi-penjualan {
            position: fixed;
            top: 20px;
            right: 25px;
            z-index: 9999;
            padding: 14px 20px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
            animation: muncul 0.3s ease;
        }

        .notifikasi-penjualan.berhasil {
            background: #e5f7ed;
            color: #16834d;
            border: 1px solid #bce8ce;
        }

        .notifikasi-penjualan.gagal {
            background: #fff1f1;
            color: #c03939;
            border: 1px solid #ffdada;
        }

        @keyframes muncul {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 600px) {
            .notifikasi-penjualan {
                left: 15px;
                right: 15px;
                top: 15px;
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

            <a href="data_barang.php" class="menu active">
                <i class="fa-solid fa-boxes-stacked"></i>
                Data Barang
            </a>

            <a href="laporan_keuangan.php" class="menu ">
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
                <h1>Data Barang</h1>
                <p>Kelola seluruh produk yang tersedia di EQ CELL.</p>
            </div>

            <div class="admin-info">
                👤 Administrator
            </div>

        </div>

        <!-- DAFTAR BARANG -->
        <section class="table-section">

            <div class="table-header">

                <div>
                    <h2>Daftar Seluruh Barang</h2>
                    <p>Lihat, cari, jual, dan kelola stok produk.</p>
                </div>

                <a href="tambah.php" class="btn">
                    + Tambah Barang
                </a>

            </div>

            <!-- PENCARIAN DAN FILTER -->
            <div style="display:flex; gap:12px; margin-bottom:20px; flex-wrap:wrap;">

                <input
                    type="text"
                    id="cariBarang"
                    placeholder="Cari nama barang..."
                    style="padding:12px; border:1px solid #dce4ef; border-radius:9px; flex:1; min-width:200px;">

                <select
                    id="filterKategori"
                    style="padding:12px; border:1px solid #dce4ef; border-radius:9px; min-width:180px;">

                    <option value="">Semua Kategori</option>

                    <?php while ($kat = mysqli_fetch_assoc($kategori)) { ?>

                        <option value="<?php echo htmlspecialchars($kat['nama_kategori']); ?>">
                            <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                        </option>

                    <?php } ?>

                </select>

            </div>

            <!-- TABEL BARANG -->
            <div class="table-wrapper">

                <table id="tabelBarang">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Harga Beli</th>
                            <th>Harga Jual</th>
                            <th>Stok</th>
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

                                        <input
                                            type="hidden"
                                            name="id_barang"
                                            value="<?php echo $row['id_barang']; ?>">

                                        <button
                                            type="submit"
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

                            <!-- AKSI -->
                            <td>

                                <a class="action action-stock"
                                   href="stok.php?id=<?php echo $row['id_barang']; ?>">
                                    Stok
                                </a>

                                <form
                                    action="proses_penjualan.php"
                                    method="POST"
                                    style="display:inline;">

                                    <input
                                        type="hidden"
                                        name="id_barang"
                                        value="<?php echo $row['id_barang']; ?>">

                                    <input
                                        type="hidden"
                                        name="jumlah"
                                        value="1">

                                    <button
                                        type="submit"
                                        class="action-jual"
                                        <?php echo $row['stok'] <= 0 ? 'disabled' : ''; ?>>
                                        Jual
                                    </button>

                                </form>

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
                            <td colspan="7" class="empty-data">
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

<!-- NOTIFIKASI PENJUALAN -->
<?php if (isset($_GET['status'])): ?>

    <div class="notifikasi-penjualan <?php echo $_GET['status'] == 'berhasil' ? 'berhasil' : 'gagal'; ?>">

        <?php if ($_GET['status'] == 'berhasil'): ?>

            ✓ Penjualan berhasil! Stok berkurang 1 dan pendapatan berhasil dicatat.

        <?php else: ?>

            ✕ Penjualan gagal. Periksa stok atau database.

        <?php endif; ?>

    </div>

<?php endif; ?>

<!-- JAVASCRIPT -->
<script>

const cariBarang = document.getElementById('cariBarang');
const filterKategori = document.getElementById('filterKategori');
const tabel = document.getElementById('tabelBarang');

// Kunci penyimpanan filter
const kunciCari = 'eqcell_cari_barang';
const kunciKategori = 'eqcell_filter_kategori';

// Fungsi filter barang
function filterBarang() {

    const kataKunci = cariBarang.value.trim().toLowerCase();
    const kategoriDipilih = filterKategori.value.trim().toLowerCase();

    const baris = tabel.querySelectorAll('tbody tr');

    baris.forEach(function(row) {

        if (row.cells.length < 7) return;

        const namaBarang = row.cells[1].textContent.trim().toLowerCase();
        const kategoriBarang = row.cells[2].textContent.trim().toLowerCase();

        const cocokNama = namaBarang.includes(kataKunci);

        const cocokKategori =
            kategoriDipilih === '' || kategoriBarang === kategoriDipilih;

        row.style.display =
            cocokNama && cocokKategori ? '' : 'none';

    });

}

// Simpan filter
function simpanFilter() {

    localStorage.setItem(kunciCari, cariBarang.value);
    localStorage.setItem(kunciKategori, filterKategori.value);

}

// Ambil filter tersimpan
function ambilFilter() {

    const pencarianTersimpan = localStorage.getItem(kunciCari);
    const kategoriTersimpan = localStorage.getItem(kunciKategori);

    if (pencarianTersimpan !== null) {
        cariBarang.value = pencarianTersimpan;
    }

    if (kategoriTersimpan !== null) {
        filterKategori.value = kategoriTersimpan;
    }

    filterBarang();

}

// Ketika mengetik nama barang
cariBarang.addEventListener('input', function() {

    simpanFilter();
    filterBarang();

});

// Ketika memilih kategori
filterKategori.addEventListener('change', function() {

    simpanFilter();
    filterBarang();

});

// Jalankan saat halaman dibuka
ambilFilter();

// Hilangkan notifikasi setelah 3 detik
const notifikasi = document.querySelector('.notifikasi-penjualan');

if (notifikasi) {
    setTimeout(function() {
        notifikasi.style.transition = 'opacity 0.4s ease';
        notifikasi.style.opacity = '0';

        setTimeout(function() {
            notifikasi.remove();
        }, 400);

        // Bersihkan parameter status dari URL
        const url = new URL(window.location.href);
        url.searchParams.delete('status');

        window.history.replaceState({}, document.title, url);

    }, 3000);
}

</script>

</body>
</html>