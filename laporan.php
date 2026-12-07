<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

wajibRole(['admin', 'petugas']);

// Mengambil filter tanggal
$tanggalAwal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Validasi format tanggal
function tanggalValid(string $tanggal): bool
{
    $date = DateTime::createFromFormat('Y-m-d', $tanggal);

    return $date && $date->format('Y-m-d') === $tanggal;
}

if (!tanggalValid($tanggalAwal) || !tanggalValid($tanggalAkhir)) {
    exit('Format tanggal tidak valid.');
}

if ($tanggalAwal > $tanggalAkhir) {
    exit('Tanggal awal tidak boleh melebihi tanggal akhir.');
}

// Mengambil data laporan
$sql = "
    SELECT
        p.id_peminjaman,
        u.nama,
        b.kode_barang,
        b.nama_barang,
        p.jumlah,
        p.tgl_pinjam,
        p.tgl_kembali,
        p.status,
        pg.tgl_dikembalikan,
        COALESCE(pg.terlambat, 0) AS terlambat,
        COALESCE(pg.denda, 0) AS denda
    FROM peminjaman p
    INNER JOIN users u ON p.id_user = u.id_user
    INNER JOIN barang b ON p.id_barang = b.id_barang
    LEFT JOIN pengembalian pg
        ON p.id_peminjaman = pg.id_peminjaman
    WHERE DATE(p.tgl_pinjam) BETWEEN ? AND ?
    ORDER BY p.tgl_pinjam DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$tanggalAwal, $tanggalAkhir]);
$dataLaporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung statistik
$totalPeminjaman = count($dataLaporan);
$totalMenunggu = 0;
$totalDisetujui = 0;
$totalDitolak = 0;
$totalDikembalikan = 0;
$totalDenda = 0;

foreach ($dataLaporan as $data) {
    switch ($data['status']) {
        case 'menunggu':
            $totalMenunggu++;
            break;
        case 'disetujui':
            $totalDisetujui++;
            break;
        case 'ditolak':
            $totalDitolak++;
            break;
        case 'dikembalikan':
            $totalDikembalikan++;
            break;
    }

    $totalDenda += (int) $data['denda'];
}

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_peminjaman_' . date('Ymd_His') . '.csv"');

    $output = fopen('php://output', 'w');

    // BOM agar karakter Indonesia terbaca dengan baik di Excel
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'No',
        'Nama Peminjam',
        'Kode Barang',
        'Nama Barang',
        'Jumlah',
        'Tanggal Pinjam',
        'Batas Kembali',
        'Tanggal Dikembalikan',
        'Status',
        'Terlambat (Hari)',
        'Denda'
    ], ';');

    foreach ($dataLaporan as $index => $data) {
        fputcsv($output, [
            $index + 1,
            $data['nama'],
            $data['kode_barang'],
            $data['nama_barang'],
            $data['jumlah'],
            $data['tgl_pinjam'],
            $data['tgl_kembali'],
            $data['tgl_dikembalikan'] ?? '-',
            ucfirst($data['status']),
            $data['terlambat'],
            $data['denda']
        ], ';');
    }

    fclose($output);
    exit;
}

headerHalaman('Laporan Peminjaman Barang');
?>

