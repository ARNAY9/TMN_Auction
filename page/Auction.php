<?php
// page/Auction.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// base URL ของเว็บ (ตอนนี้โปรเจกต์อยู่ที่ root htdocs)
$base = '';

// เชื่อม DB + session
include __DIR__ . "/../server/server.php";

// ------- รับค่าค้นหา / filter จาก GET -------
$keyword       = isset($_GET['q']) ? trim($_GET['q']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : ''; // open / scheduled / closed / ''

// ------- Query (ดึงจาก DB แค่ตาม keyword) -------
$where = "WHERE 1 ";

if ($keyword !== '') {
    $safe_keyword = mysqli_real_escape_string($conn, $keyword);
    // ให้ค้นจากชื่อ, รายละเอียด และหมวดหมู่
    $where .= "
        AND (
            Item_Name    LIKE '%$safe_keyword%' 
            OR Description LIKE '%$safe_keyword%' 
            OR Category    LIKE '%$safe_keyword%'
        )
    ";
}


$sql = "SELECT * FROM auctions $where ORDER BY Auction_ID DESC";
$result = mysqli_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auctions</title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head>

<body>

    <?php include __DIR__ . '/../server/DB/header.php'; ?>

    <section class="auctions">
        <div class="container">

            <!-- แถบค้นหา -->
            <form class="nav-search" method="get">
                <input type="search" name="q" placeholder="ค้นหาสินค้า..." value="<?= htmlspecialchars($keyword) ?>">
                <select class="Status" name="status">
                    <option value="">สถานะทั้งหมด</option>
                    <option value="open"      <?= $status_filter === 'open' ? 'selected' : '' ?>>กำลังเปิด</option>
                    <option value="scheduled" <?= $status_filter === 'scheduled' ? 'selected' : '' ?>>ยังไม่เริ่ม</option>
                    <option value="closed"    <?= $status_filter === 'closed' ? 'selected' : '' ?>>ปิดแล้ว</option>
                </select>
                <button class="btn-search" type="submit">ค้นหา</button>
            </form>

            <div class="list-auction">
                <?php if ($result && mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php
                        // ---------------- รูปภาพ ----------------
                        // โปรเจกต์อยู่ root → ใช้ /assets/... ได้เลย
                        $thumb = $base . "/assets/img/placeholder.png";

                        // คอลัมน์รูปใน DB: Images_Path (TEXT เก็บ JSON หรือ path)
                        if (!empty($row['Images_Path'])) {
                            $decoded = json_decode($row['Images_Path'], true);
                            if (is_array($decoded) && isset($decoded[0])) {
                                $firstPath = $decoded[0]; // เช่น assets/uploads/xxx.jpg
                                $thumb = $base . "/" . ltrim($firstPath, '/');
                            } else {
                                // ถ้าเก็บเป็น path เดี่ยว (ไม่ใช่ JSON) จะใช้แบบนี้แทนก็ได้
                                // $thumb = $base . "/" . ltrim($row['Images_Path'], '/');
                            }
                        }

                        // ----------------- เวลาเริ่ม-ปิดประมูล -----------------
                        $start_time = $row['Start_Time'];   // TIME หรือ DATETIME ตาม schema
                        $end_time   = $row['End_Time'];

                        $start_ts = strtotime($start_time); // sec
                        $end_ts   = strtotime($end_time);   // sec
                        $now      = time();

                        // กันกรณีเวลาเพี้ยน / แปลงไม่ได้ → ถือว่าปิดแล้ว
                        if (!$start_ts || !$end_ts) {
                            $status_text = "ปิดแล้ว";
                            $badge_class = "badge badge-closed";
                            $timer_mode  = "closed";
                            $start_ms    = null;
                            $end_ms      = null;
                        } else {
                            $start_ms = $start_ts * 1000;   // ms
                            $end_ms   = $end_ts * 1000;     // ms
                
                            // ---------------- คำนวณสถานะจากเวลา ----------------
                            if ($now < $start_ts) {
                                $status_text = "ยังไม่เริ่ม";
                                $badge_class = "badge badge-scheduled";
                                $timer_mode  = "scheduled";    // ใช้ data-start
                            } elseif ($now >= $end_ts) {
                                $status_text = "ปิดแล้ว";
                                $badge_class = "badge badge-closed";
                                $timer_mode  = "closed";       // 00:00:00
                            } else {
                                $status_text = "กำลังเปิด";
                                $badge_class = "badge badge-open";
                                $timer_mode  = "open";         // ใช้ data-end
                            }
                        }

                        // ถ้ามีเลือก filter สถานะไว้ ให้กรองที่นี่
                        if ($status_filter !== '' && $status_filter !== $timer_mode) {
                            continue;
                        }

                        // ---------- ราคาปัจจุบัน / ราคาจบ ----------
                        $auctionId     = (int) $row['Auction_ID'];
                        $start_price   = (float) $row['Start_Price'];
                        $bid_step_val  = (float) $row['Bid_Step'];
                        $current_price = $start_price;
                        $winner        = null;

                        // ถ้าเปิดอยู่ → หาราคาปัจจุบันจาก MAX(Bid_Amount)
                        if ($timer_mode === 'open') {
                            $sql_top = "
                                SELECT MAX(Bid_Amount) AS max_bid
                                FROM bids
                                WHERE Auction_ID = $auctionId
                            ";
                            $res_top = mysqli_query($conn, $sql_top);
                            if ($res_top && $row_top = mysqli_fetch_assoc($res_top)) {
                                if (!is_null($row_top['max_bid'])) {
                                    $current_price = (float) $row_top['max_bid'];
                                }
                            }
                        }

                        // ถ้าปิดแล้ว → เช็คว่ามีผู้ชนะไหม
                        if ($timer_mode === 'closed') {
                            $sql_w = "
                                SELECT UserName, Price
                                FROM auction_winners
                                WHERE Auction_ID = $auctionId
                                LIMIT 1
                            ";
                            $res_w = mysqli_query($conn, $sql_w);
                            if ($res_w) {
                                $winner = mysqli_fetch_assoc($res_w);
                            }
                        }

                        $viewUrl = "view_auction.php?id=" . $auctionId;
                        ?>

                        <a class="items-auction items-auction-<?= $timer_mode ?>"
                           data-status="<?= $timer_mode ?>"
                           href="<?= $viewUrl ?>">

                            <div class="auction-img">
                                <img src="<?= htmlspecialchars($thumb) ?>" alt="รูปสินค้า">
                            </div>

                            <div class="auction-grid">
                                <h3><?= htmlspecialchars($row['Item_Name']) ?></h3>
                                <p class="description-max">
                                    <?= nl2br(htmlspecialchars($row['Description'])) ?>
                                </p>
                                <p class="muted">
                                    หมวดหมู่ : <?= htmlspecialchars($row['Category']) ?> /
                                    สภาพ : <?= htmlspecialchars($row['Item_Condition']) ?>
                                </p>
                            </div>

                            <div class="auction-grid auction-meta">
                                <div class="row">
                                    <span class="<?= $badge_class ?>"><?= $status_text ?></span>

                                    <?php if ($timer_mode === 'closed'): ?>
                                        <!-- ปิดแล้ว ไม่ต้องแสดง timer -->
                                    <?php elseif ($timer_mode === 'open'): ?>
                                        <span class="timer"
                                              data-end="<?= $end_ms ?>"
                                              data-start="<?= $start_ms ?>">
                                            00:00:00
                                        </span>
                                    <?php elseif ($timer_mode === 'scheduled'): ?>
                                        <span class="timer"
                                              data-start="<?= $start_ms ?>"
                                              data-end="<?= $end_ms ?>">
                                        </span>
                                    <?php else: ?>
                                        <!-- fallback กันพลาด -->
                                        <span class="timer">00:00:00</span>
                                    <?php endif; ?>
                                </div>

                                <!-- แถวราคา ตามสถานะ -->
                                <div class="row">
                                    <?php if ($timer_mode === 'scheduled'): ?>
                                        <span class="muted">ราคาเริ่มต้น</span>
                                        <span class="price">
                                            ฿<?= number_format($start_price, 0) ?>
                                        </span>

                                    <?php elseif ($timer_mode === 'open'): ?>
                                        <span class="muted">ราคาปัจจุบัน</span>
                                        <span class="price">
                                            ฿<?= number_format($current_price, 0) ?>
                                        </span>

                                    <?php else: // closed ?>
                                        <?php if ($winner): ?>
                                            <span class="muted">ราคาจบที่</span>
                                            <span class="price">
                                                ฿<?= number_format((float) $winner['Price'], 0) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="muted">
                                                การประมูลนี้สิ้นสุดลงโดยไม่มีผู้ชนะ
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <!-- ผู้ชนะ -->
                                <?php if ($winner): ?>
                                    <div class="row">
                                        <span class="muted">ผู้ชนะ</span>
                                        <span class="ok"><?= htmlspecialchars($winner['UserName']) ?></span>
                                    </div>
                                <?php endif; ?>

                                <!-- บิดขั้นต่ำ (แสดงทุกสถานะได้) -->
                                <div class="row">
                                    <span class="muted">บิดขั้นต่ำ</span>
                                    <span class="price">
                                        ฿<?= number_format($bid_step_val, 0) ?>
                                    </span>
                                </div>

                                <!-- ซื้อทันที -->
                                <?php if (!empty($row['Buy_Now_Price']) && $timer_mode !== 'closed'): ?>
                                    <div class="row">
                                        <span class="muted">ซื้อทันที</span>
                                        <span class="ok">
                                            ฿<?= number_format((float) $row['Buy_Now_Price'], 0) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endwhile; ?>

                <?php else: ?>
                    <p class="muted" style="margin:20px;">
                        ยังไม่มีรายการประมูล หรือไม่พบรายการที่ตรงกับการค้นหา
                    </p>
                <?php endif; ?>

            </div>
        </div>
    </section>

    <script>
        function updateTimers() {
            const now = Date.now();

            document.querySelectorAll('.timer').forEach(timer => {
                const start = timer.dataset.start ? parseInt(timer.dataset.start, 10) : null;
                const end   = timer.dataset.end   ? parseInt(timer.dataset.end, 10)   : null;

                const badge = timer.parentElement.querySelector('.badge');

                // ถ้ามี start และตอนนี้ยังไม่ถึง → scheduled
                if (start && now < start) {
                    let diff     = start - now;
                    const totalSec = Math.floor(diff / 1000);
                    const h        = Math.floor(totalSec / 3600);
                    const m        = Math.floor((totalSec % 3600) / 60);
                    const s        = totalSec % 60;

                    if (h > 0) {
                        timer.textContent = `เริ่มใน ${h} ชม. ${m} นาที`;
                    } else {
                        timer.textContent = `เริ่มใน ${m} นาที ${s} วินาที`;
                    }

                    if (badge) {
                        badge.textContent = 'ยังไม่เริ่ม';
                        badge.classList.remove('badge-open', 'badge-closed');
                        badge.classList.add('badge-scheduled');
                    }
                    return;
                }

                // เลยเวลาเริ่มแล้ว แต่ยังไม่ถึง end → open
                if (end && now < end) {
                    let diff     = end - now;
                    const totalSec = Math.floor(diff / 1000);
                    const h        = String(Math.floor(totalSec / 3600)).padStart(2, '0');
                    const m        = String(Math.floor((totalSec % 3600) / 60)).padStart(2, '0');
                    const s        = String(totalSec % 60).padStart(2, '0');
                    timer.textContent = `${h}:${m}:${s}`;

                    if (badge) {
                        badge.textContent = 'กำลังเปิด';
                        badge.classList.remove('badge-scheduled', 'badge-closed');
                        badge.classList.add('badge-open');
                    }
                    return;
                }

                // ถ้าเลย end แล้ว → closed
                if (end && now >= end) {
                    timer.textContent = "00:00:00";
                    if (badge) {
                        badge.textContent = 'ปิดแล้ว';
                        badge.classList.remove('badge-open', 'badge-scheduled');
                        badge.classList.add('badge-closed');
                    }
                    return;
                }

                // เผื่อกรณีไม่ได้ set start/end
                if (!timer.textContent.trim()) {
                    timer.textContent = "00:00:00";
                }
            });
        }

        updateTimers();
        setInterval(updateTimers, 1000);
    </script>
</body>

</html>
