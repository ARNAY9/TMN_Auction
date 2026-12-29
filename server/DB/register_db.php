<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include("../server.php");

// เช็คว่า $conn ต่อ DB ได้จริงไหม
if (!($conn instanceof mysqli)) {
    die("DB connection error: " . mysqli_connect_error());
}

$errors = [];

// ---------- รับค่าจากฟอร์ม ----------
$first_name  = trim($_POST['first_name']  ?? '');
$last_name   = trim($_POST['last_name']   ?? '');
$username    = trim($_POST['username']    ?? '');
$email       = trim($_POST['email']       ?? '');
$password_1  = $_POST['password_1']       ?? '';
$password_2  = $_POST['password_2']       ?? '';
$phone       = trim($_POST['phone']       ?? '');
$birthdate   = $_POST['birthdate']        ?? '';
$address     = trim($_POST['address']     ?? '');
$subdistrict = trim($_POST['subdistrict'] ?? '');
$district    = trim($_POST['district']    ?? '');
$province    = trim($_POST['province']    ?? '');
$country     = trim($_POST['country']     ?? '');

// ---------- Validate เบื้องต้น ----------

// Username
if ($username === '') {
    $errors[] = "กรุณากรอกชื่อผู้ใช้";
}

// Password
if ($password_1 === '' || $password_2 === '') {
    $errors[] = "กรุณากรอกรหัสผ่านให้ครบทั้งสองช่อง";
} elseif ($password_1 !== $password_2) {
    $errors[] = "รหัสผ่านทั้งสองช่องไม่ตรงกัน";
} elseif (strlen($password_1) < 6) {
    // แล้วแต่ policy จะกำหนด
    $errors[] = "รหัสผ่านควรมีความยาวอย่างน้อย 6 ตัวอักษร";
}

// Email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "อีเมลไม่ถูกต้อง";
}

// Phone (เบอร์ไทยขึ้นต้น 0 และยาว 9–10 ตัว)
if (!preg_match('/^0[0-9]{8,9}$/', $phone)) {
    $errors[] = "รูปแบบเบอร์โทรไม่ถูกต้อง";
}

// ชื่อจริง-นามสกุล
if (empty($first_name) || empty($last_name)) {
    $errors[] = "กรุณากรอกชื่อจริงและนามสกุล";
}

// ---------- เช็คซ้ำ Username / Email ----------
if (empty($errors)) {
    $u = mysqli_real_escape_string($conn, $username);
    $e = mysqli_real_escape_string($conn, $email);

    $checkSql = "SELECT UserName, Email FROM users WHERE UserName = '$u' OR Email = '$e' LIMIT 1";
    $checkRes = mysqli_query($conn, $checkSql);
    if ($checkRes && mysqli_num_rows($checkRes) > 0) {
        $row = mysqli_fetch_assoc($checkRes);
        if (strcasecmp($row['UserName'], $username) === 0) {
            $errors[] = "ชื่อนี้มีผู้ใช้งานแล้ว";
        }
        if (strcasecmp($row['Email'], $email) === 0) {
            $errors[] = "อีเมลนี้ถูกใช้ไปแล้ว";
        }
    }
}

// ---------- จัดการอัปโหลดรูปโปรไฟล์ ----------
$profile_path = null;

if (empty($errors) && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {

    if ($_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "อัปโหลดรูปโปรไฟล์ผิดพลาด (code: " . $_FILES['profile_image']['error'] . ")";
    } else {
        $uploadDir = "../../assets/uploads/profile/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileTmp  = $_FILES['profile_image']['tmp_name'];
        $fileName = basename($_FILES['profile_image']['name']);

        $ext      = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($fileName, PATHINFO_FILENAME));
        $newName  = date('YmdHis') . '_' . $safeName . '.' . $ext;

        $target   = $uploadDir . $newName;

        // เช็คว่าเป็นรูปจริง ๆ
        $check = @getimagesize($fileTmp);
        if ($check === false) {
            $errors[] = "ไฟล์โปรไฟล์ต้องเป็นรูปภาพเท่านั้น";
        } else {
            // (option) เช็คชนิดไฟล์เพิ่ม
            $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $allowedExt)) {
                $errors[] = "อนุญาตเฉพาะไฟล์รูปภาพนามสกุล: " . implode(', ', $allowedExt);
            } else {
                if (!move_uploaded_file($fileTmp, $target)) {
                    $errors[] = "อัปโหลดรูปโปรไฟล์ไม่สำเร็จ";
                } else {
                    // เก็บ path แบบ relative จาก root project
                    $profile_path = "assets/uploads/profile/" . $newName;
                }
            }
        }
    }
}

// ---------- ถ้ามี error → ย้อนกลับหน้า Register ----------
if (count($errors) > 0) {
    $_SESSION['errors'] = $errors;
    header("Location: ../../page/Register.php");
    exit;
}

// ---------- แฮชรหัสผ่าน ----------
$hashed_password = password_hash($password_1, PASSWORD_DEFAULT);

// ---------- INSERT ลง Users ----------
$sql = "
    INSERT INTO users
    (
        UserName,
        Email,
        Password,
        First_Name,
        Last_Name,
        Phone,
        Birthdate,
        Address,
        Subdistrict,
        District,
        Province,
        Country,
        Profile_Image,
        Wallet
    )
    VALUES
    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    $_SESSION['errors'] = ["ไม่สามารถเตรียมคำสั่ง SQL ได้: " . mysqli_error($conn)];
    header("Location: ../../page/Register.php");
    exit;
}

// 13 ตัวแปร = 13 ตัวอักษรใน type string
mysqli_stmt_bind_param(
    $stmt,
    "sssssssssssss",
    $username,
    $email,
    $hashed_password,
    $first_name,
    $last_name,
    $phone,
    $birthdate,
    $address,
    $subdistrict,
    $district,
    $province,
    $country,
    $profile_path
);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION['username'] = $username;
    $_SESSION['success']  = "สมัครสมาชิกสำเร็จแล้ว";
    header("Location: ../../index.php");
    exit;
} else {
    $_SESSION['errors'] = ["สมัครสมาชิกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง"];
    header("Location: ../../page/Register.php");
    exit;
}
