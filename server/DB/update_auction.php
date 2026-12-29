<?php
// server/DB/update_auction.php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server.php");
include_once __DIR__ . "/image_helper.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /index.php");
    exit;
}

if (!isset($_SESSION['username'])) {
    header("Location: /page/Login.php");
    exit;
}

$errors = [];

// ---------------- รับ auction_id ----------------
$auction_id = isset($_POST['auction_id']) ? intval($_POST['auction_id']) : 0;
if ($auction_id <= 0) {
    $errors[] = "ข้อมูลประมูลไม่ถูกต้อง";
}

// ---------------- ดึงของเดิมมาเช็ค owner + เวลา ----------------
if (empty($errors)) {
    $sql = "SELECT * FROM auctions WHERE Auction_ID = $auction_id LIMIT 1";
    $res = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($res);

    if (!$data) {
        $errors[] = "ไม่พบข้อมูลประมูล";
    } else {
        // ต้องเป็นเจ้าของ
        if ($_SESSION['username'] !== $data['Created_BY']) {
            $errors[] = "คุณไม่มีสิทธิ์แก้ไขประมูลนี้";
        }

        // แก้ไขได้เฉพาะก่อนเวลาเริ่มเดิม
        $start_ts_old = strtotime($data['Start_Time']);
        $now          = time();
        if ($start_ts_old && $now >= $start_ts_old) {
            $errors[] = "ประมูลนี้เริ่มไปแล้ว ไม่สามารถแก้ไขได้";
        }
    }
}

// ---------------- รับค่าจากฟอร์ม + validate ----------------
if (empty($errors)) {

    $item_name      = mysqli_real_escape_string($conn, trim($_POST['item_name'] ?? ''));
    $description    = mysqli_real_escape_string($conn, trim($_POST['description'] ?? ''));
    $category_input = $_POST['category'] ?? '';
    $custom_cat     = trim($_POST['custom_category'] ?? '');
    $item_condition = mysqli_real_escape_string($conn, $_POST['item_condition'] ?? '');

    $start_price        = isset($_POST['start_price'])        ? (float)$_POST['start_price']        : 0;
    $bid_step           = isset($_POST['bid_step'])           ? (float)$_POST['bid_step']           : 0;
    $buy_now_price_raw  = $_POST['buy_now_price']  ?? '';
    $reserve_price_raw  = $_POST['reserve_price']  ?? '';
    $anti_snipe_minutes = isset($_POST['anti_snipe_minutes']) ? (int)$_POST['anti_snipe_minutes']   : 0;

    $start_day  = $_POST['start_day']  ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_day    = $_POST['end_day']    ?? '';
    $end_time   = $_POST['end_time']   ?? '';

    // หมวดหมู่ต้องเลือกอย่างน้อยหนึ่งค่า
    if ($category_input === '') {
        $errors[] = "กรุณาเลือกหมวดหมู่สินค้า";
    }

    // หมวดหมู่: ถ้า other → ใช้ custom_category
    $category = mysqli_real_escape_string($conn, $category_input);
    if ($category === 'other') {
        if ($custom_cat === '') {
            $errors[] = "กรุณาระบุหมวดหมู่สินค้า";
        } else {
            $category = mysqli_real_escape_string($conn, $custom_cat);
        }
    }

    if ($item_name === '') {
        $errors[] = "กรุณากรอกชื่อสินค้า";
    }
    if ($start_price <= 0) {
        $errors[] = "ราคาเริ่มต้นต้องมากกว่า 0";
    }
    if ($bid_step <= 0) {
        $errors[] = "บิดขั้นต่ำต้องมากกว่า 0";
    }
    if ($start_day === '' || $start_time === '' || $end_day === '' || $end_time === '') {
        $errors[] = "กรุณากรอกวันและเวลาประมูลให้ครบถ้วน";
    }

    // รวมวัน+เวลา แล้วเช็ก
    if (empty($errors)) {
        // ฟอร์แมตจากฟอร์ม: start_time / end_time เป็น HH:MM
        $start_at_raw = $start_day . ' ' . $start_time;
        $end_at_raw   = $end_day   . ' ' . $end_time;

        $start_ts_new = strtotime($start_at_raw);
        $end_ts_new   = strtotime($end_at_raw);

        if (!$start_ts_new || !$end_ts_new) {
            $errors[] = "รูปแบบวัน/เวลาไม่ถูกต้อง";
        } elseif ($end_ts_new <= $start_ts_new) {
            $errors[] = "วันและเวลาสิ้นสุดต้องมากกว่าวันและเวลาเริ่ม";
        } else {
            // normalize ให้เป็น Y-m-d H:i:s ก่อนเก็บลง DB
            $start_at = date('Y-m-d H:i:s', $start_ts_new);
            $end_at   = date('Y-m-d H:i:s', $end_ts_new);
        }
    }

    // ตัวเลข optional: ซื้อทันที
    $buy_now_price = null;
    if ($buy_now_price_raw !== '') {
        $buy_now_price = (float)$buy_now_price_raw;
        if ($buy_now_price <= 0) {
            $errors[] = "ราคาซื้อทันทีต้องมากกว่า 0 หรือเว้นว่าง";
        }
    }

    // ตัวเลข optional: ราคาขั้นต่ำ
    $reserve_price = null;
    if ($reserve_price_raw !== '') {
        $reserve_price = (float)$reserve_price_raw;
        if ($reserve_price <= 0) {
            $errors[] = "ราคาขั้นต่ำต้องมากกว่า 0 หรือเว้นว่าง";
        }
    }

    // anti-snipe ห้ามติดลบ
    if ($anti_snipe_minutes < 0) {
        $errors[] = "ป้องกันการสไนป์ต้องไม่เป็นค่าติดลบ";
    }
}

