<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/gambar_barang.php';

wajibRole(['siswa']);

$stmt = $pdo->query("
    SELECT
        b.kode_barang,
        b.nama_barang,
        COALESCE(k.nama_kategori, '-') AS nama_kategori,
        b.stok,
        b.kondisi
    FROM barang b
    LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
    ORDER BY b.nama_barang ASC
");
$daftarBarang = $stmt->fetchAll(PDO::FETCH_ASSOC);

headerHalaman('Data Barang');
?>

<style>
    .barang-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
        gap: 16px;
    }

    .barang-card {
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
    }

    .gambar-barang {
        display: block;
        width: 100%;
        height: 150px;
        object-fit: contain;
        padding: 10px;
        background: #eff6ff;
    }

    .barang-card-info {
        display: grid;
        gap: 6px;
        padding: 12px;
        font-size: 13px;
    }

    .barang-card-info h4 {
        color: #172554;
        font-size: 15px;
    }

    .barang-kode {
        color: #64748b;
        font-size: 12px;
    }

    .gambar-kosong {
        display: inline-flex;
        width: 80px;
        height: 80px;
        align-items: center;
        justify-content: center;
        padding: 6px;
        border-radius: 6px;
        background: #f1f5f9;
        color: #64748b;
        font-size: 11px;
        text-align: center;
    }
</style>

<h3>Data Barang</h3>

<?php if ($daftarBarang): ?>
    <div class="barang-grid">
        <?php foreach ($daftarBarang as $barang): ?>
            <?php
            $gambar = gambarBarang((string) $barang['kode_barang'])
                ?? ilustrasiBarang((string) $barang['nama_barang'], (string) $barang['nama_kategori']);
            ?>
            <article class="barang-card">
                <img
                    class="gambar-barang"
                    src="<?= e($gambar) ?>"
                    alt="Ilustrasi <?= e($barang['nama_barang']) ?>"
                    loading="lazy"
                >
                <div class="barang-card-info">
                    <h4><?= e($barang['nama_barang']) ?></h4>
                    <span class="barang-kode"><?= e($barang['kode_barang']) ?></span>
                    <span>Kategori: <?= e($barang['nama_kategori']) ?></span>
                    <span>Stok: <?= (int) $barang['stok'] ?></span>
                    <span>Kondisi: <?= e($barang['kondisi']) ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p>Belum ada data barang.</p>
<?php endif; ?>

<?php
footerHalaman();
?>
