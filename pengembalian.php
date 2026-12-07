<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

wajibRole(['admin', 'petugas']);

$pesan = '';
$error = '';
$strukTerakhir = 0;

// ========================================
// HALAMAN CETAK STRUK 58 MM
// ========================================
if (isset($_GET['cetak'])) {
    $idCetak = (int) $_GET['cetak'];

    if ($idCetak <= 0) {
        exit('Nomor transaksi tidak valid.');
    }

    $stmtCetak = $pdo->prepare("
        SELECT
            pg.id_pengembalian,
            pg.tgl_dikembalikan,
            pg.terlambat,
            pg.denda,
            p.id_peminjaman,
            p.jumlah,
            p.tgl_pinjam,
            p.tgl_kembali,
            u.nama,
            u.username,
            b.kode_barang,
            b.nama_barang
        FROM pengembalian pg
        INNER JOIN peminjaman p
            ON p.id_peminjaman = pg.id_peminjaman
        INNER JOIN users u
            ON u.id_user = p.id_user
        INNER JOIN barang b
            ON b.id_barang = p.id_barang
        WHERE pg.id_pengembalian = ?
        LIMIT 1
    ");

    $stmtCetak->execute([$idCetak]);
    $struk = $stmtCetak->fetch(PDO::FETCH_ASSOC);

    if (!$struk) {
        exit('Data transaksi pengembalian tidak ditemukan.');
    }

    function rupiahStruk($angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }

    function tanggalStruk($tanggal): string
    {
        if (!$tanggal) {
            return '-';
        }

        $waktu = strtotime((string) $tanggal);

        return $waktu ? date('d-m-Y', $waktu) : '-';
    }
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Struk Pengembalian</title>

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
                margin: 0;
                padding: 0;
                width: 58mm;
                background: #fff;
                color: #000;
                font-family: Arial, Helvetica, sans-serif;
            }

            .struk {
                width: 58mm;
                padding: 3mm 3mm 5mm;
                margin: 0 auto;
                font-size: 10px;
                line-height: 1.4;
            }

            .center {
                text-align: center;
            }

            .judul {
                font-size: 13px;
                font-weight: bold;
                margin-bottom: 3px;
            }

            .subjudul {
                font-size: 10px;
            }

            .garis {
                border-top: 1px dashed #000;
                margin: 7px 0;
            }

            .baris {
                display: flex;
                justify-content: space-between;
                gap: 5px;
                margin: 3px 0;
            }

            .baris span:first-child {
                flex: 0 0 43%;
            }

            .baris span:last-child {
                flex: 1;
                text-align: right;
                overflow-wrap: anywhere;
            }

            .barang {
                margin: 5px 0;
            }

            .barang strong {
                display: block;
                overflow-wrap: anywhere;
            }

            .total {
                font-size: 12px;
                font-weight: bold;
                margin-top: 5px;
            }

            .footer {
                margin-top: 12px;
                text-align: center;
                font-size: 10px;
            }

            .tombol-cetak {
                display: block;
                width: 100%;
                margin: 15px auto;
                padding: 10px;
                border: none;
                border-radius: 5px;
                background: #2563eb;
                color: white;
                font-size: 14px;
                cursor: pointer;
            }

            @media screen {
                body {
                    margin: 15px auto;
                    box-shadow: 0 0 8px rgba(0,0,0,.15);
                }
            }

            @media print {
                html,
                body {
                    width: 58mm;
                    margin: 0;
                    padding: 0;
                }

                .tombol-cetak {
                    display: none !important;
                }

                .struk {
                    margin: 0;
                    padding-top: 2mm;
                }
            }
        </style>
    </head>

    <body>

        <div class="struk">

            <div class="center">
                <div class="judul">
                    PEMINJAMAN BARANG SEKOLAH
                </div>

                <div class="subjudul">
                    BUKTI PENGEMBALIAN BARANG
                </div>
            </div>

            <div class="garis"></div>

            <div class="baris">
                <span>No. Struk</span>
                <span>
                    PG-<?= str_pad((string) $struk['id_pengembalian'], 5, '0', STR_PAD_LEFT) ?>
                </span>
            </div>

            <div class="baris">
                <span>No. Peminjaman</span>
                <span>
                    PM-<?= str_pad((string) $struk['id_peminjaman'], 5, '0', STR_PAD_LEFT) ?>
                </span>
            </div>

            <div class="baris">
                <span>Tanggal Cetak</span>
                <span><?= date('d-m-Y H:i') ?></span>
            </div>

            <div class="garis"></div>

            <strong>DATA PEMINJAM</strong>

            <div class="baris">
                <span>Nama</span>
                <span><?= e($struk['nama']) ?></span>
            </div>

            <div class="baris">
                <span>Username</span>
                <span><?= e($struk['username']) ?></span>
            </div>

            <div class="garis"></div>

            <strong>DATA BARANG</strong>

            <div class="barang">
                <strong><?= e($struk['nama_barang']) ?></strong>
                Kode: <?= e($struk['kode_barang']) ?>
            </div>

            <div class="baris">
                <span>Jumlah</span>
                <span><?= (int) $struk['jumlah'] ?> unit</span>
            </div>

            <div class="garis"></div>

            <strong>INFORMASI PENGEMBALIAN</strong>

            <div class="baris">
                <span>Tgl. Pinjam</span>
                <span><?= tanggalStruk($struk['tgl_pinjam']) ?></span>
            </div>

            <div class="baris">
                <span>Batas Kembali</span>
                <span><?= tanggalStruk($struk['tgl_kembali']) ?></span>
            </div>

            <div class="baris">
                <span>Tgl. Dikembalikan</span>
                <span><?= tanggalStruk($struk['tgl_dikembalikan']) ?></span>
            </div>

            <div class="baris">
                <span>Keterlambatan</span>
                <span><?= (int) $struk['terlambat'] ?> hari</span>
            </div>

            <div class="garis"></div>

            <div class="baris total">
                <span>TOTAL DENDA</span>
                <span><?= rupiahStruk($struk['denda']) ?></span>
            </div>

            <div class="garis"></div>

            <div class="footer">
                Barang telah dicatat<br>
                sebagai barang dikembalikan.
                <br><br>
                Terima kasih.
                <br><br>
                Petugas Peminjaman Barang
            </div>

            <button
                class="tombol-cetak"
                onclick="window.print()"
                type="button"
            >
                CETAK STRUK
            </button>

        </div>

    </body>
    </html>
    <?php
    exit;
}

