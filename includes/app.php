<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Memeriksa apakah pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Fungsi untuk mengamankan output HTML
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Fungsi untuk memeriksa hak akses berdasarkan role
function wajibRole(array $roles): void
{
    $role = $_SESSION['role'] ?? '';

    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak. Anda tidak memiliki izin membuka halaman ini.');
    }
}

// Membuat token CSRF
function tokenCSRF(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Memeriksa token CSRF
function periksaCSRF(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Token keamanan tidak valid. Silakan muat ulang halaman.');
    }
}

// Mencatat aktivitas pengguna
function catatAktivitas(string $aktivitas): void
{
    global $pdo;

    $idUser = $_SESSION['user_id'] ?? null;

    $stmt = $pdo->prepare("
        INSERT INTO log_aktivitas (id_user, aktivitas, waktu)
        VALUES (?, ?, NOW())
    ");

    $stmt->execute([$idUser, $aktivitas]);
}

// Tampilan header dan sidebar
function headerHalaman(string $judul): void
{
    $nama = $_SESSION['nama'] ?? 'Pengguna';
    $role = $_SESSION['role'] ?? '';

    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($judul) ?> - Peminjaman Barang Sekolah</title>

        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: Arial, sans-serif;
                background: #f1f5f9;
                color: #1e293b;
            }

            .sidebar {
                width: 250px;
                height: 100vh;
                position: fixed;
                left: 0;
                top: 0;
                background: #172554;
                color: white;
                padding: 25px 15px;
                overflow-y: auto;
            }

            .sidebar h2 {
                text-align: center;
                font-size: 20px;
                margin-bottom: 8px;
            }

            .sidebar .subtitle {
                text-align: center;
                font-size: 12px;
                color: #cbd5e1;
                margin-bottom: 30px;
            }

            .sidebar .user-info {
                padding: 12px;
                background: #1e3a8a;
                border-radius: 8px;
                margin-bottom: 20px;
                font-size: 13px;
                line-height: 1.6;
            }

            .sidebar a {
                display: block;
                padding: 12px 14px;
                color: white;
                text-decoration: none;
                border-radius: 7px;
                margin-bottom: 7px;
                font-size: 14px;
            }

            .sidebar a:hover {
                background: #2563eb;
            }

            .main-content {
                margin-left: 250px;
                padding: 30px;
                min-height: 100vh;
            }

            .topbar {
                background: white;
                padding: 20px 25px;
                border-radius: 10px;
                margin-bottom: 25px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            }

            .topbar h1 {
                font-size: 23px;
                color: #172554;
            }

            .content {
                background: white;
                padding: 25px;
                border-radius: 10px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            }

            input, select, textarea {
                width: 100%;
                padding: 10px;
                margin-top: 6px;
                margin-bottom: 15px;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                font-size: 14px;
            }

            button, .btn {
                display: inline-block;
                padding: 10px 16px;
                border: none;
                border-radius: 6px;
                background: #2563eb;
                color: white;
                text-decoration: none;
                cursor: pointer;
                font-size: 14px;
            }

            button:hover, .btn:hover {
                background: #1d4ed8;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 15px;
            }

            th, td {
                padding: 12px;
                border-bottom: 1px solid #e2e8f0;
                text-align: left;
                font-size: 14px;
            }

            th {
                background: #eff6ff;
                color: #172554;
            }

            .pesan {
                padding: 12px;
                border-radius: 6px;
                margin-bottom: 15px;
                background: #dcfce7;
                color: #166534;
            }

            .error {
                padding: 12px;
                border-radius: 6px;
                margin-bottom: 15px;
                background: #fee2e2;
                color: #991b1b;
            }

            @media (max-width: 768px) {
                .sidebar {
                    width: 100%;
                    height: auto;
                    position: relative;
                }

                .main-content {
                    margin-left: 0;
                    padding: 15px;
                }

                table {
                    display: block;
                    overflow-x: auto;
                }
            }
        </style>
    </head>

    <body>

    <div class="sidebar">
        <h2>PEMINJAMAN BARANG</h2>
        <div class="subtitle">Sistem Informasi Sekolah</div>

        <div class="user-info">
            Nama: <?= e($nama) ?><br>
            Role: <?= e(ucfirst($role)) ?>
        </div>

        <a href="dashboard.php">🏠 Dashboard</a>

        <?php if ($role === 'petugas'): ?>
            <a href="peminjaman.php">📝 Data Pengajuan</a>
            <a href="pengembalian.php">📥 Pengembalian</a>
            <a href="laporan.php">📊 Laporan Peminjaman</a>
        <?php elseif ($role === 'siswa'): ?>
            <a href="data_barang_siswa.php">📦 Data Barang</a>
            <a href="peminjaman.php#form-pengajuan">📝 Ajukan Peminjaman</a>
            <a href="peminjaman.php#riwayat-peminjaman">📋 Riwayat Peminjaman</a>
        <?php else: ?>
            <?php if (in_array($role, ['admin', 'petugas'], true)): ?>
                <a href="barang.php">📦 Data Barang</a>
                <a href="kategori.php">📁 Kategori Barang</a>
            <?php endif; ?>

            <a href="peminjaman.php">📝 Peminjaman</a>
            <a href="pengembalian.php">📥 Pengembalian</a>

            <?php if (in_array($role, ['admin', 'petugas'], true)): ?>
                <a href="laporan.php">📊 Laporan</a>
            <?php endif; ?>

            <?php if ($role === 'admin'): ?>
                <a href="pengguna.php">👥 Data Pengguna</a>
                <a href="log_aktivitas.php">📜 Log Aktivitas</a>
                <a href="backup_restore.php">💾 Backup dan Restore</a>
            <?php endif; ?>
        <?php endif; ?>

        <a href="logout.php">🚪 Logout</a>
    </div>

    <div class="main-content">
        <div class="topbar">
            <h1><?= e($judul) ?></h1>
        </div>

        <div class="content">
    <?php
}

// Tampilan footer
function footerHalaman(): void
{
    ?>
        </div>
    </div>

    </body>
    </html>
    <?php
}
