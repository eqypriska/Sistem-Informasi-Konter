<?php
require_once "../config/koneksi.php";

$query = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang - EQ CELL</title>
    <link rel="stylesheet" href="../assets/style.css">

    <style>
        .form-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 18px rgba(30,55,90,0.05);
            max-width: 850px;
        }

        .form-title {
            font-size: 19px;
            color: #172b4d;
            margin-bottom: 8px;
        }

        .form-desc {
            font-size: 13px;
            color: #8995a8;
            margin-bottom: 28px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .form-group.full {
            grid-column: span 2;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 650;
            color: #40516c;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #dce4ef;
            border-radius: 9px;
            outline: none;
            font-size: 13px;
            color: #34445e;
            background: #fff;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #2864b4;
            box-shadow: 0 0 0 3px rgba(40,100,180,0.1);
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 30px;
            padding-top: 22px;
            border-top: 1px solid #edf1f6;
        }

        .btn-cancel {
            padding: 12px 19px;
            border-radius: 9px;
            text-decoration: none;
            background: #edf1f7;
            color: #53637a;
            font-size: 13px;
            font-weight: 600;
        }

        @media(max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: span 1;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <aside class="sidebar">
        <div class="logo">EQ <span>CELL.</span></div>
        <div class="sidebar-desc">Management System</div>

        <div class="menu-title">Menu Utama</div>

        <nav>
            <a href="index.php" class="menu">▦ &nbsp; Dashboard</a>
            <a href="index.php" class="menu">▤ &nbsp; Data Barang</a>
            <a href="tambah.php" class="menu active">＋ &nbsp; Tambah Barang</a>
            <a href="stok.php" class="menu">⇅ &nbsp; Atur Stok</a>
        </nav>

        <div class="sidebar-footer">
            EQ CELL<br>
            Sistem Manajemen Toko
        </div>
    </aside>


    <main class="main-content">

        <div class="topbar">
            <div class="page-heading">
                <h1>Tambah Barang</h1>
                <p>Masukkan informasi produk baru ke dalam toko EQ CELL.</p>
            </div>

            <div class="admin-info">
                👤 Administrator
            </div>
        </div>


        <div class="form-card">

            <h2 class="form-title">Informasi Produk</h2>

            <p class="form-desc">
                Lengkapi seluruh informasi barang yang ingin ditambahkan.
            </p>

            <form action="simpan.php" method="POST">

                <div class="form-grid">

                    <div class="form-group full">
                        <label>Nama Barang</label>
                        <input
                            type="text"
                            name="nama_barang"
                            placeholder="Contoh: Aqua 600ml"
                            required
                        >
                    </div>


                    <div class="form-group">
                        <label>Kategori Barang</label>

                        <select name="id_kategori" required>
                            <option value="">Pilih kategori</option>

                            <?php while ($kategori = mysqli_fetch_assoc($query)) { ?>
                                <option value="<?php echo $kategori['id_kategori']; ?>">
                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                            <?php } ?>

                        </select>
                    </div>


                    <div class="form-group">
                        <label>Satuan</label>

                        <select name="satuan" required>
                            <option value="">Pilih satuan</option>
                            <option value="pcs">Pcs</option>
                            <option value="botol">Botol</option>
                            <option value="bungkus">Bungkus</option>
                            <option value="pack">Pack</option>
                            <option value="lembar">Lembar</option>
                        </select>
                    </div>


                    <div class="form-group">
                        <label>Harga Beli (Rp)</label>
                        <input
                            type="number"
                            name="harga_beli"
                            placeholder="Contoh: 3000"
                            min="0"
                            required
                        >
                    </div>


                    <div class="form-group">
                        <label>Harga Jual (Rp)</label>
                        <input
                            type="number"
                            name="harga_jual"
                            placeholder="Contoh: 5000"
                            min="0"
                            required
                        >
                    </div>


                    <div class="form-group full">
                        <label>Jumlah Stok</label>
                        <input
                            type="number"
                            name="stok"
                            placeholder="Masukkan jumlah stok"
                            min="0"
                            required
                        >
                    </div>

                </div>


                <div class="form-actions">

                    <a href="index.php" class="btn-cancel">
                        Batal
                    </a>

                    <button type="submit" class="btn">
                        Simpan Barang
                    </button>

                </div>

            </form>

        </div>

    </main>

</div>

</body>
</html>
