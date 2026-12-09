<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/gambar_barang.php';

wajibRole(['admin']);

$pesan = '';
$error = '';
$edit = null;
$bukaModal = false;

// Proses tambah, edit, dan hapus barang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        periksaCSRF();

        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'simpan') {
            $idBarang = (int)($_POST['id_barang'] ?? 0);
            $kodeBarang = trim($_POST['kode_barang'] ?? '');
            $namaBarang = trim($_POST['nama_barang'] ?? '');
            $idKategori = (int)($_POST['id_kategori'] ?? 0);
            $stok = (int)($_POST['stok'] ?? 0);
            $kondisi = $_POST['kondisi'] ?? 'Baik';

            if ($kodeBarang === '' || $namaBarang === '' || $idKategori <= 0) {
                throw new RuntimeException('Kode, nama, dan kategori barang wajib diisi.');
            }

            if ($stok < 0) {
                throw new RuntimeException('Stok tidak boleh kurang dari 0.');
            }

            if (!in_array($kondisi, ['Baik', 'Rusak', 'Perbaikan'], true)) {
                throw new RuntimeException('Kondisi barang tidak valid.');
            }

            // Periksa kode barang agar tidak duplikat
            $cek = $pdo->prepare(
                'SELECT id_barang FROM barang
                 WHERE kode_barang = ?
                 AND id_barang != ?'
            );
            $cek->execute([$kodeBarang, $idBarang]);

            if ($cek->fetch()) {
                throw new RuntimeException('Kode barang sudah digunakan.');
            }

            if ($idBarang > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE barang
                     SET kode_barang = ?, nama_barang = ?,
                         id_kategori = ?, stok = ?, kondisi = ?
                     WHERE id_barang = ?'
                );

                $stmt->execute([
                    $kodeBarang,
                    $namaBarang,
                    $idKategori,
                    $stok,
                    $kondisi,
                    $idBarang
                ]);

                catatAktivitas('Mengubah data barang: ' . $namaBarang);
                $pesan = 'Data barang berhasil diperbarui.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO barang
                     (kode_barang, nama_barang, id_kategori, stok, kondisi)
                     VALUES (?, ?, ?, ?, ?)'
                );

                $stmt->execute([
                    $kodeBarang,
                    $namaBarang,
                    $idKategori,
                    $stok,
                    $kondisi
                ]);

                catatAktivitas('Menambahkan barang: ' . $namaBarang);
                $pesan = 'Barang berhasil ditambahkan.';
            }
        } elseif ($aksi === 'hapus') {
            $idBarang = (int)($_POST['id_barang'] ?? 0);

            $stmt = $pdo->prepare(
                'SELECT nama_barang FROM barang WHERE id_barang = ?'
            );
            $stmt->execute([$idBarang]);
            $barang = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$barang) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            $stmt = $pdo->prepare(
                'DELETE FROM barang WHERE id_barang = ?'
            );
            $stmt->execute([$idBarang]);

            catatAktivitas('Menghapus barang: ' . $barang['nama_barang']);
            $pesan = 'Barang berhasil dihapus.';
        }

    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

// Ambil kategori
$stmtKategori = $pdo->query(
    'SELECT id_kategori, nama_kategori
     FROM kategori
     ORDER BY nama_kategori ASC'
);
$kategori = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);

// Ambil data edit
if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];

    $stmt = $pdo->prepare(
        'SELECT * FROM barang WHERE id_barang = ?'
    );
    $stmt->execute([$idEdit]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($edit) {
        $bukaModal = true;
    }
}

// Pencarian barang
$cari = trim($_GET['cari'] ?? '');

$sql = "
    SELECT
        b.id_barang,
        b.kode_barang,
        b.nama_barang,
        b.stok,
        b.kondisi,
        k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k
        ON b.id_kategori = k.id_kategori
";

$params = [];

if ($cari !== '') {
    $sql .= "
        WHERE b.kode_barang LIKE ?
        OR b.nama_barang LIKE ?
        OR k.nama_kategori LIKE ?
    ";

    $kata = '%' . $cari . '%';
    $params = [$kata, $kata, $kata];
}

$sql .= ' ORDER BY b.id_barang DESC';

$stmtBarang = $pdo->prepare($sql);
$stmtBarang->execute($params);
$dataBarang = $stmtBarang->fetchAll(PDO::FETCH_ASSOC);

