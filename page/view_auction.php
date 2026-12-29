<?php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server/server.php");
include("../server/DB/notifications_helper.php");

if (!isset($_GET['id'])) {
    die("ไม่พบสินค้า");
}

$id = intval($_GET['id']);

// ดึงข้อมูลสินค้า 1 ชิ้น จากตาราง Auctions
$sql = "SELECT * FROM auctions WHERE Auction_ID = $id LIMIT 1";
$res = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($res);

if (!$data) {
    die("ไม่พบสินค้า");
}

function refund_user_wallet(mysqli $conn, string $username, float $amount): void
{
    if ($amount <= 0)
        return;

    $sql = "UPDATE users SET Wallet = Wallet + ? WHERE UserName = ?";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt)
        return;

    mysqli_stmt_bind_param($stmt, "ds", $amount, $username);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // ถ้ามีตาราง Log/Wallet_History ให้ insert ตรงนี้เพิ่มได้
}

// ----------------- เวลาเริ่ม-ปิดประมูล -----------------
$start_time = $data['Start_Time'];   // DATETIME/TIME ตาม DB
$end_time = $data['End_Time'];     // DATETIME/TIME

$start_ts = strtotime($start_time);  // sec หรือ false ถ้าแปลงไม่ได้
$end_ts = strtotime($end_time);    // sec หรือ false ถ้าแปลงไม่ได้
$now = time();

// ms สำหรับส่งให้ JS timer (ถ้าเวลาโอเค)
if ($start_ts && $end_ts) {
    $start_ms = $start_ts * 1000;
    $end_ms = $end_ts * 1000;
} else {
    $start_ms = null;
    $end_ms = null;
}

// ----------------- ดึงผู้ชนะ (ถ้ามีอยู่แล้ว) -----------------
$sql_winner = "SELECT * FROM auction_winners WHERE Auction_ID = $id LIMIT 1";
$res_winner = mysqli_query($conn, $sql_winner);
$data_winner = mysqli_fetch_assoc($res_winner);

// flag ใช้เช็คเวลาแสดงผลตอนปิดประมูล
$noWinner = false;

