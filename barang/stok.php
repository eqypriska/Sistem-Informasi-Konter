<?php
require_once "../config/koneksi.php";

$id = (int) ($_GET['id'] ?? $_POST['id_barang'] ?? 0);
$id_user = 1;
$pesan = "";

// Mengambil data barang
$stmt = mysqli_prepare($koneksi,
    "SELECT * FROM barang WHERE id_barang = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$barang = mysqli_fetch_assoc($result);

if (!$barang) {
    die("Produk tidak ditemukan.");
}

// Proses perubahan stok
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $jumlah = (int) ($_POST['jumlah'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    $keterangan = trim($_POST['keterangan'] ?? '');

    $harga_beli = (float) ($_POST['harga_beli'] ?? $barang['harga_beli']);
    $harga_jual = (float) ($_POST['harga_jual'] ?? $barang['harga_jual']);

    if ($jumlah <= 0) {
        $pesan = "Jumlah harus lebih dari 0.";

    } elseif ($aksi !== 'tambah' && $aksi !== 'kurang') {
        $pesan = "Pilihan tindakan tidak valid.";

    } elseif ($aksi === 'tambah' && ($harga_beli < 0 || $harga_jual < 0)) {
    $pesan = "Harga beli dan harga jual tidak boleh negatif.";

    } else {

        mysqli_begin_transaction($koneksi);

        try {

            // Mengunci dan memeriksa stok barang
            $cek = mysqli_prepare($koneksi,
                "SELECT stok FROM barang
                 WHERE id_barang = ? FOR UPDATE"
            );

            mysqli_stmt_bind_param($cek, "i", $id);
            mysqli_stmt_execute($cek);

            $hasil = mysqli_stmt_get_result($cek);
            $data = mysqli_fetch_assoc($hasil);

            if (!$data) {
                throw new Exception("Barang tidak ditemukan.");
            }

            if ($aksi === 'kurang' && $jumlah > $data['stok']) {
                throw new Exception("Stok tidak mencukupi!");
            }

            // Memperbarui stok barang
            if ($aksi === 'tambah') {

                $update = mysqli_prepare($koneksi,
                    "UPDATE barang
                    SET stok = stok + ?, harga_beli = ?, harga_jual = ?
                    WHERE id_barang = ?"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "iddi",
                    $jumlah,
                    $harga_beli,
                    $harga_jual,
                    $id
                );

            } else {

                $update = mysqli_prepare($koneksi,
                    "UPDATE barang SET stok = stok - ?
                     WHERE id_barang = ? AND stok >= ?"
                );

                mysqli_stmt_bind_param($update, "iii", $jumlah, $id, $jumlah);
            }

            if (!mysqli_stmt_execute($update) ||
                mysqli_stmt_affected_rows($update) !== 1) {
                throw new Exception("Gagal memperbarui stok.");
            }

            // Menyimpan riwayat stok masuk
            if ($aksi === 'tambah') {

                $insert = mysqli_prepare($koneksi,
                    "INSERT INTO stok_masuk
                    (id_barang, jumlah, harga_beli, keterangan, id_user)
                    VALUES (?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $insert,
                    "iidsi",
                    $id,
                    $jumlah,
                    $harga_beli,
                    $keterangan,
                    $id_user
                );

            } else {

                // Menyimpan riwayat stok keluar
                $insert = mysqli_prepare($koneksi,
                    "INSERT INTO stok_keluar
                    (id_barang, jumlah, keterangan, id_user)
                    VALUES (?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $insert,
                    "iisi",
                    $id,
                    $jumlah,
                    $keterangan,
                    $id_user
                );
            }

            if (!mysqli_stmt_execute($insert)) {
                throw new Exception("Gagal menyimpan riwayat stok.");
            }

            mysqli_commit($koneksi);

            header("Location: data_barang.php?status_stok=berhasil");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($koneksi);
            $pesan = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Stok - EQ CELL</title>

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

        .product-info {
            background: #f4f7fc;
            border: 1px solid #e6edf7;
            border-radius: 11px;
            padding: 18px;
            margin-bottom: 25px;
        }

        .product-info p {
            margin: 7px 0;
            color: #53637a;
            font-size: 14px;
        }

        .product-info strong {
            color: #172b4d;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
            margin-bottom: 22px;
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
            background: white;
            box-sizing: border-box;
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

        .error-message {
            background: #fff1f1;
            color: #c03939;
            border: 1px solid #ffdada;
            padding: 12px 15px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 20px;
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
                ▦ &nbsp; Dashboard
            </a>

            <a href="data_barang.php" class="menu active">
                ▤ &nbsp; Data Barang
            </a>

            <a href="laporan_keuangan.php" class="menu">
                ▣ &nbsp; Laporan Keuangan
            </a>

            <a href="riwayat_stok.php" class="menu">
                ↻ &nbsp; Riwayat Stok
            </a>
        </nav>

        <div class="sidebar-footer">
            EQ CELL<br>
            Sistem Manajemen Toko
        </div>

    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Atur Stok Barang</h1>
                <p>Tambah atau kurangi jumlah stok produk EQ CELL.</p>
            </div>

            <div class="admin-info">👤 Administrator</div>
        </div>

        <div class="form-card">

            <h2 class="form-title">Pengaturan Stok</h2>

            <p class="form-desc">
                Perbarui jumlah persediaan barang.
            </p>

            <div class="product-info">

                <p>Nama Barang:
                    <strong>
                        <?= htmlspecialchars($barang['nama_barang']) ?>
                    </strong>
                </p>

                <p>Stok Saat Ini:
                    <strong>
                        <?= (int) $barang['stok'] ?>
                        <?= htmlspecialchars($barang['satuan']) ?>
                    </strong>
                </p>

            </div>

            <?php if ($pesan != "") { ?>
                <div class="error-message">
                    <?= htmlspecialchars($pesan) ?>
                </div>
            <?php } ?>

            <form method="POST" action="stok.php?id=<?= $id ?>">

                <input type="hidden" name="id_barang" value="<?= $id ?>">

                <div class="form-group">
                    <label>Pilih Tindakan</label>

                    <select name="aksi" id="aksi" required>
                        <option value="tambah">Tambah Stok (Barang Masuk)</option>
                        <option value="kurang">Kurangi Stok (Barang Keluar)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Jumlah Barang</label>

                    <input type="number"
                           name="jumlah"
                           min="1"
                           step="1"
                           placeholder="Contoh: 10"
                           required>
                </div>

                <div id="hargaGroup">

                <div class="form-group">
                    <label>Harga Beli per Barang (Rp)</label>
                    <input type="number" name="harga_beli"
                        min="0" step="1"
                        value="<?= (int) $barang['harga_beli'] ?>">
                </div>

                <div class="form-group">
                    <label>Harga Jual per Barang (Rp)</label>
                    <input type="number" name="harga_jual"
                        min="0" step="1"
                        value="<?= (int) $barang['harga_jual'] ?>">
                </div>

            </div>

                <div class="form-group">
                    <label>Keterangan</label>

                    <input type="text"
                           name="keterangan"
                           placeholder="Contoh: Pembelian dari supplier">
                </div>

                <div class="form-actions">

                    <a href="data_barang.php" class="btn-cancel">
                        Batal
                    </a>

                    <button type="submit" class="btn">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </main>

</div>

<script>
const aksi = document.getElementById('aksi');
const hargaGroup = document.getElementById('hargaGroup');
const hargaBeli = document.querySelector('[name="harga_beli"]');
const hargaJual = document.querySelector('[name="harga_jual"]');

function aturHarga() {
    if (aksi.value === 'tambah') {
        hargaGroup.style.display = 'block';
        hargaBeli.required = true;
        hargaJual.required = true;
    } else {
        hargaGroup.style.display = 'none';
        hargaBeli.required = false;
        hargaJual.required = false;
    }
}

aksi.addEventListener('change', aturHarga);
aturHarga();
</script>

</body>
</html>
