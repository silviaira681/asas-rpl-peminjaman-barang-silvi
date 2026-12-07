<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT id_user, nama, username, password, role
                 FROM users
                 WHERE username = :username
                 LIMIT 1"
            );

            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();

            $validPassword = false;

            if ($user) {
                $storedPassword = (string) $user['password'];

                if (password_verify($password, $storedPassword)) {
                    $validPassword = true;
                } elseif (hash_equals($storedPassword, $password)) {
                    // Mendukung password lama yang masih berupa teks biasa.
                    $validPassword = true;

                    $newHash = password_hash($password, PASSWORD_DEFAULT);

                    $update = $pdo->prepare(
                        "UPDATE users SET password = :password
                         WHERE id_user = :id"
                    );

                    $update->execute([
                        'password' => $newHash,
                        'id' => $user['id_user']
                    ]);
                }
            }

            if ($user && $validPassword) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                header('Location: dashboard.php');
                exit;
            }

            $error = 'Username atau password salah.';

        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat memproses login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Peminjaman Barang</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #eef2f8;
        }

        .login-box {
            width: 100%;
            max-width: 420px;
            padding: 35px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 12px 35px rgba(0,0,0,.08);
        }

        .logo {
            text-align: center;
            font-size: 48px;
        }

        h2 {
            margin: 12px 0 8px;
            text-align: center;
            color: #1e3a8a;
        }

        .subtitle {
            margin-bottom: 28px;
            text-align: center;
            color: #64748b;
            font-size: 14px;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
            color: #334155;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 15px;
        }

        input:focus {
            outline: 2px solid #bfdbfe;
            border-color: #2563eb;
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
            border: none;
            border-radius: 8px;
            background: #1d4ed8;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover { background: #1e40af; }

        .error {
            padding: 11px;
            margin-bottom: 15px;
            border-radius: 8px;
            background: #fee2e2;
            color: #991b1b;
            font-size: 14px;
        }

        .footer {
            margin-top: 22px;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
        }
    </style>
</head>
<body>

<div class="login-box">
    <div class="logo">📦</div>
    <h2>Login Aplikasi</h2>
    <p class="subtitle">Sistem Informasi Peminjaman Barang Sekolah</p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <label for="username">Username</label>
        <input
            type="text"
            id="username"
            name="username"
            placeholder="Masukkan username"
            required
            autocomplete="username"
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Masukkan password"
            required
            autocomplete="current-password"
        >

        <button type="submit">Masuk</button>
    </form>

    <div class="footer">
        Aplikasi Peminjaman Barang Sekolah
    </div>
</div>

</body>
</html>
