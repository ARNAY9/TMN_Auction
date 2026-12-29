<?php
// server/DB/topup.php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include("../server.php");
include("./notifications_helper.php"); // ถ้ามีระบบแจ้งเตือน

function back_to_profile(string $msg): void {
    $_SESSION['profile_msg'] = $msg;
    header("Location: ../../page/profile.php");
    exit;
}

if (!isset($_SESSION['username'])) {
    header("Location: ../../page/Login.php");
    exit;
}

$username = $_SESSION['username'] ?? '';

// เช็คว่าปุ่มไหนถูกกด
$isTopup    = isset($_POST['topup_req']);
$isWithdraw = isset($_POST['withdraw_req']);

if (!$isTopup && !$isWithdraw) {
    back_to_profile("คำขอไม่ถูกต้อง");
}

$amountRaw = $_POST['amount'] ?? '';
$amount    = (float)$amountRaw;

if ($amount <= 0) {
    back_to_profile("จำนวนเงินต้องมากกว่า 0 บาท");
}

if ($amount < 100) {
    back_to_profile("ขั้นต่ำในการทำรายการคือ 100 บาท");
}

// --- ดึงยอด wallet ปัจจุบัน ---
$sqlGet = "SELECT Wallet FROM users WHERE UserName = ? LIMIT 1";
$stmtGet = mysqli_prepare($conn, $sqlGet);
if (!$stmtGet) {
    back_to_profile("ระบบขัดข้อง กรุณาลองใหม่อีกครั้ง (stmt)");
}
mysqli_stmt_bind_param($stmtGet, "s", $username);
mysqli_stmt_execute($stmtGet);
$resGet = mysqli_stmt_get_result($stmtGet);
$userRow = mysqli_fetch_assoc($resGet);
mysqli_stmt_close($stmtGet);

if (!$userRow) {
    back_to_profile("ไม่พบข้อมูลผู้ใช้");
}

$currentWallet = (float)$userRow['Wallet'];

// ============================
// เคส เติมเงิน
// ============================
if ($isTopup) {

    $sqlUpdate = "UPDATE users SET Wallet = Wallet + ? WHERE UserName = ?";
    $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
    if (!$stmtUpdate) {
        back_to_profile("ระบบขัดข้อง ไม่สามารถเติมเงินได้");
    }
    mysqli_stmt_bind_param($stmtUpdate, "ds", $amount, $username);
    mysqli_stmt_execute($stmtUpdate);
    mysqli_stmt_close($stmtUpdate);

    // Insert ลง Topup history (ถ้ามีตาราง Topup)
    $sqlLog = "
        INSERT INTO topup (UserName, Amount, Created_at)
        VALUES (?, ?, NOW())
    ";
    $stmtLog = mysqli_prepare($conn, $sqlLog);
    if ($stmtLog) {
        mysqli_stmt_bind_param($stmtLog, "sd", $username, $amount);
        mysqli_stmt_execute($stmtLog);
        mysqli_stmt_close($stmtLog);
    }

    // แจ้งเตือน
    if (function_exists('add_notification')) {
        $msg = "คุณได้เติมเงินจำนวน ฿" . number_format($amount, 2) . " เข้ากระเป๋าแล้ว";
        add_notification($conn, $username, $msg, null);
    }

    back_to_profile("เติมเงินสำเร็จ จำนวน ฿" . number_format($amount, 2));
}

// ============================
// เคส ถอนเงิน
// ============================
if ($isWithdraw) {

    if ($amount > $currentWallet) {
        back_to_profile("ยอดเงินไม่เพียงพอสำหรับการถอน");
    }

    $sqlUpdate = "UPDATE users SET Wallet = Wallet - ? WHERE UserName = ?";
    $stmtUpdate = mysqli_prepare($conn, $sqlUpdate);
    if (!$stmtUpdate) {
        back_to_profile("ระบบขัดข้อง ไม่สามารถถอนเงินได้");
    }
    mysqli_stmt_bind_param($stmtUpdate, "ds", $amount, $username);
    mysqli_stmt_execute($stmtUpdate);
    mysqli_stmt_close($stmtUpdate);

    // Log ถอนเงิน (ถ้าสร้างตาราง Withdraw แล้ว)
    $sqlLog = "
        INSERT INTO withdraw (UserName, Amount, Status, Created_at)
        VALUES (?, ?, 'success', NOW())
    ";
    $stmtLog = mysqli_prepare($conn, $sqlLog);
    if ($stmtLog) {
        mysqli_stmt_bind_param($stmtLog, "sd", $username, $amount);
        mysqli_stmt_execute($stmtLog);
        mysqli_stmt_close($stmtLog);
    }

    if (function_exists('add_notification')) {
        $msg = "คุณได้ถอนเงินจำนวน ฿" . number_format($amount, 2) . " ออกจากกระเป๋าแล้ว";
        add_notification($conn, $username, $msg, null);
    }

    back_to_profile("ถอนเงินสำเร็จ จำนวน ฿" . number_format($amount, 2));
}

// กันเผื่อหลุดมาถึงนี่
back_to_profile("คำขอไม่ถูกต้อง");