// ----------------- ถ้าเวลาหมดแล้วยังไม่มีผู้ชนะ → สรุปผู้ชนะจาก Bids -----------------
if ($end_ts && $now >= $end_ts && !$data_winner && (int) $data['Result_Processed'] === 0) {

    // ดึงบิดที่สูงสุด
    $sql_top = "
        SELECT 
            bids.*
        FROM bids
        WHERE Auction_ID = $id
        ORDER BY Bid_Amount DESC, Created_at ASC, Bids_ID ASC
        LIMIT 1
    ";
    $res_top = mysqli_query($conn, $sql_top);
    $topBid = mysqli_fetch_assoc($res_top);

    $reserve_price = isset($data['Reserve_Price']) && $data['Reserve_Price'] !== null
        ? (float) $data['Reserve_Price']
        : 0.0;

    $itemName = $data['Item_Name'];

    if (!$topBid) {
        // ---------------------------
        // เคส 1: ไม่มีใครบิดเลย
        // ---------------------------
        // ไม่มี Auction_Winners, ไม่มีใครเสียเงิน
        $noWinner = true;

    } else {
        // มีคนบิด อย่างน้อย 1 คน
        $topUser = $topBid['UserName'];      // ตัวที่ใช้แจ้งเตือน / คืนเงิน
        $topAmount = (float) $topBid['Bid_Amount'];

        // ---------------------------
        // เคส 2: มีบิด แต่ไม่ถึงราคาขั้นต่ำ
        // ---------------------------
        if ($reserve_price > 0 && $topAmount < $reserve_price) {

            // ถือว่าไม่มีผู้ชนะ → คืนเงินให้คนที่บิดสูงสุดด้วย
            refund_user_wallet($conn, $topUser, $topAmount);

            $noWinner = true;

            // ถ้ามีระบบแจ้งเตือน
            if (function_exists('add_notification')) {
                $viewLink = "./page/view_auction.php?id=" . $id;

                add_notification(
                    $conn,
                    $topUser,
                    'การประมูล "' . $itemName . '" สิ้นสุดลง แต่ราคาสูงสุดยังไม่ถึงราคาขั้นต่ำ ระบบได้คืนเงินให้คุณแล้ว',
                    $viewLink
                );

                // แจ้งเตือนเจ้าของด้วย
                if (!empty($data['Created_BY'])) {
                    add_notification(
                        $conn,
                        $data['Created_BY'],
                        'การประมูล "' . $itemName . '" สิ้นสุดลงโดยไม่มีผู้ชนะ (ราคาสูงสุดยังไม่ถึงราคาขั้นต่ำ)',
                        $viewLink
                    );
                }
            }

        } else {
            // ---------------------------
            // เคส 3: บิดถึงราคาขั้นต่ำ → มีผู้ชนะปกติ
            // ---------------------------
            $winner_username_sql = mysqli_real_escape_string($conn, $topUser);

            mysqli_query($conn, "
                INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at)
                VALUES ($id, '$winner_username_sql', $topAmount, NOW())
            ");

            // แจ้งเตือน ผู้ชนะ + เจ้าของ (ถ้าคุณใช้ระบบแจ้งเตือน)
            if (function_exists('add_notification')) {
                $viewLink = "./page/view_auction.php?id=" . $id;

                add_notification(
                    $conn,
                    $topUser,
                    'คุณชนะประมูลสินค้า "' . $itemName . '" ในราคา ฿' . number_format($topAmount, 2),
                    $viewLink
                );

                if (!empty($data['Created_BY'])) {
                    add_notification(
                        $conn,
                        $data['Created_BY'],
                        'สินค้าของคุณ "' . $itemName . '" มีผู้ชนะประมูลในราคา ฿' . number_format($topAmount, 2),
                        $viewLink
                    );
                }
            }

            $noWinner = false;

            // refresh ข้อมูลผู้ชนะ
            $sql_winner = "SELECT * FROM auction_winners WHERE Auction_ID = $id LIMIT 1";
            $res_winner = mysqli_query($conn, $sql_winner);
            $data_winner = mysqli_fetch_assoc($res_winner);
        }
    }
    mysqli_query($conn, "UPDATE auctions SET Result_Processed = 1 WHERE Auction_ID = $id");
    $data['Result_Processed'] = 1;
}


// ----------------- ดึง Top Bid ปัจจุบัน -----------------
$top_bid_sql = "
    SELECT * FROM bids
    WHERE Auction_ID = $id
    ORDER BY Bid_Amount DESC, Created_at DESC, Bids_ID DESC
    LIMIT 1
";
$top_bid_res = mysqli_query($conn, $top_bid_sql);
$top_bid = mysqli_fetch_assoc($top_bid_res);

// ---- คำนวณ noWinner ใหม่ทุกครั้ง ถ้าปิดประมูลแล้วและไม่มีผู้ชนะใน Auction_Winners ----
$noWinner = false;

if ($end_ts && $now >= $end_ts && !$data_winner) {
    $reserve_price = isset($data['Reserve_Price']) && $data['Reserve_Price'] !== null
        ? (float) $data['Reserve_Price']
        : 0.0;

    if (!$top_bid) {
        // ไม่มีการบิดเลย
        $noWinner = true;
    } elseif ($reserve_price > 0 && (float) $top_bid['Bid_Amount'] < $reserve_price) {
        // มีการบิดแต่ไม่ถึงราคาขั้นต่ำ
        $noWinner = true;
    }
}

// ----------------- รูปภาพ -----------------
$images = json_decode($data['Images_Path'], true);
if (!is_array($images)) {
    $images = [];
}

