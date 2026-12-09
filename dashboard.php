<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';

// Memeriksa login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$nama = $_SESSION['nama'] ?? 'Pengguna';
$username = $_SESSION['username'] ?? '';
$role = $_SESSION['role'] ?? '';
$idUser = (int) $_SESSION['user_id'];

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Mengambil jumlah data
$totalBarang = (int) $pdo->query(
    "SELECT COUNT(*) FROM barang"
)->fetchColumn();

if ($role === 'siswa') {
    $stmtTotal = $pdo->prepare(
        "SELECT COUNT(*) FROM peminjaman WHERE id_user = ?"
    );
    $stmtTotal->execute([$idUser]);
    $totalPeminjaman = (int) $stmtTotal->fetchColumn();

    $stmtMenunggu = $pdo->prepare(
        "SELECT COUNT(*) FROM peminjaman WHERE id_user = ? AND status = 'menunggu'"
    );
    $stmtMenunggu->execute([$idUser]);
    $totalMenunggu = (int) $stmtMenunggu->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT
            p.id_peminjaman,
            u.nama,
            b.nama_barang,
            p.jumlah,
            p.tgl_pinjam,
            p.tgl_kembali,
            p.status
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        JOIN barang b ON p.id_barang = b.id_barang
        WHERE p.id_user = ?
        ORDER BY p.id_peminjaman DESC
        LIMIT 5
    ");
    $stmt->execute([$idUser]);
    $peminjamanTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $totalPeminjaman = (int) $pdo->query(
        "SELECT COUNT(*) FROM peminjaman"
    )->fetchColumn();

    $totalMenunggu = (int) $pdo->query(
        "SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'"
    )->fetchColumn();

    $totalPengguna = (int) $pdo->query(
        "SELECT COUNT(*) FROM users"
    )->fetchColumn();

    // Mengambil lima peminjaman terbaru
    $stmt = $pdo->query("
        SELECT
            p.id_peminjaman,
            u.nama,
            b.nama_barang,
            p.jumlah,
            p.tgl_pinjam,
            p.tgl_kembali,
            p.status
        FROM peminjaman p
        JOIN users u ON p.id_user = u.id_user
        JOIN barang b ON p.id_barang = b.id_barang
        ORDER BY p.id_peminjaman DESC
        LIMIT 5
    ");
    $peminjamanTerbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function tanggal($tanggal): string
{
    if (!$tanggal) {
        return '-';
    }

    return date('d-m-Y', strtotime($tanggal));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - Peminjaman Barang</title>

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

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 245px;
    height: 100vh;
    background: #172554;
    padding: 25px 18px;
    color: white;
}

.brand {
    font-size: 20px;
    font-weight: bold;
    padding: 8px;
    margin-bottom: 35px;
}

.menu-title {
    color: #94a3b8;
    font-size: 12px;
    margin: 20px 10px 10px;
    text-transform: uppercase;
}

.menu a {
    display: block;
    color: #cbd5e1;
    text-decoration: none;
    padding: 13px;
    margin-bottom: 7px;
    border-radius: 8px;
}

.menu a.active,
.menu a:hover {
    background: #2563eb;
    color: white;
}

.main {
    margin-left: 245px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
}

.topbar h1 {
    margin: 0;
    font-size: 26px;
}

.profile {
    background: white;
    padding: 12px 18px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.welcome {
    background: linear-gradient(120deg, #1d4ed8, #3b82f6);
    color: white;
    padding: 28px;
    border-radius: 15px;
    margin-bottom: 25px;
}

.welcome h2 {
    margin-top: 0;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 28px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.card .label {
    color: #64748b;
    font-size: 14px;
}

.card .number {
    font-size: 30px;
    font-weight: bold;
    margin-top: 12px;
    color: #1d4ed8;
}

.panel {
    background: white;
    padding: 23px;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
    overflow-x: auto;
}

.panel h3 {
    margin-top: 0;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
}

th {
    background: #f8fafc;
    color: #475569;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    background: #e2e8f0;
}

.menunggu {
    background: #fef3c7;
    color: #92400e;
}

.disetujui {
    background: #dbeafe;
    color: #1e40af;
}

.ditolak {
    background: #fee2e2;
    color: #991b1b;
}

.dikembalikan {
    background: #dcfce7;
    color: #166534;
}

.logout {
    color: #fecaca !important;
}

.empty {
    text-align: center;
    color: #64748b;
    padding: 25px;
}

@media(max-width: 1000px) {
    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 650px) {
    .sidebar {
        position: static;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 18px;
    }

    .topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    .cards {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">📦 Peminjaman Barang</div>

    <div class="menu-title">Menu Utama</div>

    <nav class="menu">
        <a href="dashboard.php" class="active">🏠 Dashboard</a>
        <?php if ($role === 'petugas'): ?>
            <a href="peminjaman.php">📝 Data Pengajuan</a>
            <a href="pengembalian.php">↩️ Data Pengembalian</a>
            <a href="laporan.php">📊 Laporan Peminjaman</a>
        <?php elseif ($role === 'siswa'): ?>
            <a href="data_barang_siswa.php">📦 Data Barang</a>
            <a href="peminjaman.php#form-pengajuan">📝 Ajukan Peminjaman</a>
            <a href="peminjaman.php#riwayat-peminjaman">📋 Riwayat Peminjaman</a>
        <?php else: ?>
            <a href="barang.php">📦 Data Barang</a>
            <a href="kategori.php">📂 Data Kategori</a>
            <a href="peminjaman.php">📝 Data Peminjaman</a>
            <a href="pengembalian.php">↩️ Data Pengembalian</a>

            <?php if ($role === 'admin'): ?>
                <a href="pengguna.php">👥 Data Pengguna</a>
                <a href="backup_restore.php">💾 Backup dan Restore</a>
            <?php endif; ?>
        <?php endif; ?>

        <div class="menu-title">Akun</div>
        <a href="logout.php" class="logout"
           onclick="return confirm('Apakah kamu yakin ingin keluar?')">
            🚪 Logout
        </a>
    </nav>
</aside>

<main class="main">

    <div class="topbar">
        <h1>Dashboard</h1>

        <div class="profile">
            👤 <?= e($nama) ?> (<?= e($role) ?>)
        </div>
    </div>

    <section class="welcome">
        <h2>Selamat Datang, <?= e($nama) ?>!</h2>
        <p>
            <?php if ($role === 'siswa'): ?>
                Ajukan peminjaman barang dan pantau status pengajuan Anda.
            <?php else: ?>
                Selamat datang di Sistem Informasi Peminjaman Barang Sekolah.
                Kelola data barang, peminjaman, dan pengembalian dengan mudah.
            <?php endif; ?>
        </p>
    </section>

    <section class="cards">

        <div class="card">
            <div class="label">📦 Total Barang</div>
            <div class="number"><?= $totalBarang ?></div>
        </div>

        <div class="card">
            <div class="label">📝 Total Peminjaman</div>
            <div class="number"><?= $totalPeminjaman ?></div>
        </div>

        <div class="card">
            <div class="label">⏳ Menunggu Persetujuan</div>
            <div class="number"><?= $totalMenunggu ?></div>
        </div>

        <?php if ($role !== 'siswa'): ?>
            <div class="card">
                <div class="label">👥 Total Pengguna</div>
                <div class="number"><?= $totalPengguna ?></div>
            </div>
        <?php endif; ?>

    </section>

    <section class="panel">
        <h3>📋 Peminjaman Terbaru</h3>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Peminjam</th>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tanggal Kembali</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
            <?php if (count($peminjamanTerbaru) > 0): ?>

                <?php foreach ($peminjamanTerbaru as $index => $data): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= e($data['nama']) ?></td>
                        <td><?= e($data['nama_barang']) ?></td>
                        <td><?= e($data['jumlah']) ?></td>
                        <td><?= tanggal($data['tgl_pinjam']) ?></td>
                        <td><?= tanggal($data['tgl_kembali']) ?></td>
                        <td>
                            <span class="status <?= e($data['status']) ?>">
                                <?= e(ucfirst($data['status'])) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>
                <tr>
                    <td colspan="7" class="empty">
                        Belum ada data peminjaman.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </section>

</main>

</body>
</html>
