<?php
session_start();
require '../db.php';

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
    <title>Manage Users - BAAMS Admin</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="page-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <h2><span class="logo-icon">🎓</span> BAAMS</h2>
            <p data-en="Admin Panel" data-ku="پەنێڵی بەڕێوەبەر">Admin Panel</p>
        </div>
        <nav class="sidebar-nav">
            <a class="nav-btn" href="dashboard.php">
                <span class="nav-icon">🏠</span>
                <span data-en="Dashboard" data-ku="داشبۆرد">Dashboard</span>
            </a>
            <a class="nav-btn active" href="manage_users.php">
                <span class="nav-icon">👥</span>
                <span data-en="Manage Users" data-ku="بەڕێوەبردنی بەکارهێنەران">Manage Users</span>
            </a>
            <a class="nav-btn" href="manage_classrooms.php">
                <span class="nav-icon">🏫</span>
                <span data-en="Manage Classrooms" data-ku="بەڕێوەبردنی پۆلەکان">Manage Classrooms</span>
            </a>
            <a class="nav-btn" href="invite_student.php">
                <span class="nav-icon">✉️</span>
                <span data-en="Invite Students" data-ku="داواکردنی قوتابیان">Invite Students</span>
            </a>
        </nav>
        <div class="sidebar-divider"></div>
        <div class="sidebar-controls">
            <button id="theme-toggle" class="control-btn">🌙 Dark Mode</button>
            <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
        </div>
        <a class="logout-btn" href="../logout.php">🚪 <span data-en="Logout" data-ku="دەرچوون">Logout</span></a>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="top-bar">
            <h1 data-en="User Management" data-ku="بەڕێوەبردنی بەکارهێنەران">User Management</h1>
        </div>

        <div class="page-content">

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success">✅ <?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger">⚠️ <?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <!-- Create User Form -->
            <div class="panel">
                <div class="panel-header">
                    <h3>➕ <span data-en="Add New User" data-ku="زیادکردنی بەکارهێنەری نوێ">Add New User</span></h3>
                </div>
                <div class="panel-body">
                    <form action="manage_users.php" method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label data-en="Account Type" data-ku="جۆری ئەکاونت">Account Type</label>
                                <select name="role" id="role-select" required>
                                    <option value="Student">Student</option>
                                    <option value="Teacher">Teacher</option>
                                    <option value="Admin">Admin</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label data-en="Login Email" data-ku="ئیمەیڵی چوونەژوورەوە">Login Email</label>
                                <input type="email" name="email" placeholder="user@example.com" required>
                            </div>
                            <div class="form-group">
                                <label data-en="Temporary Password" data-ku="تێپەڕەوشەی کاتی">Temporary Password</label>
                                <input type="password" name="password" placeholder="Create a password" required>
                            </div>
                        </div>

                        <div id="student-fields" class="form-row">
                            <div class="form-group">
                                <label data-en="First Name" data-ku="ناوی یەکەم">First Name</label>
                                <input type="text" name="first_name" placeholder="Student's first name">
                            </div>
                            <div class="form-group">
                                <label data-en="Last Name" data-ku="ناوی کۆتایی">Last Name</label>
                                <input type="text" name="last_name" placeholder="Student's last name">
                            </div>
                        </div>

                        <button type="submit" name="create_user" class="btn btn-primary">
                            ➕ <span data-en="Create Account" data-ku="دروستکردنی ئەکاونت">Create Account</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Users Table -->
            <div class="panel">
                <div class="panel-header">
                    <h3>👥 <span data-en="Registered Users" data-ku="بەکارهێنەرانی تۆمارکراو">(<?php echo count($users); ?>) Registered Users</span></h3>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th data-en="Email" data-ku="ئیمەیڵ">Email</th>
                            <th data-en="Role" data-ku="ڕۆڵ">Role</th>
                            <th data-en="Name" data-ku="ناو">Name</th>
                            <th data-en="Joined" data-ku="بەرواری">Joined</th>
                            <th data-en="Actions" data-ku="کردارەکان">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php
                                        $badge = 'badge-student';
                                        if ($user['role'] == 'Teacher') $badge = 'badge-teacher';
                                        if ($user['role'] == 'Admin') $badge = 'badge-admin';
                                    ?>
                                    <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($user['role']); ?></span>
                                </td>
                                <td>
                                    <?php
                                    if ($user['role'] == 'Student' && !empty($user['first_name'])) {
                                        echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']);
                                    } else {
                                        echo '<span style="color:var(--text-muted);">—</span>';
                                    }
                                    ?>
                                </td>
                                <td style="color:var(--text-muted); font-size:13px;"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                <td style="display:flex; gap:8px; flex-wrap:wrap;">
                                    <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this user? This cannot be undone.');">🗑 Delete</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="../script.js"></script>
<script>
    const roleSelect = document.getElementById('role-select');
    const studentFields = document.getElementById('student-fields');
    function toggleStudentFields() {
        studentFields.style.display = (roleSelect.value === 'Student') ? 'flex' : 'none';
    }
    roleSelect.addEventListener('change', toggleStudentFields);
    toggleStudentFields();
</script>
</body>
</html>