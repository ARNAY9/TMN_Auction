<?php
// server/DB/upload_profile.php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("../server.php");

if (!isset($_SESSION['username'])) {
    header("Location: /auction/page/Login.php");
    exit;
}

$username = $_SESSION['username'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /auction/page/Profile.php");
    exit;
}

if (
    !isset($_FILES['profile_image']) ||
    $_FILES['profile_image']['error'] === UPLOAD_ERR_NO_FILE
) {
    $_SESSION['profile_msg'] = "กรุณาเลือกรูปโปรไฟล์";
    header("Location: /auction/page/Profile.php");
    exit;
}

$file = $_FILES['profile_image'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['profile_msg'] = "อัปโหลดไฟล์ไม่สำเร็จ (error code: " . $file['error'] . ")";
    header("Location: /auction/page/Profile.php");
    exit;
}

// ----- ตรวจ type + ขนาด ----- //
$allowedExt = ['jpg','jpeg','png','gif','webp'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowedExt)) {
    $_SESSION['profile_msg'] = "อนุญาตเฉพาะไฟล์รูป: jpg, jpeg, png, gif, webp";
    header("Location: /auction/page/Profile.php");
    exit;
}

// limit 2MB
$maxSize = 2 * 1024 * 1024;
if ($file['size'] > $maxSize) {
    $_SESSION['profile_msg'] = "ไฟล์มีขนาดใหญ่เกินไป (เกิน 2MB)";
    header("Location: /page/profile.php");
    exit;
}

// (ตัวเลือก) เช็คว่าเป็นรูปจริง ๆ
// $check = @getimagesize($file['tmp_name']);
// if ($check === false) {
//     $_SESSION['profile_msg'] = "ไฟล์ต้องเป็นรูปภาพเท่านั้น";
//     header("Location: /auction/page/Profile.php");
//     exit;
// }

// ----- เตรียมโฟลเดอร์เก็บรูป ----- //
$uploadDir = __DIR__ . "/../../assets/uploads/profile/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// ----- ดึงรูปเก่าจาก DB ----- //
$sqlOld = "SELECT Profile_Image FROM users WHERE UserName = ? LIMIT 1";
$stmtOld = mysqli_prepare($conn, $sqlOld);
mysqli_stmt_bind_param($stmtOld, "s", $username);
mysqli_stmt_execute($stmtOld);
$resOld = mysqli_stmt_get_result($stmtOld);
$old    = mysqli_fetch_assoc($resOld);
mysqli_stmt_close($stmtOld);

$oldPath = $old && !empty($old['Profile_Image']) ? $old['Profile_Image'] : null;

// ----- สุ่มชื่อไฟล์ใหม่ ----- //
$newName  = "profile_" . $username . "_" . time() . "." . $ext;
$destPath = $uploadDir . $newName;

// path ที่จะเก็บลง DB (relative จาก root)
$dbPath   = "assets/uploads/profile/" . $newName;

// ----- ย้ายไฟล์จาก tmp ไปโฟลเดอร์จริง ----- //
if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    $_SESSION['profile_msg'] = "ไม่สามารถบันทึกไฟล์ลงเซิร์ฟเวอร์ได้";
    header("Location: /auction/page/Profile.php");
    exit;
}

// ----- ลบรูปเก่า (ถ้ามี และอยู่ในโฟลเดอร์ profile) ----- //
if ($oldPath && strpos($oldPath, "assets/uploads/profile/") === 0) {
    $fullOld = __DIR__ . "/../../" . $oldPath;
    if (file_exists($fullOld)) {
        @unlink($fullOld);
    }
}

// ----- อัปเดต DB ----- //
$sqlUpdate = "UPDATE users SET Profile_Image = ? WHERE UserName = ? LIMIT 1";
$stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
mysqli_stmt_bind_param($stmtUpdate, "ss", $dbPath, $username);

if (mysqli_stmt_execute($stmtUpdate)) {
    $_SESSION['profile_msg'] = "อัปเดตรูปโปรไฟล์เรียบร้อยแล้ว";
} else {
    $_SESSION['profile_msg'] = "เกิดข้อผิดพลาดในการบันทึกฐานข้อมูล";
}
mysqli_stmt_close($stmtUpdate);

// กลับไปหน้าโปรไฟล์
header("Location: /page/profile.php");
exit;
