<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

wajibRole(['admin']);

$pesan = '';
$jenisPesan = 'success';

function catatLogPengguna(string $aktivitas): void
{
    try {
        catatAktivitas($aktivitas);
    } catch (Throwable $e) {
        // Aktivitas gagal dicatat tidak membatalkan proses utama.
    }
}

// Proses tambah, edit, dan hapus pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        periksaCSRF();

        $aksi = $_POST['aksi'] ?? '';

        // =========================
        // TAMBAH / EDIT PENGGUNA
        // =========================
        if ($aksi === 'simpan') {
            $id = (int) ($_POST['id_user'] ?? 0);
            $nama = trim((string) ($_POST['nama'] ?? ''));
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $role = trim((string) ($_POST['role'] ?? ''));

            if ($nama === '') {
                throw new RuntimeException('Nama lengkap wajib diisi.');
            }

            if (mb_strlen($nama) > 100) {
                throw new RuntimeException('Nama lengkap maksimal 100 karakter.');
            }

            if ($username === '') {
                throw new RuntimeException('Username wajib diisi.');
            }

            if (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
                throw new RuntimeException(
                    'Username harus 3-30 karakter dan hanya boleh menggunakan huruf, angka, titik, garis bawah, atau tanda hubung.'
                );
            }

            if (!in_array($role, ['admin', 'petugas', 'siswa'], true)) {
                throw new RuntimeException('Silakan pilih role yang tersedia.');
            }

            // Periksa username yang sudah digunakan.
            $sqlCek = "SELECT id_user FROM users WHERE username = ?";
            $parameterCek = [$username];

            if ($id > 0) {
                $sqlCek .= " AND id_user != ?";
                $parameterCek[] = $id;
            }

            $cek = $pdo->prepare($sqlCek);
            $cek->execute($parameterCek);

            if ($cek->fetch()) {
                throw new RuntimeException(
                    'Username "' . $username . '" sudah digunakan. Silakan gunakan username lain.'
                );
            }

            if ($id > 0) {
                // Pastikan akun yang diedit memang ada.
                $cekUser = $pdo->prepare(
                    "SELECT id_user FROM users WHERE id_user = ?"
                );
                $cekUser->execute([$id]);

                if (!$cekUser->fetch()) {
                    throw new RuntimeException('Data pengguna tidak ditemukan.');
                }

                if ($password !== '') {
                    if (strlen($password) < 6) {
                        throw new RuntimeException('Password minimal 6 karakter.');
                    }

                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare(
                        "UPDATE users
                         SET nama = ?, username = ?, password = ?, role = ?
                         WHERE id_user = ?"
                    );

                    $stmt->execute([
                        $nama,
                        $username,
                        $hash,
                        $role,
                        $id
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE users
                         SET nama = ?, username = ?, role = ?
                         WHERE id_user = ?"
                    );

                    $stmt->execute([
                        $nama,
                        $username,
                        $role,
                        $id
                    ]);
                }

                catatLogPengguna("Mengubah data pengguna: {$username}");
                $pesan = 'Data pengguna berhasil diperbarui.';
            } else {
                if ($password === '') {
                    throw new RuntimeException('Password wajib diisi.');
                }

                if (strlen($password) < 6) {
                    throw new RuntimeException('Password minimal 6 karakter.');
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "INSERT INTO users (nama, username, password, role)
                     VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([
                    $nama,
                    $username,
                    $hash,
                    $role
                ]);

                catatLogPengguna("Menambahkan pengguna baru: {$username}");
                $pesan = 'Pengguna baru berhasil ditambahkan.';
            }
        }

        // =========================
        // HAPUS PENGGUNA
        // =========================
        elseif ($aksi === 'hapus') {
            $id = (int) ($_POST['id_user'] ?? 0);

            if ($id <= 0) {
                throw new RuntimeException('ID pengguna tidak valid.');
            }

            if ($id === (int) $_SESSION['user_id']) {
                throw new RuntimeException('Akun yang sedang digunakan tidak dapat dihapus.');
            }

            $cek = $pdo->prepare(
                "SELECT username FROM users WHERE id_user = ?"
            );
            $cek->execute([$id]);
            $user = $cek->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                throw new RuntimeException('Pengguna tidak ditemukan.');
            }

            $stmt = $pdo->prepare(
                "DELETE FROM users WHERE id_user = ?"
            );
            $stmt->execute([$id]);

            catatLogPengguna("Menghapus pengguna: {$user['username']}");
            $pesan = 'Pengguna berhasil dihapus.';
        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }
    } catch (RuntimeException $e) {
        $pesan = $e->getMessage();
        $jenisPesan = 'error';
    } catch (PDOException $e) {
        $pesan = 'Terjadi kesalahan database. ';

        if ($e->getCode() === '23000') {
            $pesan .= 'Username mungkin sudah digunakan atau pengguna masih memiliki riwayat transaksi.';
        } else {
            $pesan .= 'Periksa kembali struktur tabel users dan hubungan databasenya.';
        }

        $jenisPesan = 'error';
    } catch (Throwable $e) {
        $pesan = 'Terjadi kesalahan: ' . $e->getMessage();
        $jenisPesan = 'error';
    }
}

// Ambil data pengguna
$stmt = $pdo->query(
    "SELECT id_user, nama, username, role
     FROM users
     ORDER BY id_user DESC"
);

$daftarPengguna = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Data untuk form edit
$dataEdit = null;

