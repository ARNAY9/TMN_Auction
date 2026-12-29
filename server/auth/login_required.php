<?php

if (!isset($_SESSION['username'])) {
    echo "<script>
            alert('โปรดเข้าสู่ระบบก่อนทำรายการ');
            window.location.href = '/page/Login.php?msg=login_required';
          </script>";
    exit;
}
?>
