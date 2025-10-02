<?php
session_start();

// Hardcoded credentials
$valid_username = 'shakeel';
$valid_password = 'mehran';

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Verify credentials
    if ($username === $valid_username && $password === $valid_password) {
        // Set session variables
        $_SESSION['loggedin'] = true;
        $_SESSION['username'] = $username;

        // Redirect to the main dashboard
        header('Location: vehicles.php');
        exit;
    } else {
        // Redirect back to login with an error
        header('Location: login.php?error=1');
        exit;
    }
} else {
    // If not a POST request, redirect to login
    header('Location: login.php');
    exit;
}
?>