<?php
// server/server.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require __DIR__ . '/config.php';

date_default_timezone_set('Asia/Bangkok');

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// ตั้งค่า charset ให้รองรับภาษาไทย
mysqli_set_charset($conn, "utf8mb4");
