<?php
session_start();
require 'db.php'; 

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT id, password_hash, role FROM Users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'Admin') {
                header("Location: admin/dashboard.php");
                exit();
            } elseif ($user['role'] === 'Teacher') {
                header("Location: teacher/dashboard.php");
                exit();
            } elseif ($user['role'] === 'Student') {
                header("Location: students/dashboard.php");
                exit();
            }
        } else {
            $error_message = "Invalid email or password. Please try again.";
        }
    } else {
        $error_message = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark" data-lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BAAMS - Classroom Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="bg-orbs"><div class="orb orb-1"></div><div class="orb orb-2"></div><div class="orb orb-3"></div></div>
    <div class="login-page">
        <div class="login-card">
            <div class="login-logo">
                <div class="logo-emblem">🎓</div>
                <h1 data-en="BAAMS Classroom" data-ku="پۆلی BAAMS">BAAMS Classroom</h1>
                <p data-en="Sign in to your account" data-ku="بچۆ ژوورەوەی ئەکاونتت">Sign in to your account</p>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger">
                    ⚠️ <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST">
                <div class="form-group">
                    <label for="email" data-en="Email Address" data-ku="ئیمەیڵ">Email Address</label>
                    <input type="email" name="email" id="email" placeholder="you@example.com" required autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="password" data-en="Password" data-ku="تێپەڕەوشە">Password</label>
                    <input type="password" name="password" id="password" placeholder="••••••••" required autocomplete="current-password">
                </div>
                <button type="submit" name="login" class="btn btn-primary btn-full" style="margin-top:8px; padding:13px;">
                    <span data-en="Sign In" data-ku="چوونە ژوورەوە">Sign In</span> →
                </button>
            </form>

            <div class="ui-controls">
                <button id="theme-toggle" class="control-btn">🌙 Dark Mode</button>
                <button id="lang-toggle" class="control-btn">🌐 کوردی</button>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>