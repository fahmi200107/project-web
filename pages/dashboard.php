<?php
require_once __DIR__ . '/../includes/auth_guard.php';

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mutasi') {
    $itemId = (int)($_POST['item_id'] ?? 0);
    $tipe = $_POST['tipe'] ?? 'MASUK';
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if ($itemId <= 0 || $jumlah <= 0 || !in_array($tipe, ['MASUK', 'KELUAR'], true)) {
        $error = 'Input mutasi stok tidak valid.';
    } else {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT stok, stok_minimum FROM items WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $itemId]);
            $item = $stmt->fetch();

            if (!$item) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            $stokBaru = $tipe === 'MASUK'
                ? (int)$item['stok'] + $jumlah
                : (int)$item['stok'] - $jumlah;

            if ($stokBaru < 0) {
                throw new RuntimeException('Stok keluar melebihi stok tersedia.');
            }

            $statusBaru = hitungStatusKetersediaan($stokBaru, (int)$item['stok_minimum']);

            $upd = $pdo->prepare(
                'UPDATE items SET stok = :stok, status_ketersediaan = :status WHERE id = :id'
            );
            $upd->execute(['stok' => $stokBaru, 'status' => $statusBaru, 'id' => $itemId]);

            $log = $pdo->prepare(
                'INSERT INTO stock_logs (item_id, user_id, tipe, jumlah, keterangan)
                 VALUES (:item_id, :user_id, :tipe, :jumlah, :keterangan)'
            );
            $log->execute([
                'item_id' => $itemId,
                'user_id' => $_SESSION['user_id'],
                'tipe' => $tipe,
                'jumlah' => $jumlah,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
            ]);

            $pdo->commit();
            $pesan = 'Mutasi stok berhasil dicatat.';
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

$q = trim($_GET['q'] ?? '');
$categoryId = (int)($_GET['category_id'] ?? 0);

$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori ASC')->fetchAll();

$totalItems = (int)$pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$lowStock = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status_ketersediaan IN ('Stok Menipis', 'Habis')")->fetchColumn();
$totalCategories = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();

$sql = 'SELECT i.*, c.nama_kategori FROM items i JOIN categories c ON i.category_id = c.id WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (i.nama_barang LIKE :q1 OR i.kode_barang LIKE :q2)';
    $params['q1'] = $params['q2'] = '%' . $q . '%';
}
if ($categoryId > 0) {
    $sql .= ' AND i.category_id = :category_id';
    $params['category_id'] = $categoryId;
}
$sql .= ' ORDER BY i.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Inventaris</title>
    <link rel="stylesheet" href="/project-web/assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-flex">
            <div class="brand">Dashboard Admin</div>
            <nav class="nav-links">
                <a href="/project-web/index.php">Katalog</a>
                <a href="/project-web/pages/dashboard.php">Barang</a>
                <a href="/project-web/pages/kategori.php">Kategori</a>
                <a href="/project-web/pages/tambah.php" class="btn btn-sm btn-primary">+ Tambah Barang</a>
                <a href="/project-web/auth/logout.php">Logout (<?= htmlspecialchars($_SESSION['username']) ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="stats-grid">
            <div class="stat-card"><span>Total Barang</span><strong><?= $totalItems ?></strong></div>
            <div class="stat-card"><span>Kategori</span><strong><?= $totalCategories ?></strong></div>
            <div class="stat-card"><span>Menipis / Habis</span><strong><?= $lowStock ?></strong></div>
        </section>

        <?php if ($pesan): ?><div class="alert alert-success"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <section class="filter-bar">
            <form method="GET" class="filter-form">
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari kode/nama barang...">
                <select name="category_id">
                    <option value="0">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">Cari</button>
            </form>
        </section>

        <section class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Mutasi Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <?php if ($item['foto']): ?>
                                    <img src="/project-web/assets/uploads/<?= htmlspecialchars($item['foto']) ?>" class="thumb-sm" alt="">
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($item['kode_barang']) ?></td>
                            <td><?= htmlspecialchars($item['nama_barang']) ?></td>
                            <td><?= htmlspecialchars($item['nama_kategori']) ?></td>
                            <td><?= (int)$item['stok'] ?> <?= htmlspecialchars($item['satuan']) ?></td>
                            <td>
                                <span class="status status-<?= strtolower(str_replace(' ', '-', $item['status_ketersediaan'])) ?>">
                                    <?= htmlspecialchars($item['status_ketersediaan']) ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" class="inline-form">
                                    <input type="hidden" name="action" value="mutasi">
                                    <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                    <select name="tipe">
                                        <option value="MASUK">Masuk</option>
                                        <option value="KELUAR">Keluar</option>
                                    </select>
                                    <input type="number" name="jumlah" min="1" placeholder="Jml" required>
                                    <button type="submit" class="btn btn-sm">Catat</button>
                                </form>
                            </td>
                            <td class="actions">
                                <a href="edit.php?id=<?= (int)$item['id'] ?>" class="btn btn-sm">Edit</a>
                                <a href="hapus.php?id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus barang ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>