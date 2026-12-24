<?php
require_once __DIR__ . '/../includes/auth_guard.php';

$error = '';
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    if ($act === 'create') {
        $nama = trim($_POST['nama_kategori'] ?? '');
        $desc = trim($_POST['deskripsi'] ?? '');
        if ($nama !== '') {
            $stmt = $pdo->prepare('INSERT INTO categories (nama_kategori, deskripsi) VALUES (:nama, :desc)');
            $stmt->execute(['nama' => $nama, 'desc' => $desc ?: null]);
            $pesan = 'Kategori ditambahkan.';
        }
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $pesan = 'Kategori dihapus.';
        } catch (PDOException $e) {
            $error = 'Kategori tidak bisa dihapus karena masih dipakai barang.';
        }
    }
}

$categories = $pdo->query(
    'SELECT c.*, COUNT(i.id) AS jumlah_barang
     FROM categories c
     LEFT JOIN items i ON i.category_id = c.id
     GROUP BY c.id
     ORDER BY c.nama_kategori ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori</title>
    <link rel="stylesheet" href="/project-web/assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-flex">
            <div class="brand">Kelola Kategori</div>
            <nav class="nav-links">
                <a href="dashboard.php">Barang</a>
                <a href="kategori.php">Kategori</a>
                <a href="/project-web/auth/logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php if ($pesan): ?><div class="alert alert-success"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="POST" class="form-card">
            <h2>Tambah Kategori</h2>
            <input type="hidden" name="act" value="create">
            <label>Nama Kategori <input type="text" name="nama_kategori" required></label>
            <label>Deskripsi <input type="text" name="deskripsi"></label>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Nama Kategori</th><th>Deskripsi</th><th>Jumlah Barang</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?= htmlspecialchars($cat['nama_kategori']) ?></td>
                            <td><?= htmlspecialchars($cat['deskripsi'] ?? '-') ?></td>
                            <td><?= (int)$cat['jumlah_barang'] ?></td>
                            <td>
                                <form method="POST">
                                    <input type="hidden" name="act" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus kategori?')">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>