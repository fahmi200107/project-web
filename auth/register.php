<?php
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($nama === '' || $user === '' || strlen($pass) < 6) {
        $error = 'Lengkapi semua field dan gunakan password minimal 6 karakter.';
    } else {
        $cek = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $cek->execute(['username' => $user]);

        if ($cek->fetch()) {
            $error = 'Username sudah terdaftar.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (nama, username, password, role) VALUES (:nama, :username, :password, :role)'
            );
            $stmt->execute([
                'nama' => $nama,
                'username' => $user,
                'password' => $hash,
                'role' => 'admin',
            ]);
            $success = 'Registrasi berhasil. Silakan login.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Inventaris</title>
    <link rel="stylesheet" href="/project-web/assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1>Daftar Akun</h1>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <form method="POST">
            <label>Nama Lengkap
                <input type="text" name="nama" required>
            </label>
            <label>Username
                <input type="text" name="username" required>
            </label>
            <label>Password
                <input type="password" name="password" minlength="6" required>
            </label>
            <button type="submit" class="btn btn-primary">Register</button>
        </form>
        <p class="auth-link">Sudah punya akun? <a href="login.php">Login</a></p>
    </main>
</body>
</html>