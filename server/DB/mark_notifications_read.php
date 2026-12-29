<?php
// server/DB/mark_notifications_read.php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server.php"); // ชี้ไป server/server.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['username'])) {
    echo json_encode([
        'success' => false,
        'error'   => 'not_logged_in'
    ]);
    exit;
}

$username = $_SESSION['username'];

$sql = "UPDATE notifications SET Is_Read = 1 WHERE UserName = ? AND Is_Read = 0";
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    echo json_encode([
        'success' => false,
        'error'   => 'db_prepare_failed'
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

echo json_encode(['success' => true]);
exit;