if (isset($_GET['edit'])) {
    $idEdit = (int) $_GET['edit'];

    $stmtEdit = $pdo->prepare(
        "SELECT id_user, nama, username, role
         FROM users
         WHERE id_user = ?"
    );

    $stmtEdit->execute([$idEdit]);
    $dataEdit = $stmtEdit->fetch(PDO::FETCH_ASSOC) ?: null;
}

headerHalaman('Data Pengguna');
?>

<style>
    .user-container {
        display: grid;
        grid-template-columns: 350px minmax(0, 1fr);
        gap: 20px;
        align-items: start;
    }

    .user-card {
        background: #fff;
        border-radius: 12px;
        padding: 22px;
        box-shadow: 0 2px 12px rgba(0,0,0,.06);
        margin-bottom: 20px;
    }

    .user-card h3 {
        margin: 0 0 18px;
        color: #1e293b;
    }

    .user-form label {
        display: block;
        font-weight: 600;
        margin-bottom: 7px;
        color: #334155;
    }

    .user-form input,
    .user-form select {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        margin-bottom: 15px;
        box-sizing: border-box;
        font-size: 14px;
    }

    .user-form input:focus,
    .user-form select:focus {
        outline: none;
        border-color: #2563eb;
    }

    .btn-user {
        display: inline-block;
        border: none;
        border-radius: 7px;
        padding: 10px 15px;
        cursor: pointer;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
    }

    .btn-primary {
        background: #2563eb;
        color: white;
    }

    .btn-edit {
        background: #f59e0b;
        color: white;
    }

    .btn-delete {
        background: #dc2626;
        color: white;
    }

    .btn-cancel {
        background: #64748b;
        color: white;
        margin-left: 5px;
    }

    .table-user {
        width: 100%;
        border-collapse: collapse;
        min-width: 600px;
    }

    .table-user th,
    .table-user td {
        padding: 12px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
        font-size: 14px;
    }

    .table-user th {
        background: #f8fafc;
        color: #334155;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .alert-user {
        padding: 13px 16px;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 14px;
    }

    .alert-success {
        background: #dcfce7;
        color: #166534;
    }

    .alert-error {
        background: #fee2e2;
        color: #991b1b;
    }

    .role-label {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        background: #e0e7ff;
        color: #3730a3;
        font-size: 12px;
        font-weight: 600;
    }

    @media (max-width: 900px) {
        .user-container {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php if ($pesan !== ''): ?>
    <div class="alert-user <?= $jenisPesan === 'success' ? 'alert-success' : 'alert-error' ?>">
        <?= e($pesan) ?>
    </div>
<?php endif; ?>

<div class="user-container">

    <div class="user-card">
        <h3><?= $dataEdit ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h3>

        <form method="POST" class="user-form">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="csrf_token" value="<?= e(tokenCSRF()) ?>">
            <input type="hidden" name="id_user"
                   value="<?= e((string) ($dataEdit['id_user'] ?? 0)) ?>">

            <label>Nama Lengkap</label>
            <input
                type="text"
                name="nama"
                maxlength="100"
                placeholder="Masukkan nama lengkap"
                value="<?= e($dataEdit['nama'] ?? '') ?>"
                required
            >

            <label>Username</label>
            <input
                type="text"
                name="username"
                minlength="3"
                maxlength="30"
                placeholder="Masukkan username"
                value="<?= e($dataEdit['username'] ?? '') ?>"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="<?= $dataEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 6 karakter' ?>"
                <?= $dataEdit ? '' : 'required' ?>
            >

            <label>Role / Hak Akses</label>
            <select name="role" required>
                <option value="">-- Pilih Role --</option>

                <option value="admin"
                    <?= ($dataEdit['role'] ?? '') === 'admin' ? 'selected' : '' ?>>
                    Admin
                </option>

                <option value="petugas"
                    <?= ($dataEdit['role'] ?? '') === 'petugas' ? 'selected' : '' ?>>
                    Petugas
                </option>

                <option value="siswa"
                    <?= ($dataEdit['role'] ?? '') === 'siswa' ? 'selected' : '' ?>>
                    Siswa
                </option>
            </select>

            <button type="submit" class="btn-user btn-primary">
                <?= $dataEdit ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
            </button>

            <?php if ($dataEdit): ?>
                <a href="pengguna.php" class="btn-user btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="user-card">
        <h3>Daftar Pengguna</h3>

        <div class="table-wrapper">
            <table class="table-user">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (count($daftarPengguna) > 0): ?>
                    <?php foreach ($daftarPengguna as $index => $user): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($user['nama']) ?></td>
                            <td><?= e($user['username']) ?></td>
                            <td>
                                <span class="role-label">
                                    <?= e(ucfirst($user['role'])) ?>
                                </span>
                            </td>
                            <td>
                                <a
                                    href="pengguna.php?edit=<?= (int) $user['id_user'] ?>"
                                    class="btn-user btn-edit"
                                >Edit</a>

                                <?php if ((int) $user['id_user'] !== (int) $_SESSION['user_id']): ?>
                                    <form method="POST" style="display:inline"
                                          onsubmit="return confirm('Yakin ingin menghapus pengguna ini?')">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= e(tokenCSRF()) ?>">
                                        <input type="hidden" name="id_user"
                                               value="<?= (int) $user['id_user'] ?>">

                                        <button type="submit" class="btn-user btn-delete">
                                            Hapus
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size:12px;color:#64748b;">
                                        Akun Anda
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align:center;">
                            Belum ada data pengguna.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php
footerHalaman();
?>
