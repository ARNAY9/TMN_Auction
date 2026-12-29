<?php
// page/Profile.php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server/server.php");

if (!isset($_SESSION['username'])) {
    // อยู่ในโฟลเดอร์ /page → ให้ redirect ไปหน้า Login ในโฟลเดอร์เดียวกัน
    header("Location: Login.php");
    exit;
}

$username = $_SESSION["username"];

// ---------------- Users ----------------
$sql = "
    SELECT 
        UserName,
        Email,
        Wallet,
        Profile_Image,
        First_Name,
        Last_Name,
        Phone,
        Birthdate,
        Address,
        Subdistrict,
        District,
        Province,
        Country
    FROM users 
    WHERE UserName = '$username'
    LIMIT 1
";
$res_user = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($res_user);

if (!$user) {
    die("ไม่พบข้อมูลผู้ใช้");
}

// ---------------- Profile image ----------------
// default: ชี้ไปที่ /assets/img/profile_default.png (root ของเว็บ)
$profileImg = "/assets/img/profile_default.png";

if (!empty($user['Profile_Image'])) {
    // ใน DB เก็บเป็น path แบบ assets/uploads/profile/xxx.jpg
    // ให้ prepend ด้วย "/" แทน "/auction/"
    $profileImg = "/" . ltrim($user['Profile_Image'], '/');
}

// ---------------- Topup history ----------------
$sql_topup = "
        SELECT 
            Amount,
            Created_at
        FROM topup 
        WHERE UserName = '$username' 
        ORDER BY Topup_ID DESC LIMIT 5
    ";
$topup_result = mysqli_query($conn, $sql_topup);

// ---------------- Bid history (รายการที่เคยบิด) ----------------
$sql_bids = "
        SELECT 
            bids.*,
            auctions.Item_Name,
            auctions.Images_Path
        FROM bids
        JOIN auctions ON bids.Auction_ID = auctions.Auction_ID
        WHERE bids.UserName = '$username'
        ORDER BY bids.Created_at DESC
    ";
$bid_result = mysqli_query($conn, $sql_bids);

// ---------------- Won auctions (รายการที่ชนะประมูล & ปิดแล้ว) ----------------
$sql_won_auctions = "
    SELECT 
        A.Auction_ID,
        A.Item_Name,
        A.Images_Path,
        W.Price      AS Bid_Amount,
        W.Created_at
    FROM auctions A
    JOIN auction_winners W 
        ON W.Auction_ID = A.Auction_ID
    WHERE W.UserName = '$username'
    ORDER BY W.Created_at DESC
";
$won_auctions = mysqli_query($conn, $sql_won_auctions);

// ---------------- My auctions (ประกาศขายเอง) ----------------
$sql_my_auctions = "
    SELECT 
        Auction_ID,
        Item_Name,
        Images_Path
    FROM auctions
    WHERE Created_BY = '$username'
    ORDER BY Auction_ID DESC