function nilaiForm(array|null $edit, string $kolom, mixed $default = ''): mixed
{
    return $edit[$kolom] ?? $default;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang - Peminjaman Barang Sekolah</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 245px;
            height: 100vh;
            background: #172554;
            padding: 25px 15px;
            color: white;
            z-index: 10;
        }

        .sidebar h2 {
            font-size: 19px;
            text-align: center;
            line-height: 1.5;
            margin: 0 0 35px;
        }

        .sidebar .menu-label {
            color: #93c5fd;
            font-size: 11px;
            font-weight: bold;
            margin: 20px 12px 10px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            padding: 13px 14px;
            margin-bottom: 8px;
            color: #dbeafe;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        /* KONTEN */
        .main {
            margin-left: 245px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .topbar h1 {
            margin: 0;
            font-size: 25px;
        }

        .user-info {
            background: white;
            padding: 11px 16px;
            border-radius: 9px;
            font-size: 13px;
            box-shadow: 0 2px 8px rgba(0,0,0,.04);
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
            margin-bottom: 22px;
        }

        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .toolbar h2 {
            margin: 0;
            font-size: 19px;
        }

        .search-form {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        input,
        select {
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
            width: 100%;
        }

        .search-form input {
            width: 230px;
        }

        button,
        .btn {
            display: inline-block;
            border: none;
            padding: 10px 14px;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            text-align: center;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-success {
            background: #16a34a;
            color: white;
        }

        .btn-warning {
            background: #f59e0b;
            color: #1e293b;
        }

        .btn-danger {
            background: #dc2626;
            color: white;
        }

        .btn-secondary {
            background: #64748b;
            color: white;
        }

        .btn:hover {
            opacity: .88;
        }

        .alert {
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .barang-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 16px;
        }

        .barang-card {
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #fff;
        }

        .gambar-barang-thumbnail {
            display: block;
            width: 100%;
            height: 160px;
            object-fit: cover;
            background: #eff6ff;
        }

        .barang-card-info {
            display: grid;
            gap: 8px;
            padding: 14px;
            font-size: 13px;
        }

        .barang-card-info h3 {
            margin: 0;
            color: #172554;
            font-size: 16px;
        }

        .barang-card-kode {
            color: #64748b;
            font-size: 12px;
        }

        .barang-card .aksi {
            margin-top: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th,
        td {
            padding: 13px 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #f8fafc;
            color: #475569;
        }

        .badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .baik {
            background: #dcfce7;
            color: #166534;
        }

        .rusak {
            background: #fee2e2;
            color: #991b1b;
        }

        .perbaikan {
            background: #fef3c7;
            color: #92400e;
        }

        .aksi {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .aksi form {
            display: inline;
        }

        /* MODAL POPUP */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .65);
            z-index: 100;
            justify-content: center;
            align-items: center;
            padding: 15px;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            width: 100%;
            max-width: 500px;
            border-radius: 13px;
            padding: 24px;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 20px;
        }

        .close {
            background: none;
            color: #64748b;
            font-size: 25px;
            padding: 0 5px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 7px;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 20px;
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 190px;
            }

            .main {
                margin-left: 190px;
                padding: 18px;
            }

            .search-form input {
                width: 100%;
            }
        }

        @media (max-width: 550px) {
            .sidebar {
                width: 65px;
                padding: 15px 7px;
            }

            .sidebar h2 {
                font-size: 10px;
            }

            .sidebar .menu-label {
                display: none;
            }

            .sidebar a {
                font-size: 11px;
                padding: 12px 5px;
                text-align: center;
            }

            .main {
                margin-left: 65px;
                padding: 12px;
            }

            .topbar h1 {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <h2>SISTEM INFORMASI<br>PEMINJAMAN BARANG</h2>

    <div class="menu-label">MENU UTAMA</div>

    <a href="dashboard.php">
        🏠 Dashboard
    </a>

    <a href="barang.php" class="active">
        📦 Data Barang
    </a>

    <a href="kategori.php">
        🗂️ Data Kategori
    </a>

    <a href="peminjaman.php">
        📋 Peminjaman
    </a>

    <a href="pengembalian.php">
        ↩️ Pengembalian
    </a>

    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <div class="menu-label">ADMINISTRASI</div>

        <a href="pengguna.php">
            👥 Data Pengguna
        </a>

        <a href="laporan.php">
            📊 Laporan
        </a>

        <a href="log_aktivitas.php">
            🕒 Log Aktivitas
        </a>
    <?php endif; ?>

    <div class="menu-label">AKUN</div>

    <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')">
        🚪 Logout
    </a>
</aside>

<!-- KONTEN UTAMA -->
<main class="main">

    <div class="topbar">
        <h1>Data Barang</h1>

        <div class="user-info">
            Login sebagai:
            <strong><?= e($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna') ?></strong>
            (<?= e($_SESSION['role'] ?? '') ?>)
        </div>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-success">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <section class="card">

        <div class="toolbar">
            <h2>Daftar Barang</h2>

            <button type="button" class="btn btn-primary" onclick="bukaModalBarang()">
                + Tambah Barang
            </button>
        </div>

        <div class="toolbar">
            <form method="GET" class="search-form">
                <input
                    type="text"
                    name="cari"
                    placeholder="Cari kode atau nama barang..."
                    value="<?= e($cari) ?>"
                >

                <button type="submit" class="btn btn-success">
                    Cari
                </button>

                <a href="barang.php" class="btn btn-secondary">
                    Reset
                </a>
            </form>

            <a href="cetak_barcode.php" target="_blank" class="btn btn-warning">
                🖨 Cetak Semua Barcode
            </a>
        </div>

        <?php if (count($dataBarang) > 0): ?>
            <div class="barang-grid">
                <?php foreach ($dataBarang as $b): ?>
                    <?php
                    $gambar = gambarBarang((string) $b['kode_barang'])
                        ?? ilustrasiBarang(
                            (string) $b['nama_barang'],
                            (string) ($b['nama_kategori'] ?? '')
                        );
                    $kelasKondisi = strtolower($b['kondisi']);
                    ?>
                    <article class="barang-card">
                        <img
                            class="gambar-barang-thumbnail"
                            src="<?= e($gambar) ?>"
                            alt="Ilustrasi <?= e($b['nama_barang']) ?>"
                            loading="lazy"
                        >
                        <div class="barang-card-info">
                            <h3><?= e($b['nama_barang']) ?></h3>
                            <span class="barang-card-kode"><?= e($b['kode_barang']) ?></span>
                            <span>Kategori: <?= e($b['nama_kategori'] ?? '-') ?></span>
                            <span>Stok: <?= (int) $b['stok'] ?></span>
                            <span>
                                Kondisi:
                                <span class="badge <?= e($kelasKondisi) ?>">
                                    <?= e($b['kondisi']) ?>
                                </span>
                            </span>
                            <div class="aksi">
                                <a
                                    href="barang.php?edit=<?= (int) $b['id_barang'] ?>"
                                    class="btn btn-warning"
                                >Edit</a>
                                <a
                                    href="barcode_barang.php?id=<?= (int) $b['id_barang'] ?>"
                                    target="_blank"
                                    class="btn btn-success"
                                >Barcode</a>
                                <form method="POST" onsubmit="return confirm('Yakin ingin menghapus barang ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= e(tokenCSRF()) ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_barang" value="<?= (int) $b['id_barang'] ?>">
                                    <button type="submit" class="btn btn-danger">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align:center;padding:25px;">Data barang belum tersedia.</p>
        <?php endif; ?>

    </section>

</main>

<!-- MODAL TAMBAH / EDIT BARANG -->
<div
    class="modal <?= $bukaModal ? 'show' : '' ?>"
    id="modalBarang"
    onclick="tutupJikaLatar(event)"
>
    <div class="modal-content">

        <div class="modal-header">
            <h2>
                <?= $edit ? 'Edit Barang' : 'Tambah Barang' ?>
            </h2>

            <button type="button" class="close" onclick="tutupModalBarang()">
                &times;
            </button>
        </div>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= e(tokenCSRF()) ?>">
            <input type="hidden" name="aksi" value="simpan">

            <input
                type="hidden"
                name="id_barang"
                value="<?= (int)nilaiForm($edit, 'id_barang', 0) ?>"
            >

            <div class="form-group">
                <label>Kode Barang / Barcode</label>

                <input
                    type="text"
                    name="kode_barang"
                    placeholder="Contoh: BRG001"
                    value="<?= e((string)nilaiForm($edit, 'kode_barang')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nama Barang</label>

                <input
                    type="text"
                    name="nama_barang"
                    placeholder="Masukkan nama barang"
                    value="<?= e((string)nilaiForm($edit, 'nama_barang')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Kategori Barang</label>

                <select name="id_kategori" required>
                    <option value="">-- Pilih Kategori --</option>

                    <?php foreach ($kategori as $k): ?>
                        <option
                            value="<?= (int)$k['id_kategori'] ?>"
                            <?= (int)nilaiForm($edit, 'id_kategori', 0) === (int)$k['id_kategori'] ? 'selected' : '' ?>
                        >
                            <?= e($k['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Stok Barang</label>

                <input
                    type="number"
                    name="stok"
                    min="0"
                    value="<?= e((string)nilaiForm($edit, 'stok', 0)) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Kondisi Barang</label>

                <select name="kondisi" required>
                    <?php foreach (['Baik', 'Rusak', 'Perbaikan'] as $kondisi): ?>
                        <option
                            value="<?= e($kondisi) ?>"
                            <?= nilaiForm($edit, 'kondisi', 'Baik') === $kondisi ? 'selected' : '' ?>
                        >
                            <?= e($kondisi) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-actions">
                <button
                    type="button"
                    class="btn btn-secondary"
                    onclick="tutupModalBarang()"
                >
                    Batal
                </button>

                <button type="submit" class="btn btn-primary">
                    <?= $edit ? 'Simpan Perubahan' : 'Simpan Barang' ?>
                </button>
            </div>

        </form>

    </div>
</div>

<script>
    const modalBarang = document.getElementById('modalBarang');

    function bukaModalBarang() {
        modalBarang.classList.add('show');
    }

    function tutupModalBarang() {
        modalBarang.classList.remove('show');

        // Kembali ke halaman barang tanpa parameter edit
        if (new URLSearchParams(window.location.search).has('edit')) {
            window.location.href = 'barang.php';
        }
    }

    function tutupJikaLatar(event) {
        if (event.target === modalBarang) {
            tutupModalBarang();
        }
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            tutupModalBarang();
        }
    });
</script>

</body>
</html>