<style>
    .filter-box {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        align-items: end;
        margin-bottom: 20px;
    }

    .filter-box .field {
        flex: 1;
        min-width: 180px;
    }

    .filter-box label {
        display: block;
        font-weight: bold;
        font-size: 14px;
    }

    .statistik {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 15px;
        margin-bottom: 25px;
    }

    .stat-card {
        background: #eff6ff;
        padding: 18px;
        border-radius: 9px;
        border-left: 4px solid #2563eb;
    }

    .stat-card h3 {
        font-size: 13px;
        color: #475569;
        margin-bottom: 8px;
    }

    .stat-card p {
        font-size: 23px;
        font-weight: bold;
        color: #172554;
    }

    .aksi-laporan {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .btn-cetak {
        background: #15803d;
    }

    .btn-cetak:hover {
        background: #166534;
    }

    .btn-csv {
        background: #d97706;
    }

    .btn-csv:hover {
        background: #b45309;
    }

    .status {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 12px;
        background: #e2e8f0;
        color: #334155;
    }

    @media print {
        .sidebar,
        .topbar,
        .filter-box,
        .aksi-laporan {
            display: none !important;
        }

        .main-content {
            margin: 0 !important;
            padding: 0 !important;
        }

        .content {
            box-shadow: none !important;
            padding: 0 !important;
        }

        body {
            background: white;
        }
    }
</style>

<div class="filter-box">
    <form method="GET" action="laporan.php"
          style="display:flex; gap:15px; flex-wrap:wrap; width:100%; align-items:end;">

        <div class="field">
            <label>Tanggal Awal</label>
            <input type="date" name="tanggal_awal"
                   value="<?= e($tanggalAwal) ?>" required>
        </div>

        <div class="field">
            <label>Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir"
                   value="<?= e($tanggalAkhir) ?>" required>
        </div>

        <button type="submit">Tampilkan Laporan</button>
    </form>
</div>

<div class="statistik">
    <div class="stat-card">
        <h3>Total Peminjaman</h3>
        <p><?= $totalPeminjaman ?></p>
    </div>

    <div class="stat-card">
        <h3>Menunggu</h3>
        <p><?= $totalMenunggu ?></p>
    </div>

    <div class="stat-card">
        <h3>Disetujui</h3>
        <p><?= $totalDisetujui ?></p>
    </div>

    <div class="stat-card">
        <h3>Ditolak</h3>
        <p><?= $totalDitolak ?></p>
    </div>

    <div class="stat-card">
        <h3>Dikembalikan</h3>
        <p><?= $totalDikembalikan ?></p>
    </div>

    <div class="stat-card">
        <h3>Total Denda</h3>
        <p style="font-size:18px;">
            Rp <?= number_format($totalDenda, 0, ',', '.') ?>
        </p>
    </div>
</div>

<div class="aksi-laporan">
    <button type="button" class="btn-cetak"
            onclick="window.print()">
        Cetak Laporan
    </button>

    <a class="btn btn-csv"
       href="laporan.php?tanggal_awal=<?= e($tanggalAwal) ?>&tanggal_akhir=<?= e($tanggalAkhir) ?>&export=csv">
        Export Excel / CSV
    </a>
</div>

<h3>Detail Laporan Peminjaman</h3>

<p style="margin-top:8px; color:#64748b;">
    Periode:
    <?= e(date('d-m-Y', strtotime($tanggalAwal))) ?>
    sampai
    <?= e(date('d-m-Y', strtotime($tanggalAkhir))) ?>
</p>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Peminjam</th>
            <th>Barang</th>
            <th>Jumlah</th>
            <th>Tanggal Pinjam</th>
            <th>Batas Kembali</th>
            <th>Tanggal Dikembalikan</th>
            <th>Status</th>
            <th>Terlambat</th>
            <th>Denda</th>
        </tr>
    </thead>

    <tbody>
        <?php if (empty($dataLaporan)): ?>
            <tr>
                <td colspan="10" style="text-align:center;">
                    Belum ada data peminjaman pada periode ini.
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($dataLaporan as $index => $data): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= e($data['nama']) ?></td>
                    <td>
                        <?= e($data['nama_barang']) ?><br>
                        <small><?= e($data['kode_barang']) ?></small>
                    </td>
                    <td><?= (int) $data['jumlah'] ?></td>
                    <td><?= e($data['tgl_pinjam']) ?></td>
                    <td><?= e($data['tgl_kembali']) ?></td>
                    <td><?= e($data['tgl_dikembalikan'] ?? '-') ?></td>
                    <td>
                        <span class="status">
                            <?= e(ucfirst($data['status'])) ?>
                        </span>
                    </td>
                    <td><?= (int) $data['terlambat'] ?> hari</td>
                    <td>
                        Rp <?= number_format((int) $data['denda'], 0, ',', '.') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php
footerHalaman();
?>
