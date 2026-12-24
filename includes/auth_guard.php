<?php
require_once __DIR__ . '/../config/koneksi.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /project-web/auth/login.php');
    exit;
}