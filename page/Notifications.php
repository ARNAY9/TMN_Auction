<?php
// page/Notifications.php
session_start();
include("../server/server.php");

if (!isset($_SESSION['username'])) {
    header("Location: Login.php");
    exit;
}

$username = $_SESSION['username'];

// ดึงรายการแจ้งเตือน (สูงสุด 50 รายการล่าสุด)
$sql = "
    SELECT 
        Notification_ID,
        Message,
        Link,
        Is_Read,
        Created_At
    FROM notifications
    WHERE UserName = ?
    ORDER BY Created_At DESC
    LIMIT 50
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>การแจ้งเตือน</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<?php include("../server/DB/header.php"); ?>

<section class="notifications">
    <div class="container">
        <h1 class="title-profile">การแจ้งเตือนของคุณ</h1>

        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <ul class="notif-list">
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <li class="notif-item <?= $row['Is_Read'] ? 'notif-read' : 'notif-unread' ?>">
                        <?php if (!empty($row['Link'])): ?>
                            <a href="<?= htmlspecialchars($row['Link']) ?>">
                                <div class="notif-message"><?= htmlspecialchars($row['Message']) ?></div>
                                <div class="notif-time"><?= htmlspecialchars($row['Created_At']) ?></div>
                            </a>
                        <?php else: ?>
                            <div class="notif-message"><?= htmlspecialchars($row['Message']) ?></div>
                            <div class="notif-time"><?= htmlspecialchars($row['Created_At']) ?></div>
                        <?php endif; ?>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p>ยังไม่มีการแจ้งเตือน</p>
        <?php endif; ?>
    </div>
</section>
</body>
</html>
