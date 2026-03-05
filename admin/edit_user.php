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

// --- LOGIC: Update User Details ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $new_password = trim($_POST['password']);
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');

    try {
        // 1. Update Email and Role
        $update_query = "UPDATE Users SET email = :email, role = :role WHERE id = :id";
        $stmt = $pdo->prepare($update_query);
        $stmt->execute(['email' => $email, 'role' => $role, 'id' => $user_id]);

        // 2. Update Password if a new one was typed
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $pass_stmt = $pdo->prepare("UPDATE Users SET password_hash = :pass WHERE id = :id");
            $pass_stmt->execute(['pass' => $hashed_password, 'id' => $user_id]);
        }

        // 3. Update Student Table (if role is Student)
        if ($role === 'Student') {
            $student_stmt = $pdo->prepare("
                INSERT INTO Students (user_id, first_name, last_name, enrollment_date) 
                VALUES (:user_id, :first_name, :last_name, CURDATE())
                ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name)
            ");
            $student_stmt->execute(['user_id' => $user_id, 'first_name' => $first_name, 'last_name' => $last_name]);
        }

        $success_message = "User updated successfully!";
    } catch(PDOException $e) {
        $error_message = "Error updating user.";
    }
}

// --- LOGIC: Fetch Current User Data ---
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
    <title>Edit User</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { padding: 40px; background-color: var(--bg-color); }
        .form-container { max-width: 600px; margin: 0 auto; background-color: var(--container-bg); padding: 30px; border-radius: 8px; border: 1px solid var(--input-border); }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid var(--input-border); border-radius: 5px; background-color: var(--bg-color); color: var(--text-color); }
        .btn-submit { background-color: var(--btn-bg); color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; width: 100%; font-size: 16px; margin-top: 10px;}
        .btn-back { display: inline-block; margin-bottom: 20px; color: var(--btn-bg); text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <a href="manage_users.php" class="btn-back">← Back to Manage Users</a>

    <div class="form-container">
        <h2>Edit User Account</h2>

        <?php if (!empty($success_message)): ?>
            <div style="color: green; margin-bottom: 15px;"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div style="color: red; margin-bottom: 15px;"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <form action="edit_user.php?id=<?php echo $user_id; ?>" method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($current_user['email']); ?>" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" id="role-select" required>
                    <option value="Student" <?php echo ($current_user['role'] == 'Student') ? 'selected' : ''; ?>>Student</option>
                    <option value="Teacher" <?php echo ($current_user['role'] == 'Teacher') ? 'selected' : ''; ?>>Teacher</option>
                    <option value="Admin" <?php echo ($current_user['role'] == 'Admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            
            <div id="student-fields" style="<?php echo ($current_user['role'] == 'Student') ? 'display: block;' : 'display: none;'; ?>">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($current_user['first_name'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($current_user['last_name'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Reset Password (leave blank to keep current password)</label>
                <input type="password" name="password" placeholder="Enter new password">
            </div>

            <button type="submit" name="update_user" class="btn-submit">Save Changes</button>
        </form>
    </div>

    <script>
        const roleSelect = document.getElementById('role-select');
        const studentFields = document.getElementById('student-fields');
        roleSelect.addEventListener('change', function() {
            studentFields.style.display = (this.value === 'Student') ? 'block' : 'none';
        });
    </script>
</body>
</html>