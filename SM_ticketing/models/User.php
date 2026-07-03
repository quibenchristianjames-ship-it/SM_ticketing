<?php
class User {
    private $conn;

    public function __construct($db) {
        $this->conn = $db->getConnection();
    }

    public function register($username, $password, $first_name, $last_name) {
        $username = trim($username);
        $first_name = trim($first_name);
        $last_name = trim($last_name);

        if ($username === '' || $password === '') {
            return "Username and password are required.";
        }

        if ($this->usernameExists($username)) {
            return "Username is already registered.";
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $this->conn->prepare("INSERT INTO users (username, password, role, first_name, last_name) VALUES (?, ?, 'user', ?, ?)");
        if (!$stmt) {
            return "Registration failed. Please try again.";
        }

        $stmt->bind_param('ssss', $username, $passwordHash, $first_name, $last_name);
        if (!$stmt->execute()) {
            $stmt->close();
            return "Registration failed. Please try again.";
        }

        $stmt->close();
        return true;
    }

    public function login($username, $password) {
        $username = trim($username);
        $stmt = $this->conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1");
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }

        return false;
    }

    private function usernameExists($username) {
        $stmt = $this->conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        if (!$stmt) {
            return false;
        }

        $trimmedUsername = trim($username);
        $stmt->bind_param('s', $trimmedUsername);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        return $exists;
    }
}
?>