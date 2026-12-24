<?php
require_once __DIR__ . '/../includes/auth_guard.php';

$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori ASC')->fetchAll();
$error = '';

function uploadFotoBarang(array $file, string &$error): ?string
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Gagal mengunggah file.';
        return null;
    }

    $maxBytes = 2 * 1024 * 1024; // 2MB
    if ($file['size'] > $maxBytes) {
        $error = 'Ukuran gambar maksimal 2MB.';
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
        $error = 'Format gambar harus JPG, JPEG, PNG, atau WEBP.';
        return null;
    }

    $namaFile = 'item_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $targetDir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $targetDir . $namaFile)) {
        $error = 'Gagal menyimpan file gambar.';
        return null;
    }
    return $namaFile;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kode = trim($_POST['kode_barang'] ?? '');
    $nama = trim($_POST['nama_barang'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $stok = max(0, (int)($_POST['stok'] ?? 0));
    $stokMin = max(0, (int)($_POST['stok_minimum'] ?? 5));
    $satuan = trim($_POST['satuan'] ?? 'pcs');

    $foto = uploadFotoBarang($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE], $error);

    if ($error === '') {
        if ($kode === '' || $nama === '' || $categoryId <= 0) {
            $error = 'Kode barang, nama barang, dan kategori wajib diisi.';
        } else {
            $status = hitungStatusKetersediaan($stok, $stokMin);
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO items (category_id, kode_barang, nama_barang, stok, stok_minimum, satuan, status_ketersediaan, foto)
                     VALUES (:category_id, :kode, :nama, :stok, :stok_min, :satuan, :status, :foto)'
                );
                $stmt->execute([
                    'category_id' => $categoryId,
                    'kode' => $kode,
                    'nama' => $nama,
                    'stok' => $stok,
                    'stok_min' => $stokMin,
                    'satuan' => $satuan ?: 'pcs',
                    'status' => $status,
                    'foto' => $foto,
                ]);
                header('Location: dashboard.php');
                exit;
            } catch (PDOException $e) {
                $error = 'Kode barang sudah digunakan atau data tidak valid.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang</title>
    <link rel="stylesheet" href="/project-web/assets/css/style.css">
</head>
<body>
    <main class="container">
        <form method="POST" enctype="multipart/form-data" class="form-card">
            <h1>Tambah Barang Baru</h1>
            <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <label>Kode Barang <input type="text" name="kode_barang" required></label>
            <label>Nama Barang <input type="text" name="nama_barang" required></label>
            <label>Kategori
                <select name="category_id" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Stok Awal <input type="number" name="stok" min="0" value="0" required></label>
            <label>Batas Stok Minimum <input type="number" name="stok_minimum" min="0" value="5" required></label>
            <label>Satuan <input type="text" name="satuan" value="pcs" required></label>
            <label>Foto Barang (JPG/PNG/WEBP, maks 2MB) <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"></label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="dashboard.php" class="btn">Kembali</a>
            </div>
        </form>
    </main>
</body>
</html>