";
$my_auctions = mysqli_query($conn, $sql_my_auctions);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <!-- จาก /page/Profile.php → ../assets/css/style.css = /assets/css/style.css -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

    <?php include __DIR__ . "/../server/DB/header.php"; ?>

    <section class="profile">
        <div class="container">

            <h1 class="title-profile">โปรไฟล์ของคุณ</h1>

            <div class="profile-card">

                <div class="card">
                    <div class="card-profile">
                        <?php if (!empty($_SESSION['profile_msg'])): ?>
                            <div class="profile-msg">
                                <?= htmlspecialchars($_SESSION['profile_msg']) ?>
                            </div>
                            <?php unset($_SESSION['profile_msg']); ?>
                        <?php endif; ?>

                        <!-- รูปโปรไฟล์ -->
                        <div class="profile-avatar-wrapper">
                            <img src="<?= htmlspecialchars($profileImg) ?>" alt="Profile Picture"
                                 class="profile-avatar">

                            <form class="profile-upload-form"
                                  action="../server/DB/upload_profile.php"
                                  method="POST"
                                  enctype="multipart/form-data">
                                <?php if (empty($user['Profile_Image'])): ?>
                                    <p class="profile-avatar-text">ยังไม่มีรูปโปรไฟล์</p>
                                <?php else: ?>
                                    <p class="profile-avatar-text">เปลี่ยนรูปโปรไฟล์</p>
                                <?php endif; ?>

                                <input type="file" name="profile_image" accept="image/*">
                                <button type="submit" class="btn-profile-upload">บันทึกรูปโปรไฟล์</button>
                            </form>
                        </div>

                        <h2><?= htmlspecialchars($user['UserName']) ?></h2>
                        <p>Email : <?= htmlspecialchars($user['Email']) ?></p>

                        <div class="profile-info">
                            <p><strong>ชื่อ - นามสกุล:</strong>
                                <?= htmlspecialchars(($user['First_Name'] ?? '') . ' ' . ($user['Last_Name'] ?? '')) ?>
                            </p>

                            <?php if (!empty($user['Phone'])): ?>
                                <p><strong>เบอร์โทร:</strong>
                                    <?= htmlspecialchars($user['Phone']) ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($user['Birthdate'])): ?>
                                <p><strong>วันเกิด:</strong>
                                    <?= htmlspecialchars($user['Birthdate']) ?>
                                </p>
                            <?php endif; ?>

                            <p><strong>ที่อยู่:</strong><br>
                                <?= nl2br(htmlspecialchars($user['Address'] ?? '')) ?><br>
                                <?= htmlspecialchars($user['Subdistrict'] ?? '') ?>
                                <?= htmlspecialchars($user['District'] ?? '') ?><br>
                                <?= htmlspecialchars($user['Province'] ?? '') ?>
                                <?= htmlspecialchars($user['Country'] ?? '') ?>
                            </p>
                        </div>

                    </div>

                    <div class="wallet-box">

                        <h3>ยอดเงินคงเหลือ</h3>

                        <p class="wallet-amount">฿<?= number_format($user['Wallet'], 2) ?></p>

                        <?php $wallet = max(0, (float) $user['Wallet']); ?>

                        <form class="topup" action="../server/DB/topup.php" method="POST">
                            <input type="number"
                                   name="amount"
                                   class="topup-input"
                                   placeholder="เช่น 1,000 ฿"
                                   required
                                   step="100"
                                   min="100">

                            <div class="wallet-btn-group">
                                <button class="btn-topup" name="topup_req" type="submit">
                                    เติมเงิน
                                </button>
                                <button class="btn-topup" name="withdraw_req" type="submit">
                                    ถอนเงิน
                                </button>
                            </div>
                        </form>
                        <p class="wallet-note">
                            (ถอนเงินได้สูงสุด: ฿<?= number_format($wallet, 2) ?>)
                        </p>

                    </div>
                </div>

                <hr>

                <!-- ประวัติเติมเงิน -->
                <div class="my_auction_box">
                    <h2>ประวัติการเติมเงินของคุณ (สูงสุด 5 รายการ)</h2>
                    <table class="profile-table">
                        <tr>
                            <th>จำนวนเงิน</th>
                            <th>เวลา</th>
                        </tr>
                        <?php if ($topup_result && mysqli_num_rows($topup_result) > 0): ?>
                            <?php while ($t = mysqli_fetch_assoc($topup_result)): ?>
                                <tr>
                                    <td>฿<?= number_format($t['Amount'], 2) ?></td>
                                    <td><?= htmlspecialchars($t['Created_at']) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2">ยังไม่มีประวัติการเติมเงิน</td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>

                <hr>

                <!-- สินค้าที่คุณชนะประมูล -->
                <div class="my_auction_box">
                    <h2>สินค้าที่คุณชนะประมูล</h2>
                    <div class="my-auction-list" style="gap:30px;">
                        <?php if ($won_auctions && mysqli_num_rows($won_auctions) > 0): ?>
                            <?php while ($w = mysqli_fetch_assoc($won_auctions)): ?>
                                <?php
                                $auctionId = $w['Auction_ID'];

                                $thumb = "/assets/img/placeholder.png";
                                if (!empty($w['Images_Path'])) {
                                    $decoded = json_decode($w['Images_Path'], true);
                                    if (is_array($decoded) && isset($decoded[0])) {
                                        // จาก DB เก็บเป็น assets/uploads/xxx
                                        $thumb = "/" . ltrim($decoded[0], '/');
                                    }
                                }

                                // Profile.php อยู่ใน /page → View_Auction.php ก็อยู่โฟลเดอร์เดียวกัน
                                $viewUrl = "view_auction.php?id=" . $auctionId;
                                $itemName = $w['Item_Name'];
                                $winAmt   = $w['Bid_Amount'];
                                $winTime  = $w['Created_at'];
                                ?>
                                <div onclick="location.href='<?= htmlspecialchars($viewUrl) ?>';"
                                     class="auction-card-mini"
                                     style="width:230px; cursor:pointer;">
                                    <img src="<?= htmlspecialchars($thumb) ?>" alt="รูปสินค้า">
                                    <div class="auction-mini-content">
                                        <p class="auction-title-mini">
                                            <?= htmlspecialchars($itemName) ?>
                                        </p>
                                        <p class="auction-bid-mini">
                                            ราคาที่คุณชนะ: ฿<?= number_format($winAmt, 2) ?>
                                        </p>
                                        <p class="auction-time-mini">
                                            เวลา: <?= htmlspecialchars($winTime) ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>คุณยังไม่เคยชนะประมูลสินค้า</p>
                        <?php endif; ?>
                    </div>
                </div>

                <hr>

                <!-- สินค้าที่คุณเคยประมูล -->
                <div class="my_auction_box">
                    <h2>สินค้าที่คุณเคยประมูล</h2>
                    <div class="my-auction-list" style="gap:30px;">
                        <?php if ($bid_result && mysqli_num_rows($bid_result) > 0): ?>
                            <?php
                            $seenAuctions = [];
                            ?>
                            <?php while ($b = mysqli_fetch_assoc($bid_result)): ?>
                                <?php
                                $auctionId = $b['Auction_ID'];
                                if (isset($seenAuctions[$auctionId])) {
                                    continue;
                                }
                                $seenAuctions[$auctionId] = true;

                                $thumb = "/assets/img/placeholder.png";
                                if (!empty($b['Images_Path'])) {
                                    $decoded = json_decode($b['Images_Path'], true);
                                    if (is_array($decoded) && isset($decoded[0])) {
                                        $thumb = "/" . ltrim($decoded[0], '/');
                                    }
                                }

                                $viewUrl  = "view_auction.php?id=" . $auctionId;
                                $itemName = $b['Item_Name'];
                                $lastBid  = $b['Bid_Amount'];
                                $bidTime  = $b['Created_at'];
                                ?>
                                <div onclick="location.href='<?= htmlspecialchars($viewUrl) ?>';"
                                     class="auction-card-mini"
                                     style="width:230px; cursor: pointer;">
                                    <img src="<?= htmlspecialchars($thumb) ?>" alt="รูปสินค้า">
                                    <div class="auction-mini-content">
                                        <p class="auction-title-mini">
                                            <?= htmlspecialchars($itemName) ?>
                                        </p>
                                        <p class="auction-bid-mini">
                                            บิดล่าสุดของคุณ: ฿<?= number_format($lastBid, 2) ?>
                                        </p>
                                        <p class="auction-time-mini">
                                            เวลา: <?= htmlspecialchars($bidTime) ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>คุณยังไม่เคยบิดสินค้ารายการใด</p>
                        <?php endif; ?>
                    </div>
                </div>

                <hr>

                <!-- สินค้าที่คุณประกาศขายเอง -->
                <div class="my_auction_box">
                    <h2>สินค้าที่คุณประกาศขาย</h2>
                    <div class="my-auction-list">
                        <?php if ($my_auctions && mysqli_num_rows($my_auctions) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($my_auctions)): ?>
                                <?php
                                $thumb = "/assets/img/placeholder.png";
                                if (!empty($row['Images_Path'])) {
                                    $decoded = json_decode($row['Images_Path'], true);
                                    if (is_array($decoded) && isset($decoded[0])) {
                                        $thumb = "/" . ltrim($decoded[0], '/');
                                    }
                                }
                                $viewUrl = "view_auction.php?id=" . $row['Auction_ID'];
                                ?>
                                <div onclick="location.href='<?= htmlspecialchars($viewUrl) ?>';"
                                     class="auction-card-mini"
                                     style="cursor: pointer;">
                                    <img src="<?= htmlspecialchars($thumb) ?>" alt="รูปสินค้า">
                                    <p class="auction-title-mini">
                                        <?= htmlspecialchars($row['Item_Name']) ?>
                                    </p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>คุณยังไม่ได้ประกาศขายสินค้า</p>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </section>

</body>

</html>
