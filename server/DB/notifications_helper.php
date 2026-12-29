<?php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
function add_notification(mysqli $conn, string $username, string $message, ?string $link = null): void
{
    // ใช้ชื่อตารางตัวเล็ก notifications ให้ตรงกับฐานข้อมูลบนโฮสต์
    $sql  = "INSERT INTO notifications (UserName, Message, Link) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) return;

    mysqli_stmt_bind_param($stmt, "sss", $username, $message, $link);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}