// ----------------- คำนวณสถานะจากเวลา + ผู้ชนะ -----------------
if ($data_winner) {
    $status_mode = 'closed';
} elseif (!$start_ts || !$end_ts) {
    $status_mode = 'closed';
} elseif ($now < $start_ts) {
    $status_mode = 'scheduled';
} elseif ($now >= $end_ts) {
    $status_mode = 'closed';
} else {
    $status_mode = 'open';
}

$status_text = "กำลังเปิด";
$badge_class = "badge";

if ($status_mode === 'scheduled') {
    $status_text = "ยังไม่เริ่ม";
    $badge_class .= " badge-scheduled";
} elseif ($status_mode === 'open') {
    $status_text = "กำลังเปิด";
    $badge_class .= " badge-open";
} else { // closed
    $status_text = "ปิดแล้ว";
    $badge_class .= " badge-closed";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($data['Item_Name']) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <?php include("../server/DB/header.php"); ?>

    <section class="product">
        <div class="container view-border">
            <div class="view-wrapper">

                <!-- รูปสินค้า + ปุ่มเลื่อนซ้ายขวา -->
                <div class="product-gallery-wrap product-gallery-wrap-flex">
                    <button type="button" class="gallery-arrow gallery-prev btn-prev-left">&#10094;</button>

                    <div class="product-gallery gallery-thumb">
                        <?php foreach ($images as $img): ?>
                            <img src="/<?= htmlspecialchars($img) ?>" class="product-img" alt="">
                        <?php endforeach; ?>
                    </div>

                    <button type="button" class="gallery-arrow gallery-next btn-prev-right">&#10095;</button>
                </div>

                <!-- LIGHTBOX แบบ Facebook -->
                <div id="lightbox" class="lightbox hidden">
                    <div class="lightbox-backdrop"></div>

                    <div class="lightbox-content">
                        <button type="button" class="lightbox-close">&times;</button>

                        <button type="button" class="lightbox-prev">&#10094;</button>

                        <img class="lightbox-image" src="" alt="preview">

                        <button type="button" class="lightbox-next">&#10095;</button>
                    </div>
                </div>

                <h1><?= htmlspecialchars($data['Item_Name']) ?></h1>

                <div class="view-grid">
                    <p class="description-border">
                        <?= nl2br(htmlspecialchars($data['Description'])) ?>
                    </p>

                    <div class="info">
                        <div class="info-grid">
                            <div class="info-group">
                                <p>หมวดหมู่ : <?= htmlspecialchars($data['Category']) ?></p>
                                <p>สภาพ : <?= htmlspecialchars($data['Item_Condition']) ?></p>
                                <p>เจ้าของ : <?= htmlspecialchars($data['Created_BY']) ?></p>

                                <?php if (
                                    $status_mode === 'scheduled' &&               // ยังไม่เริ่มประมูล
                                    isset($_SESSION['username']) &&               // มีคนล็อกอิน
                                    $_SESSION['username'] === $data['Created_BY'] // เป็นเจ้าของประกาศ
                                ): ?>
                                    <a href="Edit_Auction.php?id=<?= $id ?>" class="btn-edit-auction">
                                        แก้ไขข้อมูลประกาศ
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="info-group right-shift">
                                <p class="<?= $badge_class ?>"><?= $status_text ?></p>

                                <?php if ($status_mode === 'closed' || !$start_ms || !$end_ms): ?>
                                    <!-- closed หรือเวลาเพี้ยน -->
                                <?php elseif ($status_mode === 'open'): ?>
                                    <p class="timer" data-end="<?= $end_ms ?>">00:00:00</p>
                                <?php else: ?>
                                    <!-- scheduled -->
                                    <p class="timer" data-start="<?= $start_ms ?>"></p>
                                <?php endif; ?>

                            </div>
                        </div>

                        <?php
                        // หาราคาปัจจุบันจาก Top Bid หรือใช้ราคาเริ่มต้น
                        if (!empty($top_bid) && isset($top_bid['Bid_Amount'])) {
                            $current_price = (float) $top_bid['Bid_Amount'];
                        } else {
                            $current_price = (float) $data['Start_Price'];
                        }

                        $start_price = (float) $data['Start_Price'];
                        $bid_step = (float) $data['Bid_Step'];

                        // ราคา final ตอนปิดประมูล
                        $final_price = $current_price;
                        if ($status_mode === 'closed' && !$noWinner) {
                            if ($data_winner && isset($data_winner['Price'])) {
                                $final_price = (float) $data_winner['Price'];
                            } elseif (!empty($top_bid) && isset($top_bid['Bid_Amount'])) {
                                $final_price = (float) $top_bid['Bid_Amount'];
                            } else {
                                $final_price = $start_price;
                            }
                        }

                        ?>

                        <?php if (
                            !empty($data['Buy_Now_Price'])
                            && $status_mode !== 'closed'
                            && !$noWinner
                            && (float) $data['Buy_Now_Price'] >= $current_price
                        ): ?>
                            <div class="buy_now">
                                <h3>ซื้อทันที : ฿<?= number_format($data['Buy_Now_Price'], 0) ?></h3>

                                <?php if (!isset($_SESSION['username'])): ?>
                                    <a href="/page/Login.php" class="login-btn-buy_now">
                                        เข้าสู่ระบบเพื่อซื้อทันที
                                    </a>
                                <?php else: ?>
                                    <form action="../server/DB/buy_now_action.php" method="POST">
                                        <input type="hidden" name="auction_id" value="<?= $id ?>">
                                        <button class="btn-buy_now" type="submit">ซื้อทันที</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="price-group">
                            <?php if ($status_mode === 'scheduled'): ?>
                                <!-- ยังไม่เริ่มประมูล -->
                                <h2>ราคาเริ่มต้น : ฿<?= number_format($start_price, 0) ?></h2>
                                <h3 class="mb-10">
                                    บิดขั้นต่ำ : ฿<?= number_format($bid_step, 0) ?>
                                </h3>

                            <?php elseif ($status_mode === 'open'): ?>
                                <!-- กำลังเปิดประมูล -->
                                <h2>
                                    ราคาปัจจุบัน : ฿<?= number_format($current_price, 0) ?>
                                    <?php if ($top_bid): ?>
                                        <span class="muted">
                                            โดย <?= htmlspecialchars($top_bid['UserName']) ?>
                                        </span>
                                    <?php endif; ?>
                                </h2>

                                <h3 class="mb-10">
                                    บิดขั้นต่ำ : ฿<?= number_format($bid_step, 0) ?>
                                </h3>

                                <?php if (!$top_bid): ?>
                                    <h3 class="mb-10">ยังไม่มีการบิด</h3>
                                <?php endif; ?>

                            <?php else: ?>
                                <!-- ปิดประมูลแล้ว -->
                                <?php if ($noWinner): ?>
                                    <h2>การประมูลนี้สิ้นสุดลงโดยไม่มีผู้ชนะ</h2>

                                    <?php if ($top_bid): ?>
                                        <p class="muted">
                                            ราคาสูงสุดที่มีการบิดคือ ฿<?= number_format((float) $top_bid['Bid_Amount'], 0) ?>
                                            แต่ไม่ถึงราคาขั้นต่ำ
                                        </p>
                                    <?php else: ?>
                                        <p class="muted">ไม่มีผู้บิดในประมูลนี้</p>
                                    <?php endif; ?>

                                <?php elseif ($data_winner && isset($data_winner['UserName'])): ?>
                                    <h2>
                                        ราคาจบที่ : ฿<?= number_format($final_price, 0) ?>
                                        <span class="muted">
                                            โดย <?= htmlspecialchars($data_winner['UserName']) ?>
                                        </span>
                                    </h2>
                                <?php else: ?>
                                    <h2>ราคาจบที่ : ฿<?= number_format($final_price, 0) ?></h2>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if (!empty($data['Reserve_Price'])): ?>
                                <h3>ราคาขั้นต่ำ : ฿<?= number_format($data['Reserve_Price'], 0) ?></h3>
                            <?php endif; ?>

                            <?php if (!empty($data['Anti_Snipe_Minutes'])): ?>
                                <p style="color:white; margin-top : 10px;">
                                    ป้องกันการสไนป์ : <?= (int) $data['Anti_Snipe_Minutes'] ?> นาที
                                </p>
                            <?php endif; ?>
                        </div>



                    </div>
                </div>

                <!-- ฟอร์มประมูล -->
                <div class="auction_bid">
                    <?php if ($status_mode === 'closed' || $noWinner): ?>
                        <p style="color:#f87171;">ประมูลนี้ปิดแล้ว ไม่สามารถบิดได้</p>

                    <?php elseif (!isset($_SESSION['username'])): ?>
                        <!-- ยังไม่ล็อกอิน -->
                        <a href="/page/Login.php" class="login-bid-btn">เข้าสู่ระบบเพื่อประมูล</a>

                    <?php elseif ($status_mode === 'scheduled' && $_SESSION['username'] == $data['Created_BY']): ?>
                        <!-- เจ้าของประกาศ และยังไม่เริ่ม -->
                        <p style="color:#eab308;">ประมูลนี้ยังไม่เริ่ม คุณสามารถแก้ไขข้อมูลได้จนกว่าจะถึงเวลาเริ่ม</p>

                    <?php elseif ($status_mode === 'scheduled'): ?>
                        <!-- คนอื่นที่ล็อกอินแล้ว แต่ยังไม่ถึงเวลาเริ่ม -->
                        <p style="color:#eab308;">ประมูลนี้ยังไม่เริ่ม</p>

                    <?php else: ?>
                        <!-- open + ล็อกอินแล้ว + ไม่ใช่ noWinner -->
                        <form action="../server/DB/bid_action.php" method="POST">
                            <h1>จำนวนเงินที่ต้องการประมูล</h1>
                            <input type="hidden" name="auction_id" value="<?= $id ?>">

                            <?php
                            $bid_step = (float) $data['Bid_Step'];
                            $min_next = $current_price + $bid_step;
                            ?>
                            <input type="number" class="input-bid" name="bid_amount" placeholder="ขั้นต่ำ ฿<?= $min_next ?>"
                                min="<?= $min_next ?>" required>
                            <button type="submit" class="input-bid-btn">ตกลง</button>
                        </form>
                    <?php endif; ?>
                </div>


            </div>
        </div>
    </section>

    <script>
        function updateTimers() {
            const now = Date.now();
            document.querySelectorAll('.timer').forEach(timer => {
                const end = timer.dataset.end ? parseInt(timer.dataset.end, 10) : null;
                const start = timer.dataset.start ? parseInt(timer.dataset.start, 10) : null;

                // กรณียังไม่เริ่ม (scheduled)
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

                // กรณีกำลังเปิด (open)
                if (end) {
                    let diff = end - now;
                    if (diff <= 0) {
                        timer.textContent = "00:00:00";
                        const badge = timer.parentElement.querySelector('.badge');
                        if (badge && !badge.classList.contains('badge-closed')) {
                            badge.textContent = "ปิดแล้ว";
                            badge.classList.remove('badge-open', 'badge-scheduled');
                            badge.classList.add('badge-closed');
                        }
                        return;
                    }
                    const totalSec = Math.floor(diff / 1000);
                    const h = String(Math.floor(totalSec / 3600)).padStart(2, '0');
                    const m = String(Math.floor((totalSec % 3600) / 60)).padStart(2, '0');
                    const s = String(totalSec % 60).padStart(2, '0');
                    timer.textContent = `${h}:${m}:${s}`;
                    return;
                }

                // closed และไม่มี data-* → กันพลาด
                if (!start && !end && !timer.textContent.trim()) {
                    timer.textContent = "00:00:00";
                }
            });
        }

        updateTimers();
        setInterval(updateTimers, 1000);

        // ===== Gallery Lightbox แบบ Facebook =====
        (function () {
            const lightbox = document.getElementById('lightbox');
            const lightboxImg = document.querySelector('.lightbox-image');
            const btnClose = document.querySelector('.lightbox-close');
            const btnPrev = document.querySelector('.lightbox-prev');
            const btnNext = document.querySelector('.lightbox-next');
            const thumbs = document.querySelectorAll('.gallery-thumb img');
            const backdrop = document.querySelector('.lightbox-backdrop');

            if (!lightbox || !lightboxImg || thumbs.length === 0) return;

            let currentIndex = 0;

            function showImage(index) {
                if (index < 0) index = thumbs.length - 1;
                if (index >= thumbs.length) index = 0;
                currentIndex = index;

                const src = thumbs[currentIndex].getAttribute('src');
                lightboxImg.setAttribute('src', src);
            }

            function openLightbox(index) {
                showImage(index);
                lightbox.classList.remove('hidden');
                document.body.style.overflow = 'hidden'; // กัน scroll ด้านหลัง
            }

            function closeLightbox() {
                lightbox.classList.add('hidden');
                document.body.style.overflow = '';
            }

            thumbs.forEach((img, index) => {
                img.addEventListener('click', () => openLightbox(index));
            });

            btnClose.addEventListener('click', closeLightbox);
            backdrop.addEventListener('click', closeLightbox);

            btnPrev.addEventListener('click', () => showImage(currentIndex - 1));
            btnNext.addEventListener('click', () => showImage(currentIndex + 1));

            // ปิดด้วยปุ่ม Esc และเลื่อนด้วยลูกศรซ้าย/ขวา
            document.addEventListener('keydown', (e) => {
                if (lightbox.classList.contains('hidden')) return;

                if (e.key === 'Escape') closeLightbox();
                if (e.key === 'ArrowLeft') showImage(currentIndex - 1);
                if (e.key === 'ArrowRight') showImage(currentIndex + 1);
            });
        })();

        // ===== ปุ่มเลื่อนซ้าย/ขวา ของแกลเลอรีด้านบน (แทนสไลด์บาร์) =====
        (function () {
            const gallery = document.querySelector('.product-gallery');
            const btnPrev = document.querySelector('.gallery-prev');
            const btnNext = document.querySelector('.gallery-next');

            if (!gallery || !btnPrev || !btnNext) return;

            const firstImg = gallery.querySelector('.product-img');

            function scrollStep() {
                // ถ้ามีรูป ใช้ความกว้างรูป + ช่องว่าง เพื่อให้เลื่อนทีละรูป
                if (firstImg) {
                    const style = window.getComputedStyle(gallery);
                    const gap = parseInt(style.columnGap || style.gap || '16', 10);
                    return firstImg.clientWidth + gap;
                }
                // fallback
                return gallery.clientWidth * 0.8;
            }

            function updateArrows() {
                // เช็คว่ามีเนื้อหาล้นแนวนอนจริงไหม
                const needArrow = gallery.scrollWidth > gallery.clientWidth + 1;

                if (needArrow) {
                    btnPrev.classList.remove('hidden-arrow');
                    btnNext.classList.remove('hidden-arrow');
                } else {
                    btnPrev.classList.add('hidden-arrow');
                    btnNext.classList.add('hidden-arrow');
                }
            }

            btnPrev.addEventListener('click', () => {
                gallery.scrollBy({ left: -scrollStep(), behavior: 'smooth' });
            });

            btnNext.addEventListener('click', () => {
                gallery.scrollBy({ left: scrollStep(), behavior: 'smooth' });
            });

            // เรียกตอนโหลดเสร็จ + ตอน resize หน้าจอ
            window.addEventListener('load', updateArrows);
            window.addEventListener('resize', updateArrows);
        })();
    </script>

</body>

</html>