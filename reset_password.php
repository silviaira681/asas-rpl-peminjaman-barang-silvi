<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$username = 'admin';
$passwordBaru = 'admin123';

$hashPassword = password_hash($passwordBaru, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("
        UPDATE users
        SET password = ?
        WHERE username = ?
    ");

    $stmt->execute([$hashPassword, $username]);

    $cek = $pdo->prepare("
        SELECT id_user FROM users WHERE username = ?
    ");
    $cek->execute([$username]);

    if ($cek->fetch()) {
        echo "Password admin berhasil diperbarui!";
        echo "<br>Username: admin";
        echo "<br>Password: admin123";
    } else {
        echo "Akun admin tidak ditemukan!";
    }

} catch (PDOException $e) {
    echo "Kesalahan: " . htmlspecialchars($e->getMessage());
}
