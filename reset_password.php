<?php
require_once __DIR__ . '/config/database.php';

$username = 'admin';
$passwordBaru = 'admin123';

$hashPassword = password_hash($passwordBaru, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("
    UPDATE users
    SET password = ?
    WHERE username = ?
");

$stmt->execute([$hashPassword, $username]);

if ($stmt->rowCount() > 0) {
    echo "Password admin berhasil diubah!";
} else {
    $cek = $pdo->prepare("SELECT id_user FROM users WHERE username = ?");
    $cek->execute([$username]);

    if ($cek->fetch()) {
        echo "Akun admin ditemukan, tetapi password sudah sama.";
    } else {
        echo "Akun admin tidak ditemukan!";
    }
}