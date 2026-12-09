<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/gambar_barang.php';

wajibRole(['admin']);

$pesan = '';
$error = '';
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaCSRF();

    try {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'simpan') {
            $id = (int) ($_POST['id_kategori'] ?? 0);
            $nama = trim($_POST['nama_kategori'] ?? '');

            if ($nama === '') {
                throw new RuntimeException('Nama kategori wajib diisi.');
            }

            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE kategori SET nama_kategori=? WHERE id_kategori=?");
                $stmt->execute([$nama, $id]);
                $pesan = 'Kategori berhasil diperbarui.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)");
                $stmt->execute([$nama]);
                $pesan = 'Kategori berhasil ditambahkan.';
            }
        } elseif ($aksi === 'hapus') {
            $stmt = $pdo->prepare("DELETE FROM kategori WHERE id_kategori=?");
            $stmt->execute([(int) $_POST['id_kategori']]);
            $pesan = 'Kategori berhasil dihapus.';
        }
    } catch (PDOException $ex) {
        $error = 'Kategori tidak dapat disimpan atau dihapus. Pastikan nama tidak duplikat dan kategori tidak sedang digunakan barang.';
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM kategori WHERE id_kategori=?");
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch();
}

$daftar = $pdo->query("
    SELECT k.*, COUNT(b.id_barang) AS jumlah_barang
    FROM kategori k
    LEFT JOIN barang b ON b.id_kategori=k.id_kategori
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY k.id_kategori DESC
")->fetchAll();

headerHalaman('Data Kategori');
?>

<style>
    .kategori-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 16px;
    }

    .gambar-kategori {
        display: block;
        width: 100%;
        height: 150px;
        object-fit: cover;
        background: #eff6ff;
    }

    .kategori-card {
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
    }

    .kategori-card-info {
        display: grid;
        gap: 10px;
        padding: 14px;
    }

    .kategori-card-info h4 {
        margin: 0;
        color: #172554;
    }

    .kategori-card .actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
</style>

<?php if ($pesan): ?><div class="alert"><?= e($pesan) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<section class="panel">
<h3><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
<form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(tokenCSRF()) ?>">
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id_kategori" value="<?= e($edit['id_kategori'] ?? 0) ?>">

    <label>Nama Kategori</label>
    <input type="text" name="nama_kategori" required maxlength="100"
           placeholder="Contoh: Elektronik"
           value="<?= e($edit['nama_kategori'] ?? '') ?>">

    <button type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
    <?php if ($edit): ?><a class="btn btn-secondary" href="kategori.php">Batal</a><?php endif; ?>
</form>
</section>

<section class="panel">
<h3>Daftar Kategori</h3>
<?php if ($daftar): ?>
<div class="kategori-grid">
<?php foreach ($daftar as $k): ?>
    <article class="kategori-card">
        <img
            class="gambar-kategori"
            src="<?= e(ilustrasiKategori((string) $k['nama_kategori'])) ?>"
            alt="Ilustrasi kategori <?= e($k['nama_kategori']) ?>"
            loading="lazy"
        >
        <div class="kategori-card-info">
            <h4><?= e($k['nama_kategori']) ?></h4>
            <span>Jumlah barang: <?= e($k['jumlah_barang']) ?></span>
            <div class="actions">
                <a class="btn" href="kategori.php?edit=<?= e($k['id_kategori']) ?>">Edit</a>
                <form method="post" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                    <input type="hidden" name="csrf_token" value="<?= e(tokenCSRF()) ?>">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_kategori" value="<?= e($k['id_kategori']) ?>">
                    <button class="btn-danger" type="submit">Hapus</button>
                </form>
            </div>
        </div>
    </article>
<?php endforeach; ?>
</div>
<?php else: ?>
<p class="empty">Belum ada kategori.</p>
<?php endif; ?>
</section>

<?php footerHalaman(); ?>
