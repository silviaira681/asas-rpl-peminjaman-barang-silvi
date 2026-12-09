<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

$role = $_SESSION['role'] ?? '';
wajibRole(['siswa', 'petugas']);

$idPeminjaman = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idPeminjaman || $idPeminjaman < 1) {
    http_response_code(400);
    exit('Nomor peminjaman tidak valid.');
}

$sql = "
    SELECT
        p.id_peminjaman,
        p.jumlah,
        p.tgl_pinjam,
        p.tgl_kembali,
        p.status,
        u.nama,
        u.username,
        b.kode_barang,
        b.nama_barang
    FROM peminjaman p
    INNER JOIN users u ON u.id_user = p.id_user
    INNER JOIN barang b ON b.id_barang = p.id_barang
    WHERE p.id_peminjaman = ?
";
$parameter = [$idPeminjaman];

if ($role === 'siswa') {
    $sql .= ' AND p.id_user = ?';
    $parameter[] = (int) $_SESSION['user_id'];
}

$sql .= ' LIMIT 1';
$stmt = $pdo->prepare($sql);
$stmt->execute($parameter);
$peminjaman = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$peminjaman) {
    http_response_code(404);
    exit('Data peminjaman tidak ditemukan.');
}

if (
    ($role === 'siswa' && !in_array($peminjaman['status'], ['menunggu', 'dikembalikan'], true)) ||
    ($role === 'petugas' && $peminjaman['status'] !== 'disetujui')
) {
    http_response_code(403);
    exit('Struk tidak tersedia untuk status peminjaman ini.');
}

function tanggalStrukPeminjaman(string $tanggal): string
{
    $waktu = strtotime($tanggal);
    return $waktu ? date('d-m-Y', $waktu) : '-';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pengajuan Peminjaman</title>
    <style>
        @page {
            size: 58mm auto;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            width: 58mm;
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
        }

        .struk {
            width: 58mm;
            margin: 0 auto;
            padding: 4mm 3mm;
            font-size: 10px;
            line-height: 1.45;
        }

        .center {
            text-align: center;
        }

        .judul {
            font-size: 13px;
            font-weight: bold;
        }

        .garis {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }

        .baris {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin: 4px 0;
        }

        .baris span:last-child {
            text-align: right;
            overflow-wrap: anywhere;
        }

        .barang {
            margin: 6px 0;
            overflow-wrap: anywhere;
        }

        .tombol-cetak {
            width: 100%;
            margin-top: 12px;
            padding: 9px;
            border: 0;
            border-radius: 4px;
            background: #2563eb;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
        }

        .tombol-kembali {
            display: block;
            margin-top: 8px;
            padding: 9px;
            border-radius: 4px;
            background: #e2e8f0;
            color: #1e293b;
            text-align: center;
            text-decoration: none;
        }

        @media screen {
            body {
                margin: 15px auto;
                box-shadow: 0 0 8px rgba(0, 0, 0, .15);
            }
        }

        @media print {
            .tombol-cetak,
            .tombol-kembali {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <main class="struk">
        <header class="center">
            <div class="judul">PEMINJAMAN BARANG SEKOLAH</div>
            <div>BUKTI PENGAJUAN PEMINJAMAN</div>
        </header>

        <div class="garis"></div>
        <div class="baris">
            <span>No. Pengajuan</span>
            <span>PM-<?= str_pad((string) $peminjaman['id_peminjaman'], 5, '0', STR_PAD_LEFT) ?></span>
        </div>
        <div class="baris">
            <span>Tanggal Cetak</span>
            <span><?= date('d-m-Y H:i') ?></span>
        </div>

        <div class="garis"></div>
        <strong>DATA PEMINJAM</strong>
        <div class="baris">
            <span>Nama</span>
            <span><?= e($peminjaman['nama']) ?></span>
        </div>
        <div class="baris">
            <span>Username</span>
            <span><?= e($peminjaman['username']) ?></span>
        </div>

        <div class="garis"></div>
        <strong>DATA BARANG</strong>
        <div class="barang">
            <strong><?= e($peminjaman['nama_barang']) ?></strong><br>
            Kode: <?= e($peminjaman['kode_barang']) ?>
        </div>
        <div class="baris">
            <span>Jumlah</span>
            <span><?= (int) $peminjaman['jumlah'] ?> unit</span>
        </div>

        <div class="garis"></div>
        <strong>INFORMASI PEMINJAMAN</strong>
        <div class="baris">
            <span>Tanggal Pinjam</span>
            <span><?= tanggalStrukPeminjaman((string) $peminjaman['tgl_pinjam']) ?></span>
        </div>
        <div class="baris">
            <span>Batas Kembali</span>
            <span><?= tanggalStrukPeminjaman((string) $peminjaman['tgl_kembali']) ?></span>
        </div>
        <div class="baris">
            <span>Status</span>
            <span><?= e(ucfirst($peminjaman['status'])) ?></span>
        </div>

        <div class="garis"></div>
        <p class="center">Simpan bukti pengajuan ini.<br>Terima kasih.</p>
        <button class="tombol-cetak" type="button" onclick="window.print()">
            CETAK STRUK
        </button>
        <a class="tombol-kembali" href="peminjaman.php">
            Kembali ke Data Pengajuan
        </a>
    </main>
</body>
</html>
