<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../controllers/RegisterController.php';

$controller = new RegisterController();
$controller->handleRegister();

include __DIR__ . '/register_view.php';
?>