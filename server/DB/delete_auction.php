<?php
// server/DB/delete_auction.php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server.php");
include_once __DIR__ . "/image_helper.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../../index.php");
    exit;
}

if (!isset($_SESSION['username'])) {
    // โปรเจกต์อยู่ที่ root → ไม่ต้องมี /auction นำหน้า
    header("Location: /page/Login.php");
    exit;
}

$auction_id = isset($_POST['auction_id']) ? intval($_POST['auction_id']) : 0;
if ($auction_id <= 0) {
    $_SESSION['errors'][] = "ไม่พบข้อมูลประมูล";
    header("Location: ../../index.php");
    exit;
}

// ดึงข้อมูลประมูล
$sql  = "SELECT * FROM auctions WHERE Auction_ID = $auction_id LIMIT 1";
$res  = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($res);

if (!$data) {
    $_SESSION['errors'][] = "ไม่พบข้อมูลประมูล";
    header("Location: ../../index.php");
    exit;
}

// เช็คสิทธิ์: ต้องเป็นเจ้าของ
if ($_SESSION['username'] !== $data['Created_BY']) {
    $_SESSION['errors'][] = "คุณไม่มีสิทธิ์ลบประมูลนี้";
    header("Location: ../../index.php");
    exit;
}

// ถ้ามีคนบิดแล้ว ไม่ให้ลบ
$sql_bids = "SELECT COUNT(*) AS c FROM bids WHERE Auction_ID = $auction_id";
$res_bids = mysqli_query($conn, $sql_bids);
$row_bids = mysqli_fetch_assoc($res_bids);

if ($row_bids && $row_bids['c'] > 0) {
    $_SESSION['errors'][] = "ไม่สามารถลบได้ เนื่องจากมีผู้ร่วมประมูลแล้ว";
    // หน้าแสดงประมูลใช้ชื่อ view_auction.php (ตัวเล็ก)
    header("Location: ../../page/view_auction.php?id=" . $auction_id);
    exit;
}

// ลบไฟล์รูป
$images = [];
if (!empty($data['Images_Path'])) {
    $decoded = json_decode($data['Images_Path'], true);
    if (is_array($decoded)) {
        $images = $decoded;
    }
}

foreach ($images as $img) {
    if (is_string($img)) {
        delete_uploaded_image($img);
    }
}

// ลบข้อมูลที่เกี่ยวข้อง
mysqli_query($conn, "DELETE FROM auction_winners WHERE Auction_ID = $auction_id");
mysqli_query($conn, "DELETE FROM bids            WHERE Auction_ID = $auction_id");
mysqli_query($conn, "DELETE FROM auctions        WHERE Auction_ID = $auction_id");

// เสร็จแล้วเด้งกลับหน้าโปรไฟล์
header("Location: ../../page/profile.php");
exit;
