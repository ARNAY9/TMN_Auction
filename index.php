<?php

// เชื่อม DB + session
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include __DIR__ . "/server/server.php";

if (isset($_GET['logout'])) {
    session_destroy();
    unset($_SESSION['username']);
    header("Location: index.php");
    exit;
}

// ดึงรายการล่าสุดมาโชว์ 9 รายการ
$sql_latest = "
    SELECT 
        A.*,
        -- bid สูงสุดในแต่ละ auction
        (SELECT MAX(B.Bid_Amount)
         FROM bids B
         WHERE B.Auction_ID = A.Auction_ID) AS MaxBid,
        -- ราคาจบจาก auction_winners (buy now / ปิดประมูลแล้ว)
        (SELECT W.Price
         FROM auction_winners W
         WHERE W.Auction_ID = A.Auction_ID
         LIMIT 1) AS WinnerPrice
    FROM auctions A
    ORDER BY A.Auction_ID DESC
    LIMIT 9
";
$res_latest = mysqli_query($conn, $sql_latest);

if (!$res_latest) {
    die("SQL error: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AuctionTNM</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>

    <?php include __DIR__ . '/server/DB/header.php'; ?>

    <section class="main">
        <div class="container">
            <div class="show-1">
                <h1>เว็บประมูลแบบเบา ๆ แต่ครบ!</h1>
                <p>บิดง่าย นับถอยหลังเรียลไทม์ กันสไนป์ มีตัวอย่างพร้อมเล่น</p>
                <div class="show-1-action">
                    <a href="/page/Auction.php" class="btn-view-all">ดูรายการทั้งหมด</a>
                    <a href="/page/New-Auction.php" class="btn-auction">สร้างประมูล</a>
                </div>
            </div>
            <h2>มาใหม่</h2>
            <section class="items">
                <div class="items-listed">
                    <?php if ($res_latest && mysqli_num_rows($res_latest) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($res_latest)): ?>
                            <?php
                            // ---------------- รูปภาพ ----------------
                            $thumb = "/assets/img/placeholder.png";

                            // ใช้ชื่อคอลัมน์ Images_Path ตามที่สร้างใน DB
                            if (!empty($row['Images_Path'])) {
                                $decoded = json_decode($row['Images_Path'], true);
                                if (is_array($decoded) && isset($decoded[0])) {
                                    // เช่น assets/uploads/xxx.jpg
                                    $thumb = "/" . ltrim($decoded[0], '/');
                                } else {
                                    // ถ้าเก็บเป็น path ตรง ๆ เดี่ยว ๆ
                                    // $thumb = $base . "/" . ltrim($row['Images_Path'], '/');
                                }
                            }

                            // ---------------- ราคา / ผู้ชนะ / บิดสูงสุด ----------------
                            $start_price  = (float)$row['Start_Price'];
                            $max_bid      = isset($row['MaxBid']) && $row['MaxBid'] !== null ? (float)$row['MaxBid'] : null;
                            $winner_price = isset($row['WinnerPrice']) && $row['WinnerPrice'] !== null ? (float)$row['WinnerPrice'] : null;
                            $hasWinner    = $winner_price !== null && $winner_price !== '';

                            // ---------------- เวลาเริ่ม-ปิดประมูล ----------------
                            $start_time = $row['Start_Time'];   // DATETIME
                            $end_time   = $row['End_Time'];

                            $start_ts = strtotime($start_time);
                            $end_ts   = strtotime($end_time);
                            $now      = time();

                            // ถ้าเวลาหรือ format เพี้ยน → treat เป็นปิดแล้ว
                            if (!$start_ts || !$end_ts) {
                                $status_text = "ปิดแล้ว";
                                $badge_class = "badge badge-closed";
                                $timer_mode  = "closed";
                                $start_ms    = $end_ms = null;
                            } else {

                                $start_ms = $start_ts * 1000;
                                $end_ms   = $end_ts * 1000;

                                // ถ้ามีผู้ชนะแล้ว → ถือว่าปิดแล้วทันที (รวมเคสซื้อทันที)
                                if ($hasWinner) {
                                    $status_text = "ปิดแล้ว";
                                    $badge_class = "badge badge-closed";
                                    $timer_mode  = "closed";
                                } else {
                                    // ยังไม่มีผู้ชนะ → ดูจากเวลา
                                    if ($now < $start_ts) {
                                        $status_text = "ยังไม่เริ่ม";
                                        $badge_class = "badge badge-scheduled";
                                        $timer_mode  = "scheduled";   // ใช้ data-start
                                    } elseif ($now >= $end_ts) {
                                        $status_text = "ปิดแล้ว";
                                        $badge_class = "badge badge-closed";
                                        $timer_mode  = "closed";      // 00:00:00
                                    } else {
                                        $status_text = "กำลังเปิด";
                                        $badge_class = "badge badge-open";
                                        $timer_mode  = "open";        // ใช้ data-end
                                    }
                                }
                            }

                            // PK ใน DB คือ Auction_ID (ไม่ใช่ id)
                            $viewUrl = "/page/view_auction.php?id=" . $row['Auction_ID'];
                            ?>
                            <div class="card" onclick="location.href='<?= $viewUrl ?>';">
                                <img src="<?= htmlspecialchars($thumb) ?>" alt="สินค้า">
                                <div class="p">
                                    <h3>
                                        <a href="<?= $viewUrl ?>">
                                            <?= htmlspecialchars($row['Item_Name']) ?>
                                        </a>
                                    </h3>
                                    <div class="row">
                                        <span class="<?= $badge_class ?>"><?= $status_text ?></span>

                                        <?php if ($timer_mode === 'closed'): ?>
                                            <!-- <span class="timer">00:00:00</span> -->
                                        <?php elseif ($timer_mode === 'open'): ?>
                                            <span class="timer" data-end="<?= $end_ms ?>">00:00:00</span>
                                        <?php elseif ($timer_mode === 'scheduled'): ?>
                                            <span class="timer" data-start="<?= $start_ms ?>"></span>
                                        <?php else: ?>
                                            <!-- fallback เผื่อค่าแปลก ๆ -->
                                            <span class="timer">00:00:00</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="row">
                                        <?php if ($timer_mode === 'closed' && !$hasWinner): ?>
                                            <!-- เคส: จบประมูลแล้ว และไม่มีผู้ชนะ -->
                                            <span class="muted">
                                                การประมูลนี้สิ้นสุดลงโดยไม่มีผู้ชนะ
                                            </span>
                                        <?php else: ?>
                                            <?php
                                            // คำนวณราคาที่ต้องแสดงตามสถานะ
                                            if ($timer_mode === 'closed') {
                                                $label = "ราคาจบที่ ";
                                                if ($winner_price !== null) {
                                                    $display_price = $winner_price;
                                                } elseif ($max_bid !== null) {
                                                    $display_price = $max_bid;
                                                } else {
                                                    $display_price = $start_price;
                                                }
                                            } elseif ($timer_mode === 'open') {
                                                $label = "ราคา ณ ตอนนี้ ";
                                                if ($max_bid !== null) {
                                                    $display_price = $max_bid;
                                                } else {
                                                    $display_price = $start_price;
                                                }
                                            } else {
                                                $label = "ราคาเริ่มต้นที่ ";
                                                $display_price = $start_price;
                                            }
                                            ?>
                                            <span class="muted"><?= $label ?></span>
                                            <span class="price">฿<?= number_format($display_price, 0) ?></span>
                                        <?php endif; ?>
                                    </div>

                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="muted">ยังไม่มีสินค้า</p>
                    <?php endif; ?>

                </div>
            </section>
        </div>
    </section>

    <script>
        function updateTimers() {
            const now = Date.now();

            document.querySelectorAll('.timer').forEach(timer => {
                const end   = timer.dataset.end   ? parseInt(timer.dataset.end, 10)   : null;
                const start = timer.dataset.start ? parseInt(timer.dataset.start, 10) : null;

                // ยังไม่เริ่ม → ใช้ data-start
                if (start && !end) {
                    let diff = start - now;

                    if (diff <= 0) {
                        timer.textContent = "กำลังเปิด";
                        return;
                    }

                    const totalSec = Math.floor(diff / 1000);
                    const h = Math.floor(totalSec / 3600);
                    const m = Math.floor((totalSec % 3600) / 60);
                    const s = totalSec % 60;

                    if (h > 0) {
                        timer.textContent = `เริ่มใน ${h} ชม. ${m} นาที`;
                    } else {
                        timer.textContent = `เริ่มใน ${m} นาที ${s} วินาที`;
                    }
                    return;
                }

                // เปิดอยู่ → ใช้ data-end
                if (end) {
                    let diff = end - now;
                    if (diff <= 0) {
                        timer.textContent = "00:00:00";
                        return;
                    }

                    const totalSec = Math.floor(diff / 1000);
                    const h = String(Math.floor(totalSec / 3600)).padStart(2, '0');
                    const m = String(Math.floor((totalSec % 3600) / 60)).padStart(2, '0');
                    const s = String(totalSec % 60).padStart(2, '0');
                    timer.textContent = `${h}:${m}:${s}`;
                    return;
                }

                // กันพลาด
                if (!start && !end && !timer.textContent.trim()) {
                    timer.textContent = "00:00:00";
                }
            });
        }

        updateTimers();
        setInterval(updateTimers, 1000);
    </script>

</body>

</html>
