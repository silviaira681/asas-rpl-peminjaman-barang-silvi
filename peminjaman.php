<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

$role = $_SESSION['role'] ?? '';
$idUser = (int) $_SESSION['user_id'];

$pesan = '';
$error = '';

$isAdmin = ($role === 'admin');
$isPetugas = ($role === 'petugas');
$isSiswa = ($role === 'siswa');
$isPengelola = ($isAdmin || $isPetugas);

// =====================================
// PROSES FORM
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        periksaCSRF();

        $aksi = $_POST['aksi'] ?? '';

        // =====================================
        // PENGAJUAN PEMINJAMAN
        // =====================================
        if ($aksi === 'ajukan') {
            $idBarang = (int) ($_POST['id_barang'] ?? 0);
            $jumlahInput = trim((string) ($_POST['jumlah'] ?? ''));
            $tglPinjam = trim((string) ($_POST['tgl_pinjam'] ?? ''));
            $tglKembali = trim((string) ($_POST['tgl_kembali'] ?? ''));

            if ($idBarang <= 0) {
                throw new RuntimeException('Silakan scan atau pilih barang terlebih dahulu.');
            }

            if (!preg_match('/^[1-9][0-9]*$/', $jumlahInput)) {
                throw new RuntimeException('Jumlah peminjaman harus berupa angka bulat lebih dari 0.');
            }

            $jumlah = filter_var(
                $jumlahInput,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($jumlah === false) {
                throw new RuntimeException('Jumlah peminjaman tidak valid.');
            }

            $tanggalAwal = DateTime::createFromFormat('!Y-m-d', $tglPinjam);
            $tanggalAkhir = DateTime::createFromFormat('!Y-m-d', $tglKembali);

            if (
                !$tanggalAwal ||
                !$tanggalAkhir ||
                $tanggalAwal->format('Y-m-d') !== $tglPinjam ||
                $tanggalAkhir->format('Y-m-d') !== $tglKembali
            ) {
                throw new RuntimeException('Tanggal peminjaman tidak valid.');
            }

            if ($tglKembali < $tglPinjam) {
                throw new RuntimeException('Tanggal kembali tidak boleh sebelum tanggal pinjam.');
            }

            $cek = $pdo->prepare("
                SELECT id_barang, kode_barang, nama_barang, stok, kondisi
                FROM barang
                WHERE id_barang = ?
            ");

            $cek->execute([$idBarang]);
            $barangDipilih = $cek->fetch(PDO::FETCH_ASSOC);

            if (!$barangDipilih) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            if ($barangDipilih['kondisi'] !== 'Baik') {
                throw new RuntimeException('Barang tidak dalam kondisi baik.');
            }

            if ((int) $barangDipilih['stok'] < $jumlah) {
                throw new RuntimeException('Stok barang tidak mencukupi.');
            }

            $pdo->beginTransaction();

            $kunciPengguna = $pdo->prepare("
                SELECT id_user
                FROM users
                WHERE id_user = ?
                FOR UPDATE
            ");
            $kunciPengguna->execute([$idUser]);

            if (!$kunciPengguna->fetchColumn()) {
                throw new RuntimeException('Akun pengguna tidak ditemukan.');
            }

            $hitungPeminjamanAktif = $pdo->prepare("
                SELECT COUNT(*)
                FROM peminjaman
                WHERE id_user = ?
                  AND status IN ('menunggu', 'disetujui')
            ");
            $hitungPeminjamanAktif->execute([$idUser]);

            if ((int) $hitungPeminjamanAktif->fetchColumn() >= 3) {
                throw new RuntimeException(
                    'Batasan akses ditolak. Maksimal 3 peminjaman aktif.'
                );
            }

            $stmt = $pdo->prepare("
                INSERT INTO peminjaman
                (
                    id_user,
                    id_barang,
                    jumlah,
                    tgl_pinjam,
                    tgl_kembali,
                    status
                )
                VALUES (?, ?, ?, ?, ?, 'menunggu')
            ");

            $stmt->execute([
                $idUser,
                $idBarang,
                $jumlah,
                $tglPinjam,
                $tglKembali
            ]);

            $pdo->commit();

            try {
                catatAktivitas(
                    'Mengajukan peminjaman barang: ' .
                    $barangDipilih['nama_barang']
                );
            } catch (Throwable $logError) {
                // Tidak membatalkan transaksi utama.
            }

            $pesan = 'Pengajuan peminjaman berhasil dikirim.';
        }

        // =====================================
        // SETUJUI / TOLAK PEMINJAMAN
        // =====================================
        elseif ($aksi === 'setujui' || $aksi === 'tolak') {
            wajibRole(['admin', 'petugas']);

            $id = (int) ($_POST['id_peminjaman'] ?? 0);

            if ($id <= 0) {
                throw new RuntimeException('ID peminjaman tidak valid.');
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT
                    p.*,
                    b.stok,
                    b.kondisi,
                    b.nama_barang
                FROM peminjaman p
                JOIN barang b ON b.id_barang = p.id_barang
                WHERE p.id_peminjaman = ?
                FOR UPDATE
            ");

            $stmt->execute([$id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$data || $data['status'] !== 'menunggu') {
                throw new RuntimeException(
                    'Pengajuan tidak ditemukan atau sudah diproses.'
                );
            }

            if ($aksi === 'setujui') {
                if ($data['kondisi'] !== 'Baik') {
                    throw new RuntimeException('Kondisi barang tidak baik.');
                }

                if ((int) $data['stok'] < (int) $data['jumlah']) {
                    throw new RuntimeException('Stok barang tidak mencukupi.');
                }

                // Mengurangi stok ketika peminjaman disetujui.
                // Pastikan tidak ada trigger database yang melakukan
                // pengurangan stok yang sama.

                $updateStok = $pdo->prepare("
                    UPDATE barang
                    SET stok = stok - ?
                    WHERE id_barang = ?
                ");

                $updateStok->execute([
                    $data['jumlah'],
                    $data['id_barang']
                ]);

                $update = $pdo->prepare("
                    UPDATE peminjaman
                    SET status = 'disetujui'
                    WHERE id_peminjaman = ?
                ");

                $update->execute([$id]);

                $pesan = 'Peminjaman berhasil disetujui.';

                try {
                    catatAktivitas(
                        'Menyetujui peminjaman barang: ' .
                        $data['nama_barang']
                    );
                } catch (Throwable $logError) {
                    // Tidak membatalkan transaksi utama.
                }
            } else {
                $update = $pdo->prepare("
                    UPDATE peminjaman
                    SET status = 'ditolak'
                    WHERE id_peminjaman = ?
                ");

                $update->execute([$id]);

                $pesan = 'Pengajuan peminjaman berhasil ditolak.';

                try {
                    catatAktivitas(
                        'Menolak peminjaman barang: ' .
                        $data['nama_barang']
                    );
                } catch (Throwable $logError) {
                    // Tidak membatalkan transaksi utama.
                }
            }

            $pdo->commit();

            if ($aksi === 'setujui' && $isPetugas) {
                header('Location: cetak_peminjaman.php?id=' . $id);
                exit;
            }
        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($ex instanceof RuntimeException) {
            $error = $ex->getMessage();
        } else {
            $error = 'Terjadi kesalahan database saat memproses peminjaman.';
        }
    }
}

// =====================================
// BARANG TERSEDIA
// =====================================
$barangTersedia = $pdo->query("
    SELECT
        id_barang,
        kode_barang,
        nama_barang,
        stok,
        kondisi
    FROM barang
    WHERE kondisi = 'Baik'
      AND stok > 0
    ORDER BY nama_barang ASC
")->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// DAFTAR PEMINJAMAN
// =====================================
if ($isPengelola) {
    $stmt = $pdo->query("
        SELECT
            p.*,
            u.nama,
            b.kode_barang,
            b.nama_barang
        FROM peminjaman p
        JOIN users u ON u.id_user = p.id_user
        JOIN barang b ON b.id_barang = p.id_barang
        ORDER BY p.id_peminjaman DESC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT
            p.*,
            u.nama,
            b.kode_barang,
            b.nama_barang
        FROM peminjaman p
        JOIN users u ON u.id_user = p.id_user
        JOIN barang b ON b.id_barang = p.id_barang
        WHERE p.id_user = ?
        ORDER BY p.id_peminjaman DESC
    ");

    $stmt->execute([$idUser]);
}

$daftar = $stmt->fetchAll(PDO::FETCH_ASSOC);

headerHalaman(
    $isPetugas || $role === 'siswa'
        ? 'Data Pengajuan'
        : 'Data Peminjaman'
);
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

    .scanner-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        padding: 18px;
        margin-bottom: 20px;
    }

    .scanner-box h4 {
        margin: 0 0 8px;
        color: #1d4ed8;
    }

    .scanner-box p {
        font-size: 13px;
        color: #475569;
        margin-bottom: 12px;
    }

    .scanner-input {
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .scanner-input input {
        flex: 1;
        min-width: 0;
        padding: 12px;
        border: 1px solid #93c5fd;
        border-radius: 7px;
        font-size: 15px;
    }

    .scanner-status {
        margin-top: 12px;
        font-size: 13px;
        font-weight: 600;
    }

    .scanner-status.success {
        color: #15803d;
    }

    .scanner-status.error {
        color: #dc2626;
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

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 7px;
        font-weight: 600;
        color: #334155;
    }

    .form-group input,
    .form-group select {
        width: 100%;
        box-sizing: border-box;
        padding: 11px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
    }

    .table-wrap {
        width: 100%;
        overflow-x: auto;
    }

    .actions {
        display: flex;
        gap: 7px;
        flex-wrap: wrap;
    }

    .actions form {
        margin: 0;
    }

    .btn-success {
        background: #16a34a;
        color: white;
        border: none;
        border-radius: 6px;
        padding: 9px 12px;
        cursor: pointer;
    }

    .btn-danger {
        background: #dc2626;
        color: white;
        border: none;
        border-radius: 6px;
        padding: 9px 12px;
        cursor: pointer;
    }

    .status {
        display: inline-block;
        background: #e0e7ff;
        color: #3730a3;
        padding: 5px 9px;
        border-radius: 20px;
        font-size: 12px;
    }

    .empty {
        text-align: center;
        padding: 20px;
        color: #64748b;
    }

    @media(max-width: 600px) {
        .scanner-input {
            flex-direction: column;
            align-items: stretch;
        }
    }
</style>

<?php if ($pesan !== ''): ?>
    <div class="alert">
        <?= e($pesan) ?>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert error">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<section class="panel" id="form-pengajuan">

    <h3>Form Pengajuan Peminjaman</h3>

    <?php if (!$barangTersedia): ?>

        <div class="alert error">
            Belum ada barang dengan stok tersedia dan kondisi baik.
        </div>

    <?php else: ?>

        <?php if ($isAdmin): ?>
            <div class="scanner-box">
                <h4>Scan Barcode 2D Barang</h4>

                <p>
                    Hubungkan scanner barcode 2D melalui USB atau Bluetooth.
                    Arahkan scanner ke QR Code atau barcode barang.
                    Pastikan isi barcode sama dengan Kode Barang di database.
                </p>

                <div class="scanner-input">
                    <input
                        type="text"
                        id="scannerBarang"
                        placeholder="Scan barcode barang di sini..."
                        autocomplete="off"
                    >

                    <button type="button" id="btnFokusScanner">
                        Aktifkan Scanner
                    </button>
                </div>

                <div id="scannerStatus" class="scanner-status">
                    Scanner siap digunakan.
                </div>
            </div>
        <?php endif; ?>

        <form method="post" id="formPeminjaman">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(tokenCSRF()) ?>"
            >

            <input type="hidden" name="aksi" value="ajukan">

            <div class="form-group">
                <label>Pilih Barang</label>

                <select name="id_barang" id="pilihBarang" required>
                    <option value="">-- Pilih Barang --</option>

                    <?php foreach ($barangTersedia as $b): ?>
                        <option
                            value="<?= (int) $b['id_barang'] ?>"
                            data-kode="<?= e($b['kode_barang']) ?>"
                            data-nama="<?= e($b['nama_barang']) ?>"
                        >
                            <?= e(
                                $b['kode_barang'] .
                                ' - ' .
                                $b['nama_barang'] .
                                ' (Stok: ' .
                                $b['stok'] .
                                ')'
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Jumlah Peminjaman</label>

                <input
                    type="number"
                    name="jumlah"
                    min="1"
                    step="1"
                    placeholder="Masukkan jumlah"
                    required
                >
            </div>

            <div class="form-group">
                <label>Tanggal Pinjam</label>

                <input
                    type="date"
                    name="tgl_pinjam"
                    value="<?= date('Y-m-d') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Rencana Tanggal Kembali</label>

                <input
                    type="date"
                    name="tgl_kembali"
                    min="<?= date('Y-m-d') ?>"
                    required
                >
            </div>

            <button type="submit">
                Ajukan Peminjaman
            </button>

        </form>

    <?php endif; ?>

</section>

<section class="panel" id="riwayat-peminjaman">

    <h3>Daftar Peminjaman</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Peminjam</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Tanggal Pinjam</th>
                    <th>Tanggal Kembali</th>
                    <th>Status</th>

                    <?php if ($isPengelola || $isSiswa): ?>
                        <th>Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>

            <tbody>

                <?php if ($daftar): ?>

                    <?php foreach ($daftar as $i => $p): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($p['nama']) ?></td>
                            <td><?= e($p['kode_barang']) ?></td>
                            <td><?= e($p['nama_barang']) ?></td>
                            <td><?= e($p['jumlah']) ?></td>
                            <td><?= e($p['tgl_pinjam']) ?></td>
                            <td><?= e($p['tgl_kembali']) ?></td>

                            <td>
                                <span class="status">
                                    <?= e(ucfirst($p['status'])) ?>
                                </span>
                            </td>

                            <?php if ($isPengelola): ?>
                                <td>
                                    <?php if ($p['status'] === 'menunggu'): ?>

                                        <div class="actions">

                                            <form method="post">
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e(tokenCSRF()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="aksi"
                                                    value="setujui"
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
                                                    Setujui
                                                </button>
                                            </form>

                                            <form
                                                method="post"
                                                onsubmit="return confirm('Tolak pengajuan ini?')"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e(tokenCSRF()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="aksi"
                                                    value="tolak"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_peminjaman"
                                                    value="<?= (int) $p['id_peminjaman'] ?>"
                                                >

                                                <button
                                                    class="btn-danger"
                                                    type="submit"
                                                >
                                                    Tolak
                                                </button>
                                            </form>

                                        </div>

                                    <?php elseif ($isPetugas && $p['status'] === 'disetujui'): ?>
                                        <a
                                            class="btn"
                                            href="cetak_peminjaman.php?id=<?= (int) $p['id_peminjaman'] ?>"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            Lihat Struk
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            <?php elseif ($isSiswa): ?>
                                <td>
                                    <?php if (in_array($p['status'], ['menunggu', 'dikembalikan'], true)): ?>
                                        <a
                                            class="btn"
                                            href="cetak_peminjaman.php?id=<?= (int) $p['id_peminjaman'] ?>"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            Cetak Struk
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td
                            colspan="<?= $isPengelola || $isSiswa ? 9 : 8 ?>"
                            class="empty"
                        >
                            Belum ada data peminjaman.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</section>

<?php if ($isAdmin): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const scanner = document.getElementById('scannerBarang');
    const pilihan = document.getElementById('pilihBarang');
    const status = document.getElementById('scannerStatus');
    const tombolFokus = document.getElementById('btnFokusScanner');

    if (!scanner || !pilihan || !status) {
        return;
    }

    function tampilkanStatus(pesan, jenis) {
        status.textContent = pesan;
        status.className = 'scanner-status ' + jenis;
    }

    function prosesBarcode() {
        const kode = scanner.value.trim();

        if (kode === '') {
            return;
        }

        let ditemukan = false;

        for (const option of pilihan.options) {
            if (
                option.dataset.kode &&
                option.dataset.kode.toLowerCase() === kode.toLowerCase()
            ) {
                pilihan.value = option.value;
                ditemukan = true;

                tampilkanStatus(
                    'Barang ditemukan: ' +
                    option.dataset.nama +
                    ' (' + option.dataset.kode + ')',
                    'success'
                );

                break;
            }
        }

        if (!ditemukan) {
            tampilkanStatus(
                'Kode barang "' + kode + '" tidak ditemukan atau stok tidak tersedia.',
                'error'
            );

            pilihan.value = '';
        }

        scanner.value = '';
        scanner.focus();
    }

    // Scanner USB/Bluetooth biasanya mengirim tombol Enter
    // setelah membaca barcode.
    scanner.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            prosesBarcode();
        }
    });

    tombolFokus.addEventListener('click', function () {
        scanner.focus();
        tampilkanStatus('Scanner siap digunakan.', '');
    });

    scanner.addEventListener('input', function () {
        // Tidak memproses setiap karakter agar scanner
        // dapat mengirim seluruh kode terlebih dahulu.
    });
});
</script>
<?php endif; ?>

<?php footerHalaman(); ?>
