<?php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server.php");
include_once __DIR__ . "/notifications_helper.php";
include_once __DIR__ . "/image_helper.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ผู้สร้าง (ให้แน่ใจว่าใน server.php มี session_start() แล้วนะ)
    if (!isset($_SESSION['username'])) {
        header("Location: /page/Login.php");
        exit;
    }

    $created_by = mysqli_real_escape_string($conn, $_SESSION['username']);

    // ---------- รับค่าจากฟอร์ม ----------
    $item_name          = mysqli_real_escape_string($conn, $_POST['item_name']);
    $description        = mysqli_real_escape_string($conn, $_POST['description']);
    $category           = mysqli_real_escape_string($conn, $_POST['category']);
    $item_condition     = mysqli_real_escape_string($conn, $_POST['item_condition']);
    $start_price        = (float) $_POST['start_price'];
    $bid_step           = (float) $_POST['bid_step'];
    $buy_now_price      = $_POST['buy_now_price']      !== '' ? (float) $_POST['buy_now_price']      : null;
    $reserve_price      = $_POST['reserve_price']      !== '' ? (float) $_POST['reserve_price']      : null;
    $anti_snipe_minutes = $_POST['anti_snipe_minutes'] !== '' ? (int)   $_POST['anti_snipe_minutes'] : 0;

    // รวมวัน+เวลา จากฟอร์ม
    $start_datetime_str = $_POST['start_day'] . ' ' . $_POST['start_time']; // 2025-11-25 10:00
    $end_datetime_str   = $_POST['end_day']   . ' ' . $_POST['end_time'];   // 2025-11-25 12:00

    $start_ts = strtotime($start_datetime_str);
    $end_ts   = strtotime($end_datetime_str);

    // ------- จัดการหมวดหมู่ other -------
    if ($category === 'other') {
        if (!empty($_POST['custom_category'])) {
            $category = mysqli_real_escape_string($conn, $_POST['custom_category']);
        } else {
            $_SESSION['errors'] = ["กรุณาระบุหมวดหมู่สินค้า"];
            header("Location: ../../page/New-Auction.php");
            exit;
        }
    }

    // ถ้าแปลงไม่ได้ / หรือ end <= start → ให้แจ้งเตือนและส่งกลับหน้าเดิม
    if (!$start_ts || !$end_ts || $end_ts <= $start_ts) {
        $_SESSION['errors'] = ["กรุณาเลือกวันและเวลา 'สิ้นสุด' ให้ช้ากว่า 'เริ่ม'"];
        header("Location: ../../page/New-Auction.php");
        exit;
    }

    // อย่างน้อย 1 นาที
    $diff_sec = $end_ts - $start_ts;
    if ($diff_sec < 60) {
        $_SESSION['errors'] = ["ระยะเวลาเริ่ม–สิ้นสุด ต้องห่างกันอย่างน้อย 1 นาที"];
        header("Location: ../../page/New-Auction.php");
        exit;
    }

    // แปลงเป็น datetime string สำหรับเก็บลง DB
    $start_time = date('Y-m-d H:i:s', $start_ts);
    $end_time   = date('Y-m-d H:i:s', $end_ts);

    // ---------- อัปโหลดหลายรูป ----------
    $image_paths = [];

    if (!empty($_FILES['images']['name'][0])) {
        $total_files = count($_FILES['images']['name']);

        if ($total_files > 15) {
            $_SESSION['errors'] = ["อัปโหลดได้ไม่เกิน 15 รูป"];
            header("Location: ../../page/New-Auction.php");
            exit;
        }

        // ตรวจทุกไฟล์ให้ผ่านก่อน แล้วค่อยบันทึก
        $image_exts = [];
        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            $ext = safe_image_ext($_FILES['images']['tmp_name'][$i], $_FILES['images']['name'][$i]);
            if ($ext === null) {
                $_SESSION['errors'] = ["อัปโหลดได้เฉพาะไฟล์รูปภาพ (jpg, jpeg, png, gif, webp, avif)"];
                header("Location: ../../page/New-Auction.php");
                exit;
            }
            $image_exts[$i] = $ext;
        }

        $upload_dir = '../../assets/uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        foreach ($image_exts as $i => $ext) {
            $tmp_name = $_FILES['images']['tmp_name'][$i];

            // ตั้งชื่อใหม่เสมอ ไม่ใช้ชื่อไฟล์จากผู้ใช้
            $filename = uniqid('auc_', true) . '.' . $ext;
            $target   = $upload_dir . $filename;

            if (move_uploaded_file($tmp_name, $target)) {
                // เก็บเป็น path relative: assets/uploads/...
                $image_paths[] = 'assets/uploads/' . $filename;
            }
        }
    }

    $images_json = mysqli_real_escape_string($conn, json_encode($image_paths));

    // เตรียมค่า NULL / ตัวเลขสำหรับ SQL
    $buy_now_sql = is_null($buy_now_price) ? "NULL" : $buy_now_price;
    $reserve_sql = is_null($reserve_price) ? "NULL" : $reserve_price;

    // ---------- INSERT ลงตาราง Auctions ----------
    $sql = "
        INSERT INTO auctions (
            Item_Name, Description, Category, Item_Condition,
            Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price,
            Start_Time, End_Time, Anti_Snipe_Minutes,
            Images_Path, Created_BY
        ) VALUES (
            '$item_name', '$description', '$category', '$item_condition',
            $start_price, $bid_step, $buy_now_sql, $reserve_sql,
            '$start_time', '$end_time', $anti_snipe_minutes,
            '$images_json', '$created_by'
        )
    ";

    if (mysqli_query($conn, $sql)) {
        // id ประมูลที่เพิ่งสร้าง
        $auction_id = mysqli_insert_id($conn);

        // ลิงก์ไปหน้าดูประมูล (ใช้ path แบบ absolute จาก root)
        $viewLink = "/page/view_auction.php?id=" . $auction_id;

        if (function_exists('add_notification')) {
            add_notification(
                $conn,
                $created_by,
                'สร้างประมูลสินค้า "' . $_POST['item_name'] . '" สำเร็จ',
                $viewLink
            );
        }

        header("Location: ../../page/Auction.php");
        exit;
    } else {
        echo "เกิดข้อผิดพลาด: " . mysqli_error($conn);
    }

} else {
    header("Location: ../../page/New-Auction.php");
    exit;
}
