<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

wajibRole(['admin', 'petugas']);

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT id_barang, kode_barang, nama_barang, stok, kondisi
    FROM barang
    WHERE id_barang = ?
    LIMIT 1
");
$stmt->execute([$id]);

$barang = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$barang) {
    die('Data barang tidak ditemukan.');
}

$stok = max(0, (int)$barang['stok']);
$kodeDasar = preg_replace('/[^0-9]/', '', (string)$barang['kode_barang']);

if ($kodeDasar === '') {
    die('Kode barang harus berupa angka agar dapat dibuat menjadi barcode.');
}

$namaBarang = htmlspecialchars(
    (string)$barang['nama_barang'],
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Barcode Barang</title>

    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 20px;
        }

        .header {
            max-width: 1000px;
            margin: 0 auto 20px;
            background: white;
            padding: 20px;
            border-radius: 10px;
        }

        .header h2 {
            margin-top: 0;
        }

        .tombol {
            display: inline-block;
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            color: white;
            cursor: pointer;
            margin: 5px 3px;
            font-size: 14px;
        }

        .btn-cetak {
            background: #2563eb;
        }

        .btn-kembali {
            background: #475569;
        }

        .info {
            color: #475569;
            font-size: 14px;
        }

        .barcode-container {
            max-width: 1000px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }

        .label-barcode {
            background: white;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 8px;
            text-align: center;
            min-height: 125px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .nomor-unit {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .label-barcode svg {
            width: 100%;
            max-width: 220px;
            height: 55px;
        }

        .angka-barcode {
            font-size: 12px;
            font-weight: bold;
            margin-top: 5px;
            letter-spacing: 1px;
            overflow-wrap: anywhere;
        }

        .nama-barang {
            font-size: 10px;
            margin-top: 5px;
            color: #334155;
        }

        .kosong {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
        }

        @media print {
            @page {
                size: A4;
                margin: 10mm;
            }

            body {
                background: white;
                padding: 0;
            }

            .header {
                display: none;
            }

            .barcode-container {
                max-width: none;
                gap: 8px;
            }

            .label-barcode {
                border: 1px solid #999;
                border-radius: 0;
                break-inside: avoid;
                page-break-inside: avoid;
            }
        }

        @media screen and (max-width: 650px) {
            .barcode-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>

<body>

<div class="header">
    <h2>Cetak Barcode Barang</h2>

    <p><strong>Nama Barang:</strong> <?= $namaBarang ?></p>
    <p><strong>Kode Dasar:</strong> <?= htmlspecialchars($kodeDasar) ?></p>
    <p><strong>Jumlah Stok:</strong> <?= $stok ?> unit</p>

    <p class="info">
        Setiap unit akan mendapatkan nomor barcode yang berbeda.
    </p>

    <button class="tombol btn-cetak" onclick="window.print()">
        Cetak / Ekspor PDF
    </button>

    <a href="barang.php" class="tombol btn-kembali">
        Kembali ke Data Barang
    </a>
</div>

<?php if ($stok > 0): ?>

<div class="barcode-container">

    <?php for ($i = 1; $i <= $stok; $i++): ?>

        <?php
        // Nomor unit ditambahkan di belakang kode dasar.
        $nomorBarcode = $kodeDasar . $i;
        ?>

        <div class="label-barcode">

            <div class="nomor-unit">
                Label <?= $i ?> dari <?= $stok ?>
            </div>

            <svg
                class="barcode"
                data-code="<?= htmlspecialchars($nomorBarcode, ENT_QUOTES, 'UTF-8') ?>"
            ></svg>

            <div class="angka-barcode">
                <?= htmlspecialchars($nomorBarcode) ?>
            </div>

            <div class="nama-barang">
                <?= $namaBarang ?>
            </div>

        </div>

    <?php endfor; ?>

</div>

<?php else: ?>

<div class="kosong">
    <h3>Stok barang kosong</h3>
    <p>Barang ini belum memiliki unit untuk dicetak barcode.</p>
</div>

<?php endif; ?>

<script>
document.querySelectorAll('.barcode').forEach(function (svg) {
    const nomor = svg.dataset.code;

    JsBarcode(svg, nomor, {
        format: 'CODE128',
        lineColor: '#000000',
        width: 1.5,
        height: 45,
        displayValue: false,
        margin: 2
    });
});
</script>

</body>
</html>
