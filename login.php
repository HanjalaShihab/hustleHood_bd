<?php
session_start();
require_once 'config.php';

if ($_POST) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'role' => $user['role'] // Add role to session
            ];
            $_SESSION['login_success'] = "Welcome back, " . $user['username'] . "!";
        } else {
            $_SESSION['login_error'] = "Invalid username or password!";
        }
    } catch (PDOException $e) {
        $_SESSION['login_error'] = "Login failed: " . $e->getMessage();
    }
    
    header("Location: index.php");
    exit();
}
?>