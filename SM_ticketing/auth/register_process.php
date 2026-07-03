<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');

    if ($username === '' || $password === '' || $confirm_password === '' || $first_name === '' || $last_name === '') {
        $_SESSION['error'] = "All fields are required.";
        header("Location: register.php");
        exit();
    }

    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match.";
        header("Location: register.php");
        exit();
    }

    $database = new Database();
    $userModel = new User($database);
    $result = $userModel->register($username, $password, $first_name, $last_name);

    if ($result === true) {
        $user = $userModel->login($username, $password);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'] ?? 'user';
        }

        $_SESSION['registration_success'] = "Account successfully created! Welcome, " . htmlspecialchars($first_name) . ".";
        header("Location: ../index.php");
        exit();
    } else {
        $_SESSION['error'] = $result;
        header("Location: register.php");
        exit();
    }
}
?>