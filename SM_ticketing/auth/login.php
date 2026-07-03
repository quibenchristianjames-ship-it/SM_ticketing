<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../controllers/LoginController.php';

$controller = new LoginController();
$controller->handleLogin();

include __DIR__ . '/login_view.php';
?>