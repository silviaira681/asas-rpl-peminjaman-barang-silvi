<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

wajibRole(['admin', 'petugas']);

// Mengambil seluruh data barang
$stmt = $pdo->query("
    SELECT kode_barang, nama_barang
    FROM barang
    WHERE kode_barang IS NOT NULL
      AND kode_barang != ''
    ORDER BY nama_barang ASC
");

$barang = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengamankan output HTML
function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cetak Barcode Barang</title>

    <!-- Library pembuat barcode Code 128 -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
            color: #222;
        }

        .toolbar {
            max-width: 1000px;
            margin: 0 auto 20px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
        }

        .toolbar h2 {
            margin-top: 0;
        }

        .toolbar p {
            color: #64748b;
        }

        .btn {
            display: inline-block;
            padding: 11px 17px;
            border: none;
            border-radius: 6px;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
            margin: 4px;
        }

        .btn-pdf {
            background: #dc3545;
        }

        .btn-cetak {
            background: #2563eb;
        }

        .btn-kembali {
            background: #64748b;
        }

        .lembar {
            max-width: 1000px;
            margin: auto;
            padding: 15px;
            background: white;
        }

        .judul {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            margin: 5px 0 22px;
        }

        .daftar {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .label {
            min-width: 0;
            min-height: 115px;
            padding: 10px 6px;
            border: 1px solid #777;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .nama {
            width: 100%;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 7px;
            overflow-wrap: anywhere;
        }

        .barcode {
            display: block;
            width: 100%;
            max-width: 280px;
            height: 55px;
        }

        .kode {
            font-size: 12px;
            margin-top: 4px;
        }

        .kosong {
            text-align: center;
            padding: 30px;
        }

        .status {
            color: #b91c1c;
            margin-top: 10px;
            font-size: 13px;
        }

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {
            body {
                padding: 0;
                background: white;
            }

            .toolbar {
                display: none !important;
            }

            .lembar {
                max-width: none;
                padding: 0;
            }

            .judul {
                font-size: 17px;
                margin-bottom: 18px;
            }

            .daftar {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 8px;
            }

            .label {
                min-height: 105px;
                padding: 7px 4px;
            }

            .barcode {
                height: 50px;
            }
        }
    </style>
</head>

<body>

    <!-- BAGIAN TOMBOL -->
    <div class="toolbar">

        <h2>Cetak Barcode Inventaris</h2>

        <p>
            Jumlah barang:
            <strong><?= count($barang) ?> barang</strong>
        </p>

        <button type="button"
                class="btn btn-pdf"
                onclick="eksporPDF()">
            📄 Ekspor PDF
        </button>

        <button type="button"
                class="btn btn-cetak"
                onclick="cetakBarcode()">
            🖨️ Cetak Barcode
        </button>

        <a href="barang.php" class="btn btn-kembali">
            ← Kembali
        </a>

        <div id="status" class="status"></div>

    </div>

    <!-- BAGIAN BARCODE -->
    <div class="lembar">

        <div class="judul">
            BARCODE INVENTARIS BARANG SEKOLAH
        </div>

        <?php if (count($barang) > 0): ?>

            <div class="daftar">

                <?php foreach ($barang as $index => $b): ?>

                    <div class="label">

                        <div class="nama">
                            <?= h($b['nama_barang']) ?>
                        </div>

                        <svg
                            class="barcode"
                            data-kode="<?= h($b['kode_barang']) ?>">
                        </svg>

                        <div class="kode">
                            <?= h($b['kode_barang']) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="kosong">
                Belum ada data barang yang memiliki kode barcode.
            </div>

        <?php endif; ?>

    </div>

    <script>
        const statusElement = document.getElementById('status');

        // Membuat barcode asli Code 128
        function buatSemuaBarcode() {

            if (typeof JsBarcode === 'undefined') {
                throw new Error('Library barcode belum berhasil dimuat.');
            }

            const semuaBarcode = document.querySelectorAll('.barcode');

            semuaBarcode.forEach(function(svg) {

                const kode = svg.dataset.kode;

                if (!kode) {
                    throw new Error('Terdapat barang yang tidak memiliki kode.');
                }

                JsBarcode(svg, kode, {
                    format: 'CODE128',
                    lineColor: '#000000',
                    background: '#ffffff',
                    width: 2,
                    height: 50,
                    displayValue: false,
                    margin: 2
                });

            });
        }

        // Ekspor PDF melalui fitur Save as PDF browser
        function eksporPDF() {

            try {
                buatSemuaBarcode();

                statusElement.textContent = '';

                window.print();

            } catch (error) {
                statusElement.textContent = error.message;
            }
        }

        // Cetak menggunakan printer
        function cetakBarcode() {

            try {
                buatSemuaBarcode();

                statusElement.textContent = '';

                window.print();

            } catch (error) {
                statusElement.textContent = error.message;
            }
        }

        // Membuat barcode otomatis ketika halaman dibuka
        window.addEventListener('load', function() {

            try {
                buatSemuaBarcode();
                statusElement.textContent = '';

            } catch (error) {
                statusElement.textContent = error.message;
            }

        });
    </script>

</body>
</html>
