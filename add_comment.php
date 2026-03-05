<?php
session_start();
require 'db.php';

// SECURITY: Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check if the form was actually submitted via POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $post_id = $_POST['post_id'];
    $class_id = $_POST['class_id'];
    $user_id = $_SESSION['user_id'];
    $comment_text = trim($_POST['comment_text']);

    // Only insert if the comment isn't blank
    if (!empty($comment_text) && !empty($post_id) && !empty($class_id)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO Comments (post_id, user_id, comment) VALUES (:post_id, :user_id, :comment)");
            $stmt->execute([
                'post_id' => $post_id,
                'user_id' => $user_id,
                'comment' => $comment_text
            ]);
        } catch(PDOException $e) {
            // In a production environment, you might log this error.
            // For now, we just fail silently and return to the class.
        }
    }
    
    // Redirect the user right back to the specific classroom they were viewing
    header("Location: view_class.php?id=" . $class_id);
    exit();
} else {
    // If someone tries to access this page directly without submitting a form, kick them out
    header("Location: index.php");
    exit();
}
?>