<?php
// server/DB/login_db.php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server.php");

$errors = [];

if (isset($_POST['login_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    // ใช้ชื่อ table / column ให้ตรงกับ schema ใหม่: Users, UserName, Password
    $sql = "SELECT * FROM users WHERE UserName='$username' LIMIT 1";
    $res = mysqli_query($conn, $sql);

    if ($res && mysqli_num_rows($res) == 1) {
        $user = mysqli_fetch_assoc($res);

        // รหัสผ่านเก็บใน column: Password
        if (password_verify($password, $user['Password'])) {
            // เก็บ username ไว้ใน session ตามระบบใหม่
            $_SESSION['username'] = $user['UserName'];

            // ถ้าไม่มี column id ใน Users แล้ว ก็ไม่ต้องเซ็ต user_id
            // ถ้ายังมีโค้ดที่ใช้ $_SESSION['user_id'] อยู่ ให้ไปแก้โค้ดเหล่านั้นเป็นใช้ username แทน

            header("Location: ../../index.php");
            exit;
        } else {
            $errors[] = "รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $errors[] = "ไม่พบผู้ใช้งานนี้";
    }

    $_SESSION['errors'] = $errors;
    header("Location: ../../page/Login.php");
    exit;

} else {
    header("Location: ../../page/Login.php");
    exit;
}