// ================== จัดการรูปภาพ ==================
$final_images = [];

if (empty($errors)) {
    // 1) รูปเดิมที่ยังไม่ถูกติ๊กให้ลบ
    $existing_images = isset($_POST['existing_images']) && is_array($_POST['existing_images'])
        ? $_POST['existing_images']
        : [];

    $delete_images = isset($_POST['delete_images']) && is_array($_POST['delete_images'])
        ? $_POST['delete_images']
        : [];

    // รับเฉพาะรูปที่เป็นของประมูลนี้จริง ไม่เชื่อชื่อไฟล์ที่ส่งมาจากฟอร์ม
    $current_images = json_decode($data['Images_Path'] ?? '', true);
    $current_images = is_array($current_images) ? array_filter($current_images, 'is_string') : [];
    $existing_images = array_values(array_intersect($current_images, array_filter($existing_images, 'is_string')));
    $delete_images   = array_values(array_intersect($current_images, array_filter($delete_images, 'is_string')));

    foreach ($existing_images as $img) {
        if (!in_array($img, $delete_images, true)) {
            $final_images[] = $img;
        }
    }

    // 2) ลบไฟล์รูปที่ user เลือกลบจริง ๆ
    foreach ($delete_images as $del) {
        delete_uploaded_image($del);
    }

    // 3) อัปโหลดรูปใหม่
    if (!empty($_FILES['new_images']['name'][0])) {
        $uploadDir       = "../../assets/uploads/";
        $uploadUrlPrefix = "assets/uploads/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $files     = $_FILES['new_images'];
        $fileCount = count($files['name']);

        for ($i = 0; $i < $fileCount; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            $tmp_name = $files['tmp_name'][$i];
            $name     = basename($files['name'][$i]);

            $ext = safe_image_ext($tmp_name, $name);
            if ($ext === null) {
                continue;
            }

            $newName = uniqid("auc_", true) . "." . $ext;
            $dest    = $uploadDir . $newName;

            if (move_uploaded_file($tmp_name, $dest)) {
                $final_images[] = $uploadUrlPrefix . $newName;
            }
        }
    }

    // จำกัดไม่เกิน 15 รูป
    if (count($final_images) > 15) {
        $errors[] = "รูปภาพทั้งหมดต้องไม่เกิน 15 รูป";
    }

    // ต้องมีอย่างน้อย 1 รูป
    if (count($final_images) === 0) {
        $errors[] = "กรุณาเพิ่มรูปสินค้าอย่างน้อย 1 รูป";
    }
}

// ---------------- ถ้ามี error → ย้อนกลับหน้าแก้ไข ----------------
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: /page/Edit_Auction.php?id=" . $auction_id);
    exit;
}

// ---------------- เตรียมค่า NULL / ตัวเลข ----------------
$buy_now_sql = ($buy_now_price !== null) ? $buy_now_price : "NULL";
$reserve_sql = ($reserve_price !== null) ? $reserve_price : "NULL";

// encode รูป
$images_json = mysqli_real_escape_string($conn, json_encode(array_values($final_images)));

// ---------------- UPDATE ลง DB ----------------
$sql_update = "
    UPDATE auctions
    SET 
        Item_Name          = '$item_name',
        Description        = '$description',
        Category           = '$category',
        Item_Condition     = '$item_condition',
        Start_Price        = $start_price,
        Bid_Step           = $bid_step,
        Buy_Now_Price      = $buy_now_sql,
        Reserve_Price      = $reserve_sql,
        Start_Time         = '$start_at',
        End_Time           = '$end_at',
        Anti_Snipe_Minutes = $anti_snipe_minutes,
        Images_Path        = '$images_json'
    WHERE Auction_ID = $auction_id
";

if (!mysqli_query($conn, $sql_update)) {
    $_SESSION['errors'] = ["ไม่สามารถบันทึกการแก้ไขได้: " . mysqli_error($conn)];
    header("Location: /page/Edit_Auction.php?id=" . $auction_id);
    exit;
}

// สำเร็จ → เด้งไปหน้า View
header("Location: /page/view_auction.php?id=" . $auction_id);
exit;
