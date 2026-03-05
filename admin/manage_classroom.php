<?php
session_start();
require '../db.php';

// SECURITY: Ensure user is logged in and is an Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

// --- LOGIC: Fetch All Classrooms ---
// We join with the Users table to get the Teacher's email
$stmt = $pdo->query("
    SELECT c.id, c.name, c.description, c.join_code, u.email AS teacher_email 
    FROM Classrooms c 
    JOIN Users u ON c.teacher_id = u.id 
    ORDER BY c.id DESC
");
$classrooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en" data-theme="light" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classrooms - Admin</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body { display: flex; height: 100vh; margin: 0; overflow: hidden; }
        .sidebar { width: 250px; background-color: var(--container-bg); padding: 20px; border-right: 1px solid var(--input-border); display: flex; flex-direction: column; gap: 15px; }
        .main-content { flex-grow: 1; padding: 40px; background-color: var(--bg-color); overflow-y: auto; }
        
        .nav-btn, .logout-btn { padding: 10px; border-radius: 5px; cursor: pointer; text-align: left; border: 1px solid var(--input-border); background: transparent; color: var(--text-color); }
        .nav-btn:hover { background-color: var(--btn-bg); color: var(--btn-text); }
        .logout-btn { background-color: #dc3545; color: white; border: none; margin-top: auto; text-align: center; }
        
        .class-table { width: 100%; border-collapse: collapse; background-color: var(--container-bg); border-radius: 8px; overflow: hidden; border: 1px solid var(--input-border); margin-top: 20px; }
        .class-table th, .class-table td { padding: 12px; border-bottom: 1px solid var(--input-border); text-align: left; }
        .class-table th { background-color: var(--bg-color); }
        
        .join-code { font-family: monospace; background-color: var(--bg-color); padding: 3px 8px; border-radius: 4px; border: 1px dashed var(--input-border); font-size: 14px; }
        .btn-delete { background-color: #dc3545; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; }
        .btn-delete:hover { background-color: #c82333; }
        .btn-view { background-color: var(--btn-bg); color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: bold; margin-right: 5px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2 id="dash-title">Admin Panel</h2>
        <button class="nav-btn" onclick="window.location.href='dashboard.php'">Dashboard Home</button>
        <button class="nav-btn" onclick="window.location.href='manage_users.php'">Manage Users</button>
        <button class="nav-btn" style="background-color: var(--btn-bg); color: var(--btn-text);">Manage Classrooms</button>
        
        <div class="ui-controls" style="flex-direction: column; gap: 10px; border: none;">
            <button id="theme-toggle">🌙 Dark Mode</button>
            <button id="lang-toggle">🌐 En / Ku</button>
        </div>

        <button class="logout-btn" onclick="window.location.href='../logout.php'">Logout</button>
    </div>

    <div class="main-content">
        <h1>Classroom Management</h1>
        <p>View all active classes across the system and manage them.</p>

        <table class="class-table">
            <thead>
                <tr>
                    <th>Class Name</th>
                    <th>Teacher</th>
                    <th>Join Code</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($classrooms) > 0): ?>
                    <?php foreach ($classrooms as $class): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($class['name']); ?></strong><br><span style="font-size: 12px; color: #888;"><?php echo htmlspecialchars($class['description']); ?></span></td>
                            <td><?php echo htmlspecialchars($class['teacher_email']); ?></td>
                            <td><span class="join-code"><?php echo htmlspecialchars($class['join_code']); ?></span></td>
                            <td>
                                <a href="../view_class.php?id=<?php echo $class['id']; ?>" class="btn-view">Enter</a>
                                <a href="delete_classroom.php?id=<?php echo $class['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this classroom? All posts and files inside will be lost forever.');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 20px;">No classrooms have been created yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script src="../script.js"></script>
</body>
</html>