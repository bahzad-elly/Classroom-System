<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

$success_message = '';
$error_message = '';
$user_id = $_GET['id'] ?? null;

if (!$user_id) {
    header("Location: manage_users.php");
    exit();
}

// --- UPDATE USER ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $new_password = trim($_POST['password']);
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');

    try {
        $stmt = $pdo->prepare("UPDATE Users SET email = :email, role = :role WHERE id = :id");
        $stmt->execute(['email' => $email, 'role' => $role, 'id' => $user_id]);

        if (!empty($new_password)) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE Users SET password_hash = :pass WHERE id = :id")->execute(['pass' => $hashed, 'id' => $user_id]);
        }

        if ($role === 'Student') {
            $pdo->prepare("
                INSERT INTO Students (user_id, first_name, last_name, enrollment_date) 
                VALUES (:user_id, :first_name, :last_name, CURDATE())
                ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name)
            ")->execute(['user_id' => $user_id, 'first_name' => $first_name, 'last_name' => $last_name]);
        }

        $success_message = "User updated successfully!";
    } catch(PDOException $e) {
        $error_message = "Error updating user: " . $e->getMessage();
    }
}

// --- FETCH USER DATA ---
$stmt = $pdo->prepare("
    SELECT u.email, u.role, s.first_name, s.last_name 
    FROM Users u 
    LEFT JOIN Students s ON u.id = s.user_id 
    WHERE u.id = :id
");
$stmt->execute(['id' => $user_id]);
$current_user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$current_user) {
    header("Location: manage_users.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - BAAMS Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { background: var(--bg-gradient); background-attachment: fixed; min-height: 100vh; }
        .edit-wrap { max-width: 640px; margin: 0 auto; padding: 40px 20px; }
    </style>
</head>
<body>
    <div class="edit-wrap">
        <a href="manage_users.php" class="back-link">← <span data-en="Back to Users" data-ku="گەڕانەوە بۆ بەکارهێنەران">Back to Users</span></a>

        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="panel">
            <div class="panel-header">
                <h3>✏️ <span data-en="Edit User Account" data-ku="دەستکاریکردنی ئەکاونتی بەکارهێنەر">Edit User Account</span></h3>
            </div>
            <div class="panel-body">
                <form action="edit_user.php?id=<?php echo $user_id; ?>" method="POST">
                    <div class="form-group">
                        <label data-en="Email Address" data-ku="ئیمەیڵ">Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($current_user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label data-en="Role" data-ku="ڕۆڵ">Role</label>
                        <select name="role" id="role-select" required>
                            <option value="Student" <?php echo ($current_user['role'] == 'Student') ? 'selected' : ''; ?>>Student</option>
                            <option value="Teacher" <?php echo ($current_user['role'] == 'Teacher') ? 'selected' : ''; ?>>Teacher</option>
                            <option value="Admin" <?php echo ($current_user['role'] == 'Admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>

                    <div id="student-fields" style="<?php echo ($current_user['role'] == 'Student') ? '' : 'display:none;'; ?>">
                        <div class="form-row">
                            <div class="form-group">
                                <label data-en="First Name" data-ku="ناوی یەکەم">First Name</label>
                                <input type="text" name="first_name" value="<?php echo htmlspecialchars($current_user['first_name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label data-en="Last Name" data-ku="ناوی کۆتایی">Last Name</label>
                                <input type="text" name="last_name" value="<?php echo htmlspecialchars($current_user['last_name'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label data-en="Reset Password (leave blank to keep current)" data-ku="ڕیسێتکردنی تێپەڕەوشە (بۆ ماوەدان، بەتاڵ بهێڵەوە)">Reset Password (leave blank to keep current)</label>
                        <input type="password" name="password" placeholder="Enter new password...">
                    </div>

                    <button type="submit" name="update_user" class="btn btn-primary btn-full">
                        💾 <span data-en="Save Changes" data-ku="پاشەکەوتکردنی گۆڕینەکان">Save Changes</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="../script.js"></script>
    <script>
        const roleSelect = document.getElementById('role-select');
        const studentFields = document.getElementById('student-fields');
        roleSelect.addEventListener('change', function() {
            studentFields.style.display = (this.value === 'Student') ? 'block' : 'none';
        });
    </script>
</body>
</html>