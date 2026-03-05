<?php
session_start();
require '../db.php';

// SECURITY: Ensure user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

$success_message = '';
$error_message = '';

// --- LOGIC: Create a New User ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_user'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];
    
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');

    if (!empty($email) && !empty($password) && !empty($role)) {
        try {
            $check_stmt = $pdo->prepare("SELECT id FROM Users WHERE email = :email");
            $check_stmt->execute(['email' => $email]);
            
            if ($check_stmt->rowCount() > 0) {
                $error_message = "A user with this email already exists.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("INSERT INTO Users (email, password_hash, role) VALUES (:email, :password_hash, :role)");
                $stmt->execute(['email' => $email, 'password_hash' => $hashed_password, 'role' => $role]);
                $new_user_id = $pdo->lastInsertId();

                if ($role === 'Student') {
                    $student_stmt = $pdo->prepare("INSERT INTO Students (user_id, first_name, last_name, enrollment_date) VALUES (:user_id, :first_name, :last_name, CURDATE())");
                    $student_stmt->execute(['user_id' => $new_user_id, 'first_name' => $first_name, 'last_name' => $last_name]);
                }

                $pdo->commit();
                $success_message = "$role account created successfully!";
            }
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "Please fill in all required fields.";
    }
}

// --- LOGIC: Fetch All Users ---
$stmt = $pdo->query("
    SELECT u.id, u.email, u.role, u.created_at, s.first_name, s.last_name 
    FROM Users u 
    LEFT JOIN Students s ON u.id = s.user_id 
    ORDER BY u.role, u.email ASC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { display: flex; height: 100vh; margin: 0; overflow: hidden; }
        .sidebar { width: 250px; background-color: var(--container-bg); padding: 20px; border-right: 1px solid var(--input-border); display: flex; flex-direction: column; gap: 15px; }
        .main-content { flex-grow: 1; padding: 40px; background-color: var(--bg-color); overflow-y: auto; }
        
        .nav-btn, .logout-btn { padding: 10px; border-radius: 5px; cursor: pointer; text-align: left; border: 1px solid var(--input-border); background: transparent; color: var(--text-color); }
        .nav-btn:hover { background-color: var(--btn-bg); color: var(--btn-text); }
        .logout-btn { background-color: #dc3545; color: white; border: none; margin-top: auto; text-align: center; }
        
        .form-container { background-color: var(--container-bg); padding: 20px; border-radius: 8px; border: 1px solid var(--input-border); margin-bottom: 30px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid var(--input-border); border-radius: 5px; background-color: var(--bg-color); color: var(--text-color); }
        .btn-submit { background-color: var(--btn-bg); color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        
        .user-table { width: 100%; border-collapse: collapse; background-color: var(--container-bg); border-radius: 8px; overflow: hidden; border: 1px solid var(--input-border); }
        .user-table th, .user-table td { padding: 12px; border-bottom: 1px solid var(--input-border); text-align: left; }
        .user-table th { background-color: var(--bg-color); }
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .badge-teacher { background-color: #17a2b8; color: white; }
        .badge-student { background-color: #28a745; color: white; }
        .badge-admin { background-color: #343a40; color: white; }
        
        /* New Action Button Styles */
        .btn-edit { background-color: #ffc107; color: #333; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; margin-right: 5px;}
        .btn-delete { background-color: #dc3545; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2 id="dash-title">Admin Panel</h2>
        <button class="nav-btn" onclick="window.location.href='dashboard.php'">Dashboard Home</button>
        <button class="nav-btn" style="background-color: var(--btn-bg); color: var(--btn-text);">Manage Users</button>
        <button class="nav-btn" id="nav-classes">Manage Classrooms</button>
        
        <div class="ui-controls" style="flex-direction: column; gap: 10px; border: none;">
            <button id="theme-toggle">🌙 Dark Mode</button>
            <button id="lang-toggle">🌐 En / Ku</button>
        </div>

        <button class="logout-btn" onclick="window.location.href='../logout.php'">Logout</button>
    </div>

    <div class="main-content">
        <h1>User Management</h1>

        <?php if (!empty($success_message)): ?>
            <div style="color: #155724; background-color: #d4edda; padding: 10px; border-radius: 5px; margin-bottom: 15px;"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if (!empty($error_message)): ?>
            <div style="color: #721c24; background-color: #f8d7da; padding: 10px; border-radius: 5px; margin-bottom: 15px;"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="form-container">
            <h3>Add New User</h3>
            <form action="manage_users.php" method="POST">
                <div style="display: flex; gap: 20px;">
                    <div class="form-group" style="flex: 1;">
                        <label>Account Type (Role)</label>
                        <select name="role" id="role-select" required>
                            <option value="Student">Student</option>
                            <option value="Teacher">Teacher</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Login Email</label>
                        <input type="email" name="email" placeholder="user@example.com" required>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Temporary Password</label>
                        <input type="password" name="password" placeholder="Create a password" required>
                    </div>
                </div>

                <div id="student-fields" style="display: flex; gap: 20px;">
                    <div class="form-group" style="flex: 1;">
                        <label>First Name</label>
                        <input type="text" name="first_name" placeholder="Student First Name">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label>Last Name</label>
                        <input type="text" name="last_name" placeholder="Student Last Name">
                    </div>
                </div>

                <button type="submit" name="create_user" class="btn-submit">Create Account</button>
            </form>
        </div>

        <h3>Registered Users</h3>
        <table class="user-table">
            <thead>
                <tr>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Name</th>
                    <th>Created On</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <?php 
                                $badge_class = '';
                                if ($user['role'] == 'Teacher') $badge_class = 'badge-teacher';
                                if ($user['role'] == 'Student') $badge_class = 'badge-student';
                                if ($user['role'] == 'Admin') $badge_class = 'badge-admin';
                            ?>
                            <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($user['role']); ?></span>
                        </td>
                        <td>
                            <?php 
                            if ($user['role'] == 'Student' && !empty($user['first_name'])) {
                                echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
                            } else {
                                echo '<span style="color: #888;">N/A</span>';
                            }
                            ?>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        
                        <td>
                            <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn-edit">Edit</a>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this user? This cannot be undone.');">Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script src="../script.js"></script>
    <script>
        const roleSelect = document.getElementById('role-select');
        const studentFields = document.getElementById('student-fields');
        roleSelect.addEventListener('change', function() {
            studentFields.style.display = (this.value === 'Student') ? 'flex' : 'none';
        });
    </script>
</body>
</html>