// ========================================
// PROSES PENGEMBALIAN
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        periksaCSRF();

        $id = (int) ($_POST['id_peminjaman'] ?? 0);

        if ($id <= 0) {
            throw new RuntimeException('ID peminjaman tidak valid.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT
                p.*,
                b.id_barang,
                b.nama_barang
            FROM peminjaman p
            INNER JOIN barang b
                ON b.id_barang = p.id_barang
            WHERE p.id_peminjaman = ?
            FOR UPDATE
        ");

        $stmt->execute([$id]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$p || $p['status'] !== 'disetujui') {
            throw new RuntimeException(
                'Peminjaman tidak tersedia untuk dikembalikan.'
            );
        }

        $cek = $pdo->prepare("
            SELECT id_pengembalian
            FROM pengembalian
            WHERE id_peminjaman = ?
        ");

        $cek->execute([$id]);

        if ($cek->fetch()) {
            throw new RuntimeException(
                'Pengembalian untuk peminjaman ini sudah tercatat.'
            );
        }

        $tanggalKembali = date('Y-m-d');

        $tanggalRencana = new DateTime(
            substr((string) $p['tgl_kembali'], 0, 10)
        );

        $tanggalAktual = new DateTime($tanggalKembali);

        $terlambat = 0;

        if ($tanggalAktual > $tanggalRencana) {
            $terlambat = (int) $tanggalRencana
                ->diff($tanggalAktual)->days;
        }

        // Denda Rp1.000 per hari keterlambatan.
        $denda = $terlambat * 1000;

        $insert = $pdo->prepare("
            INSERT INTO pengembalian
            (
                id_peminjaman,
                tgl_dikembalikan,
                terlambat,
                denda
            )
            VALUES (?, ?, ?, ?)
        ");

        $insert->execute([
            $id,
            $tanggalKembali,
            $terlambat,
            $denda
        ]);

        $strukTerakhir = (int) $pdo->lastInsertId();

        $update = $pdo->prepare("
            UPDATE peminjaman
            SET status = 'dikembalikan'
            WHERE id_peminjaman = ?
        ");

        $update->execute([$id]);

        // Mengembalikan stok barang.
        // Jika trigger database kamu juga menambahkan stok,
        // jangan lakukan penambahan stok dua kali.
        $stok = $pdo->prepare("
            UPDATE barang
            SET stok = stok + ?
            WHERE id_barang = ?
        ");

        $stok->execute([
            $p['jumlah'],
            $p['id_barang']
        ]);

        $pdo->commit();

        $pesan = 'Pengembalian berhasil dicatat. Terlambat ' .
            $terlambat . ' hari. Denda ' .
            'Rp ' . number_format($denda, 0, ',', '.');

        try {
            catatAktivitas(
                'Mencatat pengembalian barang: ' .
                $p['nama_barang']
            );
        } catch (Throwable $logError) {
            // Tidak membatalkan proses utama.
        }

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $ex instanceof RuntimeException
            ? $ex->getMessage()
            : 'Pengembalian gagal diproses. Periksa struktur tabel dan trigger database.';
    }
}

// ========================================
// PEMINJAMAN YANG BELUM DIKEMBALIKAN
// ========================================
$tersedia = $pdo->query("
    SELECT
        p.*,
        u.nama,
        b.nama_barang,
        b.kode_barang
    FROM peminjaman p
    INNER JOIN users u
        ON u.id_user = p.id_user
    INNER JOIN barang b
        ON b.id_barang = p.id_barang
    LEFT JOIN pengembalian pg
        ON pg.id_peminjaman = p.id_peminjaman
    WHERE p.status = 'disetujui'
      AND pg.id_pengembalian IS NULL
    ORDER BY p.tgl_kembali ASC
")->fetchAll(PDO::FETCH_ASSOC);

// ========================================
// RIWAYAT PENGEMBALIAN
// ========================================
$riwayat = $pdo->query("
    SELECT
        pg.*,
        p.id_peminjaman,
        p.tgl_pinjam,
        p.tgl_kembali,
        u.nama,
        b.nama_barang,
        b.kode_barang,
        p.jumlah
    FROM pengembalian pg
    INNER JOIN peminjaman p
        ON p.id_peminjaman = pg.id_peminjaman
    INNER JOIN users u
        ON u.id_user = p.id_user
    INNER JOIN barang b
        ON b.id_barang = p.id_barang
    ORDER BY pg.id_pengembalian DESC
")->fetchAll(PDO::FETCH_ASSOC);

headerHalaman('Data Pengembalian');
?>

<style>
    .panel {
        background: #fff;
        padding: 22px;
        border-radius: 12px;
        margin-bottom: 22px;
        box-shadow: 0 2px 10px rgba(0,0,0,.05);
    }

    .panel h3 {
        margin: 0 0 18px;
        color: #172554;
    }

    .alert {
        padding: 13px 16px;
        border-radius: 8px;
        margin-bottom: 16px;
        background: #dcfce7;
        color: #166534;
    }

    .alert.error {
        background: #fee2e2;
        color: #991b1b;
    }

    .table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .actions {
        display: flex;
        gap: 7px;
        align-items: center;
        flex-wrap: wrap;
    }

    .btn-success {
        display: inline-block;
        background: #16a34a;
        color: #fff;
        border: none;
        border-radius: 6px;
        padding: 9px 12px;
        cursor: pointer;
        text-decoration: none;
        font-size: 13px;
    }

    .btn-print {
        display: inline-block;
        background: #2563eb;
        color: #fff;
        border-radius: 6px;
        padding: 9px 12px;
        text-decoration: none;
        font-size: 13px;
    }

    .empty {
        text-align: center;
        padding: 20px;
        color: #64748b;
    }

    .receipt-link {
        display: inline-block;
        margin-top: 8px;
    }
</style>

<?php if ($pesan !== ''): ?>
    <div class="alert">
        <?= e($pesan) ?>

        <?php if ($strukTerakhir > 0): ?>
            <br>
            <a
                class="btn-print receipt-link"
                href="pengembalian.php?cetak=<?= $strukTerakhir ?>"
                target="_blank"
                rel="noopener"
            >
                Cetak Struk 58 mm
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<section class="panel">

    <h3>Peminjaman yang Belum Dikembalikan</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Peminjam</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Batas Kembali</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($tersedia): ?>

                    <?php foreach ($tersedia as $i => $p): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td><?= e($p['nama']) ?></td>

                            <td>
                                <?= e(
                                    $p['kode_barang'] .
                                    ' - ' .
                                    $p['nama_barang']
                                ) ?>
                            </td>

                            <td><?= (int) $p['jumlah'] ?></td>

                            <td><?= e($p['tgl_kembali']) ?></td>

                            <td>
                                <form
                                    method="post"
                                    onsubmit="return confirm('Catat pengembalian barang ini?')"
                                >
                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e(tokenCSRF()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_peminjaman"
                                        value="<?= (int) $p['id_peminjaman'] ?>"
                                    >

                                    <button
                                        class="btn-success"
                                        type="submit"
                                    >
                                        Proses Pengembalian
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            Tidak ada peminjaman yang menunggu pengembalian.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</section>

<section class="panel">

    <h3>Riwayat Pengembalian</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>No. Transaksi</th>
                    <th>Peminjam</th>
                    <th>Barang</th>
                    <th>Jumlah</th>
                    <th>Tanggal Kembali</th>
                    <th>Terlambat</th>
                    <th>Denda</th>
                    <th>Struk</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($riwayat): ?>

                    <?php foreach ($riwayat as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>

                            <td>
                                PG-<?= str_pad(
                                    (string) $r['id_pengembalian'],
                                    5,
                                    '0',
                                    STR_PAD_LEFT
                                ) ?>
                            </td>

                            <td><?= e($r['nama']) ?></td>

                            <td>
                                <?= e(
                                    $r['kode_barang'] .
                                    ' - ' .
                                    $r['nama_barang']
                                ) ?>
                            </td>

                            <td><?= (int) $r['jumlah'] ?></td>

                            <td><?= e($r['tgl_dikembalikan']) ?></td>

                            <td><?= (int) $r['terlambat'] ?> hari</td>

                            <td>
                                Rp <?= number_format(
                                    (float) $r['denda'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </td>

                            <td>
                                <a
                                    class="btn-print"
                                    href="pengembalian.php?cetak=<?= (int) $r['id_pengembalian'] ?>"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Cetak Struk
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            Belum ada riwayat pengembalian.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</section>

<?php footerHalaman(); ?>
