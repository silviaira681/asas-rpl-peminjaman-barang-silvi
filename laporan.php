<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

wajibRole(['admin', 'petugas']);

// Mengambil filter tanggal
$tanggalAwal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggalAkhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');
$namaPeminjamFilter = trim((string) ($_GET['nama_peminjam'] ?? ''));
$namaBarangFilter = trim((string) ($_GET['nama_barang'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
$statusTersedia = ['menunggu', 'disetujui', 'ditolak', 'dikembalikan'];

if (!in_array($statusFilter, $statusTersedia, true)) {
    $statusFilter = '';
}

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
";

$kondisi = ['DATE(p.tgl_pinjam) BETWEEN ? AND ?'];
$parameter = [$tanggalAwal, $tanggalAkhir];

if ($namaPeminjamFilter !== '') {
    $kondisi[] = 'u.nama LIKE ?';
    $parameter[] = '%' . $namaPeminjamFilter . '%';
}

if ($namaBarangFilter !== '') {
    $kondisi[] = 'b.nama_barang LIKE ?';
    $parameter[] = '%' . $namaBarangFilter . '%';
}

if ($statusFilter !== '') {
    $kondisi[] = 'p.status = ?';
    $parameter[] = $statusFilter;
}

$sql .= ' WHERE ' . implode(' AND ', $kondisi) . ' ORDER BY p.tgl_pinjam DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($parameter);
$dataLaporan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung statistik
$totalPeminjaman = count($dataLaporan);
$totalMenunggu = 0;
$totalDisetujui = 0;
$totalDitolak = 0;
$totalDikembalikan = 0;
$totalDenda = 0;
$teksStatusFilter = $statusFilter === '' ? 'Semua' : ucfirst($statusFilter);
$teksPeminjamFilter = $namaPeminjamFilter === '' ? 'Semua' : $namaPeminjamFilter;
$teksBarangFilter = $namaBarangFilter === '' ? 'Semua' : $namaBarangFilter;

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

    .status {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 12px;
        background: #e2e8f0;
        color: #334155;
    }

    .print-header {
        display: none;
    }

    body.pdf-export .sidebar,
    body.pdf-export .topbar,
    body.pdf-export .filter-box,
    body.pdf-export .aksi-laporan {
        display: none !important;
    }

    body.pdf-export .main-content {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }

    body.pdf-export .content {
        box-shadow: none !important;
    }

    body.pdf-export .print-header {
        display: block;
        margin-bottom: 16px;
    }

    body.pdf-export .statistik {
        grid-template-columns: repeat(6, 1fr);
    }

    body.pdf-export table {
        font-size: 9px;
    }

    body.pdf-export th,
    body.pdf-export td {
        padding: 5px 4px;
        font-size: 9px;
        overflow-wrap: anywhere;
    }

    body.pdf-export .status {
        background: transparent;
        color: #000;
    }

    @page {
        size: landscape;
        margin: 12mm;
    }

    @media print {
        .sidebar,
        .topbar,
        .filter-box,
        .aksi-laporan {
            display: none !important;
        }

        .print-header {
            display: block;
            margin-bottom: 16px;
        }

        .print-header h1 {
            margin-bottom: 6px;
            font-size: 20px;
        }

        .print-header p {
            font-size: 12px;
        }

        .main-content {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }

        .content {
            box-shadow: none !important;
            padding: 0 !important;
        }

        body {
            background: white;
            color: #000;
            font-size: 10px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .statistik {
            grid-template-columns: repeat(6, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }

        .stat-card {
            padding: 8px;
            break-inside: avoid;
        }

        .stat-card h3 {
            font-size: 9px;
        }

        .stat-card p {
            font-size: 14px;
        }

        table {
            width: 100%;
            table-layout: auto;
            margin-top: 8px;
            font-size: 9px;
        }

        th,
        td {
            padding: 5px 4px;
            font-size: 9px;
            overflow-wrap: anywhere;
        }

        thead {
            display: table-header-group;
        }

        tr {
            break-inside: avoid;
        }

        .status {
            padding: 0;
            background: transparent;
            color: #000;
        }
    }
</style>

<div class="print-header">
    <h1>Laporan Peminjaman Barang</h1>
    <p>
        Periode:
        <?= e(date('d-m-Y', strtotime($tanggalAwal))) ?>
        sampai
        <?= e(date('d-m-Y', strtotime($tanggalAkhir))) ?>
    </p>
    <p>
        Filter: Status <?= e($teksStatusFilter) ?> |
        Peminjam <?= e($teksPeminjamFilter) ?> |
        Barang <?= e($teksBarangFilter) ?>
    </p>
</div>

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

        <div class="field">
            <label>Nama Peminjam</label>
            <input type="text" name="nama_peminjam"
                   value="<?= e($namaPeminjamFilter) ?>"
                   placeholder="Cari nama peminjam">
        </div>

        <div class="field">
            <label>Nama Barang</label>
            <input type="text" name="nama_barang"
                   value="<?= e($namaBarangFilter) ?>"
                   placeholder="Cari nama barang">
        </div>

        <div class="field">
            <label>Status</label>
            <select name="status">
                <option value="">Semua Status</option>
                <?php foreach ($statusTersedia as $status): ?>
                    <option
                        value="<?= e($status) ?>"
                        <?= $statusFilter === $status ? 'selected' : '' ?>
                    >
                        <?= e(ucfirst($status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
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
            title="Untuk PDF, pilih Simpan sebagai PDF pada dialog cetak."
            onclick="window.print()">
        Cetak / Simpan PDF
    </button>

    <button type="button" class="btn" id="unduh-pdf">
        Unduh PDF
    </button>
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

<script src="https://cdn.jsdelivr.net/npm/html2pdf.js@0.10.2/dist/html2pdf.bundle.min.js"></script>
<script>
    const tombolUnduhPdf = document.getElementById('unduh-pdf');

    tombolUnduhPdf.addEventListener('click', async function () {
        if (typeof html2pdf !== 'function') {
            alert('Fitur PDF tidak tersedia. Periksa koneksi internet lalu coba lagi.');
            return;
        }

        const jendelaPdf = window.open('', '_blank');
        const kontenLaporan = document.querySelector('.content');
        const namaFile = 'laporan_peminjaman_<?= e($tanggalAwal) ?>_<?= e($tanggalAkhir) ?>.pdf';
        document.body.classList.add('pdf-export');
        tombolUnduhPdf.disabled = true;

        try {
            const pdf = await html2pdf()
                .set({
                    margin: 10,
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2, useCORS: true },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' },
                    pagebreak: { mode: ['css', 'legacy'] }
                })
                .from(kontenLaporan)
                .toPdf()
                .get('pdf');

            const pdfUrl = URL.createObjectURL(pdf.output('blob'));
            const tautanUnduh = document.createElement('a');
            tautanUnduh.href = pdfUrl;
            tautanUnduh.download = namaFile;
            document.body.appendChild(tautanUnduh);
            tautanUnduh.click();
            tautanUnduh.remove();

            if (jendelaPdf) {
                jendelaPdf.location.href = pdfUrl;
            } else {
                alert('Unduhan dimulai, tetapi browser memblokir tab PDF. Izinkan pop-up untuk membuka pratinjau PDF.');
            }
        } catch (error) {
            if (jendelaPdf) {
                jendelaPdf.close();
            }
            console.error('Gagal membuat PDF laporan:', error);
            alert('PDF gagal dibuat. Silakan coba lagi.');
        } finally {
            document.body.classList.remove('pdf-export');
            tombolUnduhPdf.disabled = false;
        }
    });
</script>

<?php
footerHalaman();
?>
