<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

class RegisterController {
    public function handleRegister() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            $database = new Database();
            $userModel = new User($database);

            $name = $_POST['name'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';

            if (empty($name) || empty($email) || empty($password)) {
                $_SESSION['error'] = "All fields are required.";
                header("Location: register.php");
                exit();
            }

            $result = $userModel->register($name, $email, $password);

            if ($result === true) {
                $_SESSION['registration_success'] = "Static registration successful! Log in now.";
                header("Location: ../index.php");
                exit();
            } else {
                $_SESSION['error'] = $result;
                header("Location: register.php");
                exit();
            }
        }
    }
}
?>