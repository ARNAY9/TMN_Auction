<?php
// htdocs/server/DB/header.php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// base path ของโปรเจกต์ (ตอนนี้อยู่ที่ root htdocs)
if (!isset($base)) {
    $base = '';   // *** ถ้าในอนาคตย้ายไปอยู่ /auction ค่อยเปลี่ยนเป็น '/auction'
}

// ให้แน่ใจว่ามี $conn ถ้าไฟล์ไหนยังไม่ได้ include server.php มาก่อน
if (!isset($conn)) {
    require_once __DIR__ . "/../server.php";  // htdocs/server.php
}

// ค่า default
$profileImgNav = $base . "/assets/img/profile_default.png";
$walletNav     = 0;
$unreadCount   = 0;
$notifList     = [];

if (isset($_SESSION['username'])) {
    $navUser = $_SESSION['username'];

    // ----- ดึงรูปโปรไฟล์ + เงินจาก Users -----
    $sqlUserNav = "SELECT Profile_Image, Wallet FROM users WHERE UserName = ? LIMIT 1";
    if ($stmtUN = mysqli_prepare($conn, $sqlUserNav)) {
        mysqli_stmt_bind_param($stmtUN, "s", $navUser);
        mysqli_stmt_execute($stmtUN);
        $resUN = mysqli_stmt_get_result($stmtUN);
        if ($rowUN = mysqli_fetch_assoc($resUN)) {
            if (!empty($rowUN['Profile_Image'])) {
                $profileImgNav = $base . "/" . ltrim($rowUN['Profile_Image'], '/');
            }
            $walletNav = (float) $rowUN['Wallet'];
        }
        mysqli_stmt_close($stmtUN);
    }

    // ----- จำนวนแจ้งเตือนที่ยังไม่อ่าน -----
    $sqlNotifCount = "
        SELECT COUNT(*) AS c
        FROM notifications
        WHERE UserName = ? AND Is_Read = 0
    ";
    if ($stmtNC = mysqli_prepare($conn, $sqlNotifCount)) {
        mysqli_stmt_bind_param($stmtNC, "s", $navUser);
        mysqli_stmt_execute($stmtNC);
        $resNC = mysqli_stmt_get_result($stmtNC);
        if ($rowNC = mysqli_fetch_assoc($resNC)) {
            $unreadCount = (int) $rowNC['c'];
        }
        mysqli_stmt_close($stmtNC);
    }

    // ----- รายการแจ้งเตือนล่าสุด (แสดงใน popup) -----
    $sqlNotifList = "
        SELECT 
            Notification_ID,
            Message,
            Link,
            Is_Read,
            Created_At
        FROM notifications
        WHERE UserName = ?
        ORDER BY Created_At DESC
        LIMIT 10
    ";
    if ($stmtNL = mysqli_prepare($conn, $sqlNotifList)) {
        mysqli_stmt_bind_param($stmtNL, "s", $navUser);
        mysqli_stmt_execute($stmtNL);
        $resNL = mysqli_stmt_get_result($stmtNL);
        while ($rowNL = mysqli_fetch_assoc($resNL)) {
            $notifList[] = $rowNL;
        }
        mysqli_stmt_close($stmtNL);
    }
}
?>
<header>
    <nav>
        <div class="container">
            <div class="nav-wrapper">
                <div class="logo">
                    <a href="<?= $base ?>/index.php">🔨 AuctionTNM</a>
                </div>

                <ul class="menu">
                    <li><a href="<?= $base ?>/page/Auction.php" class="c">Auction</a></li>
                    <li><a href="<?= $base ?>/page/New-Auction.php" class="c">New Auction</a></li>

                    <?php if (isset($_SESSION['username'])): ?>

                        <!-- ปุ่มแจ้งเตือน + popup -->
                        <li class="nav-notification">
                            <button type="button" class="notif-btn">
                                <span class="icon-bell">🔔</span>
                                <?php if ($unreadCount > 0): ?>
                                    <span class="notif-badge"><?= $unreadCount ?></span>
                                <?php endif; ?>
                            </button>

                            <div class="notif-dropdown">
                                <div class="notif-dropdown-header">
                                    <span>การแจ้งเตือน</span>
                                    <span class="notif-header-count">(<?= $unreadCount ?>)</span>
                                </div>

                                <div class="notif-dropdown-body">
                                    <?php if (!empty($notifList)): ?>
                                        <?php foreach ($notifList as $n): ?>
                                            <?php
                                            $isUnread = !$n['Is_Read'];
                                            $link     = !empty($n['Link']) ? $n['Link'] : null;
                                            ?>
                                            <div class="notif-item <?= $isUnread ? 'notif-unread' : 'notif-read' ?>">
                                                <?php if ($link): ?>
                                                    <a href="<?= htmlspecialchars($link) ?>">
                                                        <span class="notif-dot"></span>
                                                        <div class="notif-text">
                                                            <div class="notif-msg">
                                                                <?= htmlspecialchars($n['Message']) ?>
                                                            </div>
                                                            <div class="notif-time">
                                                                <?= htmlspecialchars($n['Created_At']) ?>
                                                            </div>
                                                        </div>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="notif-dot"></span>
                                                    <div class="notif-text">
                                                        <div class="notif-msg">
                                                            <?= htmlspecialchars($n['Message']) ?>
                                                        </div>
                                                        <div class="notif-time">
                                                            <?= htmlspecialchars($n['Created_At']) ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="notif-empty">ยังไม่มีการแจ้งเตือน</div>
                                    <?php endif; ?>
                                </div>

                                <a href="<?= $base ?>/page/Notifications.php" class="notif-see-all">
                                    ดูการแจ้งเตือนทั้งหมด
                                </a>
                            </div>
                        </li>

                        <!-- ปุ่มโปรไฟล์ + dropdown -->
                        <li class="nav-profile">
                            <button type="button" class="profile-btn">
                                <img src="<?= htmlspecialchars($profileImgNav) ?>"
                                     alt="profile"
                                     class="nav-profile-avatar">
                                <span class="nav-profile-name">
                                    <?= htmlspecialchars($_SESSION['username']) ?>
                                </span>
                            </button>

                            <div class="profile-dropdown">
                                <div class="profile-dropdown-header">
                                    <?= htmlspecialchars($_SESSION['username']) ?>
                                </div>
                                <div class="profile-wallet">
                                    ยอดเงินคงเหลือ<br>
                                    <strong>฿<?= number_format($walletNav, 2) ?></strong>
                                </div>
                                <a href="<?= $base ?>/page/profile.php" class="profile-link">
                                    ดูโปรไฟล์ทั้งหมด
                                </a>
                                <a href="<?= $base ?>/index.php?logout=1" class="profile-logout">
                                    ออกจากระบบ
                                </a>
                            </div>
                        </li>

                    <?php else: ?>
                        <li><a href="<?= $base ?>/page/Login.php" class="c">Login</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const notifItem   = document.querySelector('.nav-notification');
    const profileItem = document.querySelector('.nav-profile');
    const notifBtn    = notifItem ? notifItem.querySelector('.notif-btn') : null;
    const profileBtn  = profileItem ? profileItem.querySelector('.profile-btn') : null;

    const markReadUrl = "<?= $base ?>/server/DB/mark_notifications_read.php";
    let notifMarked   = false;

    function closeAll() {
        notifItem   && notifItem.classList.remove('open');
        profileItem && profileItem.classList.remove('open');
    }

    if (notifBtn) {
        notifBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = notifItem.classList.contains('open');
            closeAll();

            if (!isOpen) {
                notifItem.classList.add('open');

                if (!notifMarked) {
                    notifMarked = true;
                    fetch(markReadUrl, { method: 'POST' })
                        .then(res => res.json())
                        .then(data => {
                            if (!data.success) return;

                            const badge = document.querySelector('.notif-badge');
                            if (badge) {
                                badge.textContent = '0';
                                badge.style.display = 'none';
                            }

                            const headerCount = document.querySelector('.notif-header-count');
                            if (headerCount) {
                                headerCount.textContent = '(0)';
                            }

                            document.querySelectorAll('.notif-item.notif-unread').forEach(el => {
                                el.classList.remove('notif-unread');
                                el.classList.add('notif-read');
                            });
                        })
                        .catch(err => {
                            console.error('mark notifications read error:', err);
                        });
                }
            }
        });
    }

    if (profileBtn) {
        profileBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = profileItem.classList.contains('open');
            closeAll();
            if (!isOpen) {
                profileItem.classList.add('open');
            }
        });
    }

    document.addEventListener('click', function () {
        closeAll();
    });
});
</script>
