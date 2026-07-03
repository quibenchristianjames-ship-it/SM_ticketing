<?php
// Fix paths to look into the parent or root directory context correctly
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/User.php';

class LoginController {
    public function handleLogin() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            $database = new Database();
            $userModel = new User($database);

            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';

            $user = $userModel->login($email, $password);

            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                header("Location: ../index.php");
                exit();
            } else {
                $_SESSION['error'] = "Invalid credentials. Try: john@example.com / password123";
                header("Location: login.php");
                exit();
            }
        }
    }
}
?>