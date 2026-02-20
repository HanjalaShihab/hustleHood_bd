<?php
session_start();
require_once 'config.php';

if ($_POST) {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if ($password !== $confirm_password) {
        $_SESSION['register_error'] = "Passwords do not match!";
        header("Location: index.php");
        exit();
    }
    
    if (strlen($password) < 6) {
        $_SESSION['register_error'] = "Password must be at least 6 characters long!";
        header("Location: index.php");
        exit();
    }
    
    try {
        // Check if username or email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            $_SESSION['register_error'] = "Username or email already exists!";
        } else {
            // Insert new user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, username, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$first_name, $last_name, $username, $email, $hashed_password]);
            
            // Get the newly created user ID
            $user_id = $pdo->lastInsertId();
            
            // Automatically log the user in
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user'] = [
                'id' => $user_id,
                'username' => $username,
                'email' => $email,
                'first_name' => $first_name,
                'last_name' => $last_name
            ];
            
            $_SESSION['login_success'] = "Account created successfully! Welcome, " . $username . "!";
        }
    } catch (PDOException $e) {
        $_SESSION['register_error'] = "Registration failed: " . $e->getMessage();
    }
    
    header("Location: index.php");
    exit();
}
?>