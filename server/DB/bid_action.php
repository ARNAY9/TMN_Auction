<?php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server.php");
include_once __DIR__ . "/notifications_helper.php";

/**
 * ฟังก์ชันยิง alert แล้วเด้งกลับหน้าก่อนหน้า
 */
function back_with_alert($msg) {
    $msg = addslashes($msg); // กัน ' ในข้อความ
    echo "<script>alert('$msg'); history.back();</script>";
    exit;
}

if (!isset($_SESSION['username'])) {
    back_with_alert('กรุณาเข้าสู่ระบบก่อนบิด');
}

$username   = $_SESSION['username'];
$auction_id = isset($_POST['auction_id']) ? (int)$_POST['auction_id'] : 0;
$bid_amount = isset($_POST['bid_amount']) ? (float)$_POST['bid_amount'] : 0;

if ($auction_id <= 0 || $bid_amount <= 0) {
    back_with_alert('ข้อมูลไม่ถูกต้อง');
}

// ---------- ดึงข้อมูลสินค้า ----------
$sql = "SELECT * FROM auctions WHERE Auction_ID = $auction_id";
$res = mysqli_query($conn, $sql);
$auction = mysqli_fetch_assoc($res);

if (!$auction) {
    back_with_alert('ไม่พบสินค้าที่ต้องการประมูล');
}

// ---------- เช็คเวลาประมูลเริ่มหรือหมดหรือยัง ----------
$start_ts = strtotime($auction['Start_Time']);
$end_ts   = strtotime($auction['End_Time']);
$now      = time();

// เวลาใน DB เพี้ยน / แปลงไม่ได้ → กันพลาด
if (!$start_ts || !$end_ts) {
    back_with_alert('เวลาประมูลไม่ถูกต้อง');
}

// ยังไม่ถึงเวลาเริ่ม
if ($now < $start_ts) {
    back_with_alert('ยังไม่ถึงเวลาเริ่มประมูล');
}

// เลยเวลาแล้ว -> ปิดจริง (เพราะไม่มีใครบิดทันช่วง anti แล้ว)
if ($now >= $end_ts) {
    back_with_alert('ประมูลนี้ปิดแล้ว');
}

// ---------- ดึงคนที่บิดสูงสุดปัจจุบัน ----------
$last_sql = "
    SELECT * FROM bids
    WHERE Auction_ID = $auction_id
    ORDER BY Bid_Amount DESC, Created_at DESC, Bids_ID DESC
    LIMIT 1
";
$last_res = mysqli_query($conn, $last_sql);
$last     = mysqli_fetch_assoc($last_res);

$prevTopUser = $last ? $last['UserName'] : null;

// คำนวณราคาปัจจุบัน (current_price)
if ($last && isset($last['Bid_Amount'])) {
    $current_price = (float)$last['Bid_Amount'];
} else {
    $current_price = (float)$auction['Start_Price'];
}

// ---------- เช็คราคาที่ต้องบิดขั้นต่ำ ----------
$step    = (float)$auction['Bid_Step'];
$min_bid = $current_price + $step;

if ($bid_amount < $min_bid) {
    back_with_alert("จำนวนเงินต้องไม่น้อยกว่า ฿$min_bid");
}

// ---------- ดึงยอดเงินผู้ใช้ ----------
$u_sql = "
    SELECT Wallet 
    FROM users 
    WHERE UserName = '" . mysqli_real_escape_string($conn, $username) . "'
    LIMIT 1
";
$u_res = mysqli_query($conn, $u_sql);
$user  = mysqli_fetch_assoc($u_res);

if (!$user) {
    back_with_alert('ไม่พบข้อมูลผู้ใช้งาน');
}

if ($user['Wallet'] < $bid_amount) {
    back_with_alert('ยอดเงินไม่เพียงพอ');
}

