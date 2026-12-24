<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: /project-web/pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, nama, username, password, role FROM users WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $user]);
    $row = $stmt->fetch();

    if ($row && password_verify($pass, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['nama'] = $row['nama'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['role'] = $row['role'];

        header('Location: /project-web/pages/dashboard.php');
        exit;
    }
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventaris</title>
    <link rel="stylesheet" href="/project-web/assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1>Login Inventaris</h1>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <label>Username
                <input type="text" name="username" required>
            </label>
            <label>Password
                <input type="password" name="password" required>
            </label>
            <button type="submit" class="btn btn-primary">Masuk</button>
        </form>
        <p class="auth-link">Belum punya akun? <a href="register.php">Daftar</a></p>
    </main>
</body>
</html>