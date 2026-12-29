<?php
include("../server.php");
include_once __DIR__ . "/notifications_helper.php";

/**
 * ฟังก์ชันช่วย: แสดง alert แล้ว redirect
 */
function js_alert_redirect($msg, $url) {
    $msg_js = json_encode($msg, JSON_UNESCAPED_UNICODE);
    $url_js = json_encode($url);
    echo "<script>
            alert($msg_js);
            window.location.href = $url_js;
          </script>";
    exit;
}

// เช็คล็อกอินด้วย username (ตามระบบใหม่)
if (!isset($_SESSION['username'])) {
    js_alert_redirect("กรุณาเข้าสู่ระบบก่อนซื้อทันที", "../../page/Login.php");
}

$username   = $_SESSION['username'];
$auction_id = isset($_POST['auction_id']) ? intval($_POST['auction_id']) : 0;

// ถ้า id ไม่ดี → กลับหน้าแรก
if ($auction_id <= 0) {
    js_alert_redirect("ข้อมูลประมูลไม่ถูกต้อง", "../../index.php");
}

$viewUrl = "../../page/view_auction.php?id=" . $auction_id;

// ===== ดึงข้อมูลประมูล =====
// ใช้ชื่อ table/column ตาม schema ใหม่: auctions, Auction_ID, Buy_Now_Price, Start_Time, End_Time, Start_Price
$sql = "SELECT * FROM auctions WHERE Auction_ID = $auction_id LIMIT 1";
$res = mysqli_query($conn, $sql);
$auction = mysqli_fetch_assoc($res);

if (!$auction) {
    js_alert_redirect("ไม่พบประมูล", $viewUrl);
}

$price = floatval($auction['Buy_Now_Price']);
if ($price <= 0) {
    js_alert_redirect("ประมูลนี้ไม่มีระบบซื้อทันที", $viewUrl);
}

// ===== คำนวณเวลาเริ่ม–จบ (ใช้ Start_Time + End_Time) =====
$start_ts = strtotime($auction['Start_Time']);
$end_ts   = strtotime($auction['End_Time']);
$now      = time();

// เวลาเพี้ยน/แปลงไม่ได้
if (!$start_ts || !$end_ts) {
    js_alert_redirect("เวลาประมูลไม่ถูกต้อง", $viewUrl);
}

// ยังไม่ถึงเวลาเริ่ม → ห้ามซื้อ
if ($now < $start_ts) {
    js_alert_redirect("ยังไม่ถึงเวลาเริ่มประมูล ไม่สามารถซื้อทันทีได้", $viewUrl);
}

// หมดเวลาแล้ว → ห้ามซื้อ
if ($now >= $end_ts) {
    js_alert_redirect("ประมูลนี้ปิดแล้ว ไม่สามารถซื้อทันทีได้", $viewUrl);
}

// ===== กันกรณีมีผู้ชนะอยู่แล้ว =====
// ตาราง: auction_winners, Auction_ID
$winner_res = mysqli_query($conn, "
    SELECT 1 FROM auction_winners 
    WHERE Auction_ID = $auction_id 
    LIMIT 1
");
if (mysqli_fetch_assoc($winner_res)) {
    js_alert_redirect("ประมูลนี้มีผู้ชนะแล้ว ไม่สามารถซื้อทันทีได้", $viewUrl);
}

// ===== เช็คเงินใน wallet =====
// users: UserName, Wallet
$q = mysqli_query($conn, "
    SELECT Wallet FROM users 
    WHERE UserName = '" . mysqli_real_escape_string($conn, $username) . "'
    LIMIT 1
");
$u = mysqli_fetch_assoc($q);

if (!$u) {
    js_alert_redirect("ไม่พบข้อมูลผู้ใช้", "../../page/Login.php");
}

if ($u['Wallet'] < $price) {
    js_alert_redirect("ยอดเงินไม่เพียงพอ กรุณาเติมเงินก่อน", $viewUrl);
}

/* ==========================================
   คืนเงินให้ผู้บิดสูงสุดปัจจุบันเท่านั้น
   (คนที่โดนแซงไปแล้วได้เงินคืนตอนโดนแซงใน bid_action.php)
   ========================================== */
// bids: Auction_ID, UserName, Bid_Amount
$bids = mysqli_query($conn, "
    SELECT UserName, Bid_Amount 
    FROM bids 
    WHERE Auction_ID = $auction_id
    ORDER BY Bid_Amount DESC, Created_at DESC, Bids_ID DESC
    LIMIT 1
");

if ($b = mysqli_fetch_assoc($bids)) {
    $bid_user   = mysqli_real_escape_string($conn, $b['UserName']);
    $bid_amount = (float)$b['Bid_Amount'];

    mysqli_query($conn, "
        UPDATE users 
        SET Wallet = Wallet + $bid_amount
        WHERE UserName = '$bid_user'
    ");
}

// ลบประวัติบิดออก (เลือกทำก็ได้)
mysqli_query($conn, "DELETE FROM bids WHERE Auction_ID = $auction_id");

// ===== หักเงินผู้ซื้อทันที =====
mysqli_query($conn, "
    UPDATE users 
    SET Wallet = Wallet - $price
    WHERE UserName = '" . mysqli_real_escape_string($conn, $username) . "'
");

// ===== บันทึกผู้ชนะ =====
// auction_winners: Auction_ID, UserName, Price, Created_at
$username_sql = mysqli_real_escape_string($conn, $username);
mysqli_query($conn, "
    INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at)
    VALUES ($auction_id, '$username_sql', $price, NOW())
");

// ===== ปิดประมูลทันที โดยเซ็ต End_Time = เวลา ณ ตอนซื้อ =====
$now_str = date('Y-m-d H:i:s', $now);
mysqli_query($conn, "
    UPDATE auctions 
    SET Start_Price = $price,
        End_Time    = '$now_str'
    WHERE Auction_ID = $auction_id
");

// Buy_Now_History -> buy_now_history
mysqli_query($conn, "
    INSERT INTO buy_now_history (Auction_ID, UserName, Price, Created_at)
    VALUES ($auction_id, '$username_sql', $price, NOW())
");

// ---------- แจ้งเตือน ----------
if (function_exists('add_notification')) {
    $itemName = $auction['Item_Name'];
    $seller   = $auction['Created_BY'];
    $viewLink = "/page/view_auction.php?id=" . $auction_id; 

    // คนซื้อทันที
    add_notification(
        $conn,
        $username,
        'คุณซื้อทันทีสินค้า "' . $itemName . '" ในราคา ฿' . number_format($price, 2) . ' และเป็นผู้ชนะประมูล',
        $viewLink
    );

    // เจ้าของประมูล
    if (!empty($seller) && $seller !== $username) {
        add_notification(
            $conn,
            $seller,
            'สินค้าของคุณ "' . $itemName . '" ถูกซื้อทันทีในราคา ฿' . number_format($price, 2),
            $viewLink
        );
    }
}

// เสร็จแล้ว → alert + กลับไปหน้า View-Auction
js_alert_redirect("ซื้อทันทีสำเร็จ! ระบบได้คืนเงินผู้บิดก่อนหน้าแล้ว และคุณเป็นผู้ชนะประมูล", $viewUrl);
