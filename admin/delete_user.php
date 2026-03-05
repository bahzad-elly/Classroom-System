<?php
session_start();
require '../db.php';

// SECURITY: Ensure user is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

// Check if an ID was passed in the URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $user_to_delete = $_GET['id'];
    
    // Prevent the admin from deleting their own account accidentally
    if ($user_to_delete != $_SESSION['user_id']) {
        try {
            $stmt = $pdo->prepare("DELETE FROM Users WHERE id = :id");
            $stmt->execute(['id' => $user_to_delete]);
        } catch (PDOException $e) {
            // Handle error silently or log it
        }
    }
}

// Redirect back to the user list
header("Location: manage_users.php");
exit();
?>