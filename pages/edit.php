<?php
require_once __DIR__ . '/../includes/auth_guard.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM items WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: dashboard.php');
    exit;
}

$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori ASC')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode_barang'] ?? '');
    $nama = trim($_POST['nama_barang'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $stok = max(0, (int)($_POST['stok'] ?? 0));
    $stokMin = max(0, (int)($_POST['stok_minimum'] ?? 5));
    $satuan = trim($_POST['satuan'] ?? 'pcs');
    $fotoBaru = $item['foto'];

    if (!empty($_FILES['foto']['name'])) {
        $file = $_FILES['foto'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        if ($file['size'] > 2 * 1024 * 1024 || !in_array($ext, $allowedExt, true)) {
            $error = 'Foto baru harus JPG/PNG/WEBP dan maksimal 2MB.';
        } else {
            $namaFile = 'item_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $dir = __DIR__ . '/../assets/uploads/';
            if (move_uploaded_file($file['tmp_name'], $dir . $namaFile)) {
                if ($item['foto'] && file_exists($dir . $item['foto'])) {
                    unlink($dir . $item['foto']);
                }
                $fotoBaru = $namaFile;
            }
        }
    }

    if ($error === '') {
        $status = hitungStatusKetersediaan($stok, $stokMin);
        $upd = $pdo->prepare(
            'UPDATE items
             SET category_id = :category_id, kode_barang = :kode, nama_barang = :nama,
                 stok = :stok, stok_minimum = :stok_min, satuan = :satuan,
                 status_ketersediaan = :status, foto = :foto
             WHERE id = :id'
        );
        $upd->execute([
            'category_id' => $categoryId,
            'kode' => $kode,
            'nama' => $nama,
            'stok' => $stok,
            'stok_min' => $stokMin,
            'satuan' => $satuan ?: 'pcs',
            'status' => $status,
            'foto' => $fotoBaru,
            'id' => $id,
        ]);
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang</title>
    <link rel="stylesheet" href="/project-web/assets/css/style.css">
</head>
<body>
    <main class="container">
        <form method="POST" enctype="multipart/form-data" class="form-card">
            <h1>Edit Barang</h1>
            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <label>Kode Barang <input type="text" name="kode_barang" value="<?= htmlspecialchars($item['kode_barang']) ?>" required></label>
            <label>Nama Barang <input type="text" name="nama_barang" value="<?= htmlspecialchars($item['nama_barang']) ?>" required></label>
            <label>Kategori
                <select name="category_id" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= (int)$item['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Stok <input type="number" name="stok" min="0" value="<?= (int)$item['stok'] ?>" required></label>
            <label>Batas Stok Minimum <input type="number" name="stok_minimum" min="0" value="<?= (int)$item['stok_minimum'] ?>" required></label>
            <label>Satuan <input type="text" name="satuan" value="<?= htmlspecialchars($item['satuan']) ?>" required></label>
            <label>Ganti Foto <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"></label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Update</button>
                <a href="dashboard.php" class="btn">Batal</a>
            </div>
        </form>
    </main>
</body>
</html>