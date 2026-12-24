<?php
require_once __DIR__ . '/../includes/auth_guard.php';

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT foto FROM items WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $item = $stmt->fetch();

    if ($item) {
        $del = $pdo->prepare('DELETE FROM items WHERE id = :id');
        $del->execute(['id' => $id]);

        if (!empty($item['foto'])) {
            $path = __DIR__ . '/../assets/uploads/' . basename($item['foto']);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}

header('Location: dashboard.php');
exit;