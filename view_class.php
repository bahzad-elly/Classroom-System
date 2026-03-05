<?php
session_start();
require 'db.php';

// SECURITY: Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get the classroom ID from the URL (e.g., view_class.php?id=5)
if (!isset($_GET['id'])) {
    die("Classroom ID not provided.");
}
$class_id = $_GET['id'];

// Fetch Classroom Details
$stmt = $pdo->prepare("SELECT * FROM Classrooms WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $class_id]);
$classroom = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$classroom) {
    die("Classroom not found.");
}

$success_message = '';
$error_message = '';

// --- LOGIC: Handle New Post & File Uploads (Teachers Only for now) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_post']) && $role === 'Teacher') {
    $content = trim($_POST['content']);
    $file_path = null;
    $type = 'text';

    // Handle File Upload if a file was selected
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
        $allowed_ext = ['pdf', 'jpg', 'jpeg', 'png', 'gif'];
        $file_name = $_FILES['attachment']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        if (in_array($file_ext, $allowed_ext)) {
            // Create a unique file name to prevent overwriting
            $new_file_name = uniqid() . '.' . $file_ext;
            $upload_dir = 'uploads/';
            $dest_path = $upload_dir . $new_file_name;

            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $dest_path)) {
                $file_path = $dest_path;
                $type = ($file_ext === 'pdf') ? 'pdf' : 'image';
            } else {
                $error_message = "Error uploading the file.";
            }
        } else {
            $error_message = "Invalid file type. Only PDFs and Images are allowed.";
        }
    }

    // Insert the post into the database
    if (empty($error_message) && (!empty($content) || $file_path)) {
        $stmt = $pdo->prepare("INSERT INTO Posts (classroom_id, user_id, type, content, file_path) VALUES (:class_id, :user_id, :type, :content, :file_path)");
        $stmt->execute([
            'class_id' => $class_id,
            'user_id' => $user_id,
            'type' => $type,
            'content' => $content,
            'file_path' => $file_path
        ]);
        $success_message = "Material posted successfully!";
    }
}

// --- LOGIC: Fetch All Posts for this Classroom ---
$stmt = $pdo->prepare("
    SELECT p.*, u.role, u.email 
    FROM Posts p 
    JOIN Users u ON p.user_id = u.id 
    WHERE p.classroom_id = :class_id 
    ORDER BY p.created_at DESC
");
$stmt->execute(['class_id' => $class_id]);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($classroom['name']); ?> - Classroom</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { padding: 20px; background-color: var(--bg-color); }
        .classroom-header { background-color: var(--container-bg); padding: 30px; border-radius: 10px; margin-bottom: 20px; border: 1px solid var(--input-border); }
        .post-form { background-color: var(--container-bg); padding: 20px; border-radius: 10px; margin-bottom: 30px; border: 1px solid var(--input-border); }
        .post-form textarea { width: 100%; padding: 10px; margin-bottom: 10px; border: 1px solid var(--input-border); border-radius: 5px; background-color: var(--bg-color); color: var(--text-color); }
        .post-card { background-color: var(--container-bg); padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px solid var(--input-border); }
        .post-meta { font-size: 12px; color: #888; margin-bottom: 10px; }
        .file-attachment { margin-top: 15px; padding: 15px; background-color: var(--bg-color); border: 1px dashed var(--input-border); border-radius: 5px; }
        .btn-back { display: inline-block; margin-bottom: 20px; color: var(--btn-bg); text-decoration: none; font-weight: bold; }
        .btn-submit { background-color: var(--btn-bg); color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>

    <a href="<?php echo $role === 'Teacher' ? 'teacher/dashboard.php' : 'students/dashboard.php'; ?>" class="btn-back">← Back to Dashboard</a>

    <div class="classroom-header">
        <h1><?php echo htmlspecialchars($classroom['name']); ?></h1>
        <p><?php echo htmlspecialchars($classroom['description']); ?></p>
        <?php if ($role === 'Teacher'): ?>
            <p><strong>Join Code:</strong> <?php echo htmlspecialchars($classroom['join_code']); ?></p>
        <?php endif; ?>
    </div>

    <?php if (!empty($success_message)): ?>
        <div style="color: green; margin-bottom: 15px;"><?php echo $success_message; ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
        <div style="color: red; margin-bottom: 15px;"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <?php if ($role === 'Teacher'): ?>
        <div class="post-form">
            <h3>Post Material or Assignment</h3>
            <form action="view_class.php?id=<?php echo $class_id; ?>" method="POST" enctype="multipart/form-data">
                <textarea name="content" rows="4" placeholder="Share something with your class..."></textarea>
                <div style="margin-bottom: 15px;">
                    <label>Attach File (PDF, JPG, PNG): </label>
                    <input type="file" name="attachment" accept=".pdf, .jpg, .jpeg, .png, .gif">
                </div>
                <button type="submit" name="create_post" class="btn-submit">Post to Classroom</button>
            </form>
        </div>
    <?php endif; ?>

    <h2>Class Feed</h2>
    <?php if (count($posts) > 0): ?>
        <?php foreach ($posts as $post): ?>
            <div class="post-card">
                <div class="post-meta">
                    Posted by <?php echo htmlspecialchars($post['email']); ?> on <?php echo $post['created_at']; ?>
                </div>
                <p><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
                
                <?php if (!empty($post['file_path'])): ?>
                    <div class="file-attachment">
                        <?php if ($post['type'] === 'image'): ?>
                            <img src="<?php echo htmlspecialchars($post['file_path']); ?>" alt="Attached Image" style="max-width: 100%; border-radius: 5px;">
                        <?php elseif ($post['type'] === 'pdf'): ?>
                            📄 <strong>PDF Document:</strong> <a href="<?php echo htmlspecialchars($post['file_path']); ?>" target="_blank" style="color: var(--btn-bg);">View/Download PDF</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div style="margin-top: 20px; border-top: 1px solid var(--input-border); padding-top: 15px;">
                    <h4 style="margin-bottom: 10px; font-size: 14px; color: var(--text-color);">Class Comments:</h4>
                    
                    <?php
                    // Fetch comments for this specific post
                    $comment_stmt = $pdo->prepare("
                        SELECT c.comment, c.created_at, u.email 
                        FROM Comments c 
                        JOIN Users u ON c.user_id = u.id 
                        WHERE c.post_id = :post_id 
                        ORDER BY c.created_at ASC
                    ");
                    $comment_stmt->execute(['post_id' => $post['id']]);
                    $comments = $comment_stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <div class="comments-list" style="margin-bottom: 15px; font-size: 14px; background-color: var(--bg-color); padding: 10px; border-radius: 5px;">
                        <?php if (count($comments) > 0): ?>
                            <?php foreach ($comments as $cmt): ?>
                                <div style="margin-bottom: 8px; border-bottom: 1px dashed var(--input-border); padding-bottom: 5px;">
                                    <strong><?php echo htmlspecialchars($cmt['email']); ?>:</strong> 
                                    <span><?php echo nl2br(htmlspecialchars($cmt['comment'])); ?></span>
                                    <span style="font-size: 10px; color: #888; float: right;"><?php echo date('M j, g:i a', strtotime($cmt['created_at'])); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: #888; font-style: italic; margin: 0;">No comments yet.</p>
                        <?php endif; ?>
                    </div>

                    <form action="add_comment.php" method="POST" style="display: flex; gap: 10px;">
                        <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                        <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
                        <input type="text" name="comment_text" placeholder="Add a class comment..." style="flex-grow: 1; padding: 8px; border-radius: 5px; border: 1px solid var(--input-border); background-color: var(--container-bg); color: var(--text-color);" required>
                        <button type="submit" class="btn-submit" style="padding: 8px 15px;">Send</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No materials have been posted to this class yet.</p>
    <?php endif; ?>

</body>
</html>