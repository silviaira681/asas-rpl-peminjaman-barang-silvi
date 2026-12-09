<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

wajibRole(['admin']);

function executableMysql(string $nama): string
{
    if (PHP_OS_FAMILY === 'Windows') {
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        $xamppRoot = $documentRoot !== '' ? dirname($documentRoot) : '';
        $candidate = $xamppRoot . DIRECTORY_SEPARATOR . 'mysql'
            . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $nama . '.exe';

        if (is_file($candidate)) {
            return $candidate;
        }
    }

    return $nama;
}

function opsiKoneksiMysql(string $host, string $username, string $password): array
{
    if (strpos($host . $username . $password, "\n") !== false
        || strpos($host . $username . $password, "\r") !== false
    ) {
        throw new RuntimeException('Konfigurasi koneksi database tidak valid.');
    }

    $escape = static function (string $value): string {
        return str_replace(
            ["\\", '"'],
            ["\\\\", '\\"'],
            $value
        );
    };

    $optionFile = null;
    $arguments = [];

    if ($password !== '') {
        $optionFile = tempnam(sys_get_temp_dir(), 'peminjaman-mysql-');
        if ($optionFile === false) {
            throw new RuntimeException('File konfigurasi sementara tidak dapat dibuat.');
        }

        $contents = "[client]\n"
            . 'host="' . $escape($host) . '"' . "\n"
            . 'user="' . $escape($username) . '"' . "\n"
            . 'password="' . $escape($password) . '"' . "\n";

        if (file_put_contents($optionFile, $contents, LOCK_EX) === false) {
            @unlink($optionFile);
            throw new RuntimeException('File konfigurasi koneksi sementara gagal ditulis.');
        }

        $arguments[] = '--defaults-extra-file=' . $optionFile;
    } else {
        $arguments[] = '--host=' . $host;
        $arguments[] = '--user=' . $username;
    }

    return [$optionFile, $arguments];
}

function buatBackupDatabase(string $host, string $dbname, string $username, string $password): void
{
    $fileSementara = tempnam(sys_get_temp_dir(), 'backup-peminjaman-');
    if ($fileSementara === false) {
        throw new RuntimeException('File backup sementara tidak dapat dibuat.');
    }

    [$fileOpsi, $argumenKoneksi] = opsiKoneksiMysql($host, $username, $password);

    try {
        $perintah = array_merge(
            [executableMysql('mysqldump')],
            $argumenKoneksi,
            [
                '--single-transaction',
                '--routines',
                '--triggers',
                '--events',
                '--hex-blob',
                '--default-character-set=utf8mb4',
                $dbname
            ]
        );

        $proses = proc_open(
            $perintah,
            [
                1 => ['file', $fileSementara, 'w'],
                2 => ['pipe', 'w']
            ],
            $pipes,
            null,
            null,
            ['bypass_shell' => true]
        );

        if (!is_resource($proses)) {
            throw new RuntimeException('Program mysqldump tidak dapat dijalankan.');
        }

        $detailError = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $kodeKeluar = proc_close($proses);

        if ($kodeKeluar !== 0 || !is_file($fileSementara) || filesize($fileSementara) === 0) {
            throw new RuntimeException(
                'Backup gagal dijalankan. ' . trim((string) $detailError)
            );
        }

        $namaFile = 'backup_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $dbname)
            . '_' . date('Ymd_His') . '.sql';

        header('Content-Type: application/sql; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        header('Content-Length: ' . filesize($fileSementara));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        readfile($fileSementara);
    } finally {
        if ($fileOpsi !== null && is_file($fileOpsi)) {
            unlink($fileOpsi);
        }
        if (is_file($fileSementara)) {
            unlink($fileSementara);
        }
    }
}

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaCSRF();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'backup') {
        try {
            buatBackupDatabase($host, $dbname, $username, $password);
            exit;
        } catch (Throwable $e) {
            error_log('Backup database gagal: ' . $e->getMessage());
            $error = 'Backup gagal. Pastikan mysqldump tersedia dan konfigurasi database dapat diakses.';
        }
    } elseif ($aksi === 'restore') {
        try {
            if (($_POST['konfirmasi_restore'] ?? '') !== 'ya') {
                throw new RuntimeException('Konfirmasi restore wajib dicentang.');
            }

            if (!isset($_FILES['file_backup'])) {
                throw new RuntimeException('Pilih file backup SQL terlebih dahulu.');
            }

            $fileBackup = $_FILES['file_backup'];
            if ($fileBackup['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException(
                    'File backup gagal diunggah. Periksa ukuran file dan pengaturan upload PHP.'
                );
            }

            $namaAsli = (string) $fileBackup['name'];
            if (strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION)) !== 'sql') {
                throw new RuntimeException('Format file tidak didukung. Pilih file backup .sql.');
            }

            if (!is_uploaded_file($fileBackup['tmp_name']) || (int) $fileBackup['size'] <= 0) {
                throw new RuntimeException('File backup tidak valid atau kosong.');
            }

            $mysql = executableMysql('mysql');
            if (PHP_OS_FAMILY === 'Windows' && $mysql === 'mysql' && !is_file($mysql)) {
                throw new RuntimeException('Program mysql tidak ditemukan di folder XAMPP.');
            }

            [$fileOpsi, $argumenKoneksi] = opsiKoneksiMysql($host, $username, $password);

            try {
                $fileKeluaran = tempnam(sys_get_temp_dir(), 'restore-peminjaman-');
                if ($fileKeluaran === false) {
                    throw new RuntimeException('File proses restore sementara tidak dapat dibuat.');
                }

                $perintah = array_merge(
                    [$mysql],
                    $argumenKoneksi,
                    ['--default-character-set=utf8mb4', $dbname]
                );

                $proses = proc_open(
                    $perintah,
                    [
                        0 => ['file', $fileBackup['tmp_name'], 'r'],
                        1 => ['file', $fileKeluaran, 'w'],
                        2 => ['file', $fileKeluaran, 'a']
                    ],
                    $pipes,
                    null,
                    null,
                    ['bypass_shell' => true]
                );

                if (!is_resource($proses)) {
                    throw new RuntimeException('Program mysql tidak dapat dijalankan.');
                }

                $kodeKeluar = proc_close($proses);
                $detailError = trim((string) file_get_contents($fileKeluaran));

                if ($kodeKeluar !== 0) {
                    throw new RuntimeException(
                        'Restore gagal. ' . substr($detailError, 0, 1000)
                    );
                }

                $pesan = 'Database berhasil dipulihkan dari file backup.';
            } finally {
                if (isset($fileOpsi) && $fileOpsi !== null && is_file($fileOpsi)) {
                    unlink($fileOpsi);
                }
                if (isset($fileKeluaran) && is_file($fileKeluaran)) {
                    unlink($fileKeluaran);
                }
            }
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Restore database gagal: ' . $e->getMessage());
            $error = 'Restore gagal karena terjadi kesalahan. Data database mungkin telah berubah sebagian; periksa log server.';
        }
    }
}

headerHalaman('Backup dan Restore Database');
?>

<?php if ($pesan !== ''): ?>
    <div class="pesan"><?= e($pesan) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="error"><?= e($error) ?></div>
<?php endif; ?>

<section class="panel">
    <h3>Backup Database</h3>
    <p>Unduh salinan struktur dan data database aplikasi dalam format SQL.</p>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(tokenCSRF()) ?>">
        <input type="hidden" name="aksi" value="backup">
        <button type="submit">Unduh Backup SQL</button>
    </form>
</section>

<section class="panel">
    <h3>Restore Database</h3>
    <p class="error">
        Perhatian: restore mengganti data database aktif. Buat backup terbaru sebelum melanjutkan.
    </p>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(tokenCSRF()) ?>">
        <input type="hidden" name="aksi" value="restore">

        <label for="file_backup">File backup SQL</label>
        <input type="file" id="file_backup" name="file_backup" accept=".sql" required>

        <label>
            <input type="checkbox" name="konfirmasi_restore" value="ya" required>
            Saya memahami bahwa restore akan mengganti data database aktif.
        </label>

        <button type="submit" onclick="return confirm('Restore akan mengganti data database aktif. Lanjutkan?')">
            Pulihkan Database
        </button>
    </form>
</section>

<?php
footerHalaman();
?>
