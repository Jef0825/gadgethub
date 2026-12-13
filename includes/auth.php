<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../database/db_connect.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

class Auth {
    private $db;

    public function __construct($database) {
        $this->db = $database;
    }

    public function register($name, $email, $password) {
        $email = trim($email);
        $name = trim($name);

        if (empty($name) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }

        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $this->db->execute($stmt);
        $result = $this->db->getResult($stmt);

        if ($result->num_rows > 0) {
            $this->db->closeStatement($stmt);
            return ['success' => false, 'message' => 'Email already registered'];
        }
        $this->db->closeStatement($stmt);

        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $this->db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
        $role = USER_ROLE;
        $stmt->bind_param("ssss", $name, $email, $password_hash, $role);

        if ($this->db->execute($stmt)) {
            $this->db->closeStatement($stmt);
            return ['success' => true, 'message' => 'Registration successful. Please login.'];
        } else {
            $this->db->closeStatement($stmt);
            return ['success' => false, 'message' => 'Registration failed. Try again.'];
        }
    }

    public function login($email, $password) {
        $email = trim($email);

        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        $stmt = $this->db->prepare("SELECT id, name, email, password_hash, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $this->db->execute($stmt);
        $result = $this->db->getResult($stmt);

        if ($result->num_rows !== 1) {
            $this->db->closeStatement($stmt);
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        $user = $result->fetch_assoc();
        $this->db->closeStatement($stmt);

        if (!password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid credentials'];
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        return ['success' => true, 'message' => 'Login successful'];
    }

    public function logout() {
        session_destroy();
        return true;
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function isAdmin() {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === ADMIN_ROLE;
    }

    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: ' . SITE_URL . '/user/login.php');
            exit;
        }
    }

    public function requireAdmin() {
        if (!$this->isAdmin()) {
            header('Location: ' . SITE_URL . '/index.php');
            exit;
        }
    }

    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'role' => $_SESSION['user_role']
            ];
        }
        return null;
    }

    public function updatePassword($user_id, $old_password, $new_password) {
        if (strlen($new_password) < 6) {
            return ['success' => false, 'message' => 'New password must be at least 6 characters'];
        }

        $stmt = $this->db->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $this->db->execute($stmt);
        $result = $this->db->getResult($stmt);
        $user = $result->fetch_assoc();
        $this->db->closeStatement($stmt);

        if (!password_verify($old_password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Old password is incorrect'];
        }

        $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->bind_param("si", $new_hash, $user_id);

        if ($this->db->execute($stmt)) {
            $this->db->closeStatement($stmt);
            return ['success' => true, 'message' => 'Password updated successfully'];
        } else {
            $this->db->closeStatement($stmt);
            return ['success' => false, 'message' => 'Password update failed'];
        }
    }
}

$auth = new Auth($db);