// ถ้าคนที่บิดสูงสุดอยู่แล้วคือ user เดิม → ห้ามบิดซ้ำ
if ($last && $last['UserName'] === $username) {
    back_with_alert('คุณเป็นผู้บิดสูงสุดอยู่แล้ว ไม่สามารถบิดซ้ำได้');
}

// ---------- คืนเงินให้คนที่เคยบิดสูงสุดก่อนหน้า (ถ้ามี) ----------
if ($last) {
    $last_user   = mysqli_real_escape_string($conn, $last['UserName']);
    $last_amount = (float)$last['Bid_Amount'];

    $refund_sql = "
        UPDATE users
        SET Wallet = Wallet + $last_amount
        WHERE UserName = '$last_user'
    ";
    mysqli_query($conn, $refund_sql);
}

// ---------- หักเงินผู้บิดใหม่ ----------
$deduct_sql = "
    UPDATE users
    SET Wallet = Wallet - $bid_amount
    WHERE UserName = '" . mysqli_real_escape_string($conn, $username) . "'
";
mysqli_query($conn, $deduct_sql);

// ---------- บันทึกการบิด ----------
$insert_sql = "
    INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at)
    VALUES ($auction_id, '" . mysqli_real_escape_string($conn, $username) . "', $bid_amount, NOW())
";
mysqli_query($conn, $insert_sql);

// ---------- แจ้งเตือน ----------
if (function_exists('add_notification')) {

    $viewLink = "/page/view_auction.php?id=" . $auction_id;
    $itemName = $auction['Item_Name'];

    // 1) แจ้งคนที่เพิ่งบิด
    add_notification(
        $conn,
        $username,
        'คุณบิดสินค้า "' . $itemName . '" ที่ราคา ฿' . number_format($bid_amount, 2),
        $viewLink
    );

    // 2) แจ้งเจ้าของประมูล
    if (!empty($auction['Created_BY']) && $auction['Created_BY'] !== $username) {
        add_notification(
            $conn,
            $auction['Created_BY'],
            'มีผู้บิดสินค้า "' . $itemName . '" ราคา ฿' . number_format($bid_amount, 2),
            $viewLink
        );
    }

    // 3) แจ้งคนที่เคยบิดสูงสุด แล้วโดนแซง
    if (!empty($prevTopUser) && $prevTopUser !== $username) {
        add_notification(
            $conn,
            $prevTopUser,
            'มีผู้บิดแซงคุณในสินค้า "' . $itemName . '" (ราคาใหม่ ฿' . number_format($bid_amount, 2) . ')',
            $viewLink
        );
    }
}

// 🔹 ANTI SNIPE: ถ้ามีการบิดในช่วง N นาทีสุดท้าย → ขยาย End_Time = End_Time เดิม + N นาที
$anti_minutes = isset($auction['Anti_Snipe_Minutes']) ? (int)$auction['Anti_Snipe_Minutes'] : 0;

if ($anti_minutes > 0) {
    $end_ts   = strtotime($auction['End_Time']); // End_Time ปัจจุบันใน DB
    $now      = time();
    $time_left = $end_ts - $now;                 // เวลาที่เหลือถึงปิด (วินาที)
    $extra_sec = $anti_minutes * 60;

    // ถ้าเหลือเวลา <= anti_snipe → ต่อเวลาออกไปจาก End_Time เดิม (stack ได้)
    if ($time_left > 0 && $time_left <= $extra_sec) {
        $new_end_ts   = $now + $extra_sec;    // **End_Time เดิม + N นาที**
        $new_end_time = date('Y-m-d H:i:s', $new_end_ts);

        mysqli_query($conn, "
            UPDATE auctions
            SET End_Time = '$new_end_time'
            WHERE Auction_ID = $auction_id
        ");
    }
}

// **ไม่ต้องอัปเดต Start_Price แล้ว ปล่อยให้ current price มาจาก Bids**

header("Location: ../../page/view_auction.php?id=$auction_id");
exit;
