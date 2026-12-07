<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/app.php';

wajibRole(['admin', 'petugas']);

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
<div class="table-wrap">
<table>
<thead><tr><th>No.</th><th>Nama Kategori</th><th>Jumlah Barang</th><th>Aksi</th></tr></thead>
<tbody>
<?php if ($daftar): ?>
<?php foreach ($daftar as $i => $k): ?>
<tr>
    <td><?= $i + 1 ?></td>
    <td><?= e($k['nama_kategori']) ?></td>
    <td><?= e($k['jumlah_barang']) ?></td>
    <td>
        <div class="actions">
            <a class="btn" href="kategori.php?edit=<?= e($k['id_kategori']) ?>">Edit</a>
            <form method="post" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                <input type="hidden" name="csrf_token" value="<?= e(tokenCSRF()) ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id_kategori" value="<?= e($k['id_kategori']) ?>">
                <button class="btn-danger" type="submit">Hapus</button>
            </form>
        </div>
    </td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr><td colspan="4" class="empty">Belum ada kategori.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</section>

<?php footerHalaman(); ?>
