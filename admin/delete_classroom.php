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
    $class_id = $_GET['id'];
    
    try {
        // Because of ON DELETE CASCADE, this also deletes posts, comments, and enrollments linked to this class
        $stmt = $pdo->prepare("DELETE FROM Classrooms WHERE id = :id");
        $stmt->execute(['id' => $class_id]);
    } catch (PDOException $e) {
        // Handle error silently or log it
    }
}

// Redirect back to the classroom list
header("Location: manage_classrooms.php");
exit();
?>