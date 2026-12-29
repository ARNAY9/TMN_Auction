<?php
// page/Login.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// base URL ของเว็บ (โปรเจกต์อยู่ root htdocs)
$base = '';

// เชื่อม DB + session
include __DIR__ . "/../server/server.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head>
<body>

    <?php include __DIR__ . '/../server/DB/header.php'; ?>

    <section class="login">
        <div class="container">
            <div class="login-title">
                <h1>Login</h1>
            </div>

            <div class="form-login">
                <div class="input-list">
                    <?php
                        // ดึง error จาก session ถ้ามี
                        $errors = isset($_SESSION['errors']) ? $_SESSION['errors'] : [];
                        unset($_SESSION['errors']);

                        // แสดง errors ด้วยไฟล์ errors.php
                        include __DIR__ . '/../server/DB/errors.php';
                    ?>

                    <form action="<?= $base ?>/server/DB/login_db.php" method="POST">
                        <div class="input-group">
                            <label>Username</label>
                            <input type="text" name="username" required>
                        </div>
                        <div class="input-group">
                            <label>Password</label>
                            <input type="password" name="password" required>
                        </div>
                        <button class="btn-login" type="submit" name="login_user">Login</button>
                    </form>

                    <div class="Login-Grid">
                        <span>ยังไม่มีบัญชี?</span>
                        <a href="<?= $base ?>/page/Register.php">Register</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</body>
</html>
