<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/app.php';

wajibRole(['admin']);

$cari = trim($_GET['cari'] ?? '');

$stmt = $pdo->prepare("
    SELECT
        l.id_log,
        l.id_user,
        l.aktivitas,
        l.waktu,
        u.nama,
        u.username
    FROM log_aktivitas l
    LEFT JOIN users u ON u.id_user = l.id_user
    WHERE l.aktivitas LIKE ?
       OR u.nama LIKE ?
       OR u.username LIKE ?
    ORDER BY l.waktu DESC, l.id_log DESC
    LIMIT 300
");

$stmt->execute([
    "%$cari%",
    "%$cari%",
    "%$cari%"
]);

$daftar = $stmt->fetchAll();

headerHalaman('Log Aktivitas');
?>

<section class="panel">
    <h3>Riwayat Aktivitas Pengguna</h3>

    <p>
        Halaman ini menampilkan maksimal 300 aktivitas terbaru.
    </p>

    <form method="get">
        <label>Cari Aktivitas atau Nama Pengguna</label>
        <input type="text" name="cari"
               placeholder="Contoh: tambah barang atau admin"
               value="<?= e($cari) ?>">

        <button type="submit">Cari</button>
        <a class="btn btn-secondary" href="log_aktivitas.php">Reset</a>
    </form>
</section>

<section class="panel">
    <h3>Daftar Log Aktivitas</h3>

    <div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>No.</th>
            <th>Nama Pengguna</th>
            <th>Username</th>
            <th>Aktivitas</th>
            <th>Waktu</th>
        </tr>
        </thead>

        <tbody>
        <?php if ($daftar): ?>
            <?php foreach ($daftar as $i => $log): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($log['nama'] ?? 'Pengguna dihapus') ?></td>
                <td><?= e($log['username'] ?? '-') ?></td>
                <td><?= e($log['aktivitas']) ?></td>
                <td><?= e($log['waktu']) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" class="empty">
                    Belum ada aktivitas yang tercatat.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</section>

<?php footerHalaman(); ?>
