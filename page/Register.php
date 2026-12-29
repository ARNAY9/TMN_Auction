<?php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include("../server/server.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <!-- จาก /page/Register.php ไปหา css → ../assets/css/style.css -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    
    <?php
    // ใช้ __DIR__ ป้องกัน path เพี้ยนเวลา include
    include __DIR__ . '/../server/DB/header.php';
    ?>

    <section class="register">
        <div class="container">
            <div class="register-title">
                <h1>Register</h1>
                <?php
                    // ดึง errors จาก session ถ้ามี
                    $errors = isset($_SESSION['errors']) ? $_SESSION['errors'] : [];
                    unset($_SESSION['errors']);
                    // errors.php ต้องใช้ตัวแปร $errors ตามนี้
                    include __DIR__ . '/../server/DB/errors.php';
                ?>
            </div>

            <div class="register-form">
                <div class="form-list">
                    <!-- ต้องมี enctype="multipart/form-data" เพราะมี input type="file" -->
                    <form class="input-list"
                          action="../server/DB/register_db.php"
                          method="POST"
                          enctype="multipart/form-data">

                        <!-- Username -->
                        <div class="input-group">
                            <label>UserName</label>
                            <input type="text" name="username" placeholder="UserName" required>
                        </div>

                        <!-- Email -->
                        <div class="input-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="abcdefgh@gmail.com" required>
                        </div>

                        <!-- รหัสผ่าน -->
                        <div class="input-group">
                            <label>Password</label>
                            <input type="password" name="password_1" placeholder="Password" required>
                        </div>

                        <!-- ยืนยันรหัสผ่าน -->
                        <div class="input-group">
                            <label>Confirm Password</label>
                            <input type="password" name="password_2" placeholder="Confirm Password" required>
                        </div>

                        <!-- ชื่อจริง -->
                        <div class="input-group">
                            <label>ชื่อจริง (First Name)</label>
                            <input type="text" name="first_name" placeholder="เช่น Thanom" required>
                        </div>

                        <!-- นามสกุล -->
                        <div class="input-group">
                            <label>นามสกุล (Last Name)</label>
                            <input type="text" name="last_name" placeholder="เช่น Boonmee" required>
                        </div>

                        <!-- เบอร์โทร -->
                        <div class="input-group">
                            <label>เบอร์โทร</label>
                            <input type="tel" name="phone" placeholder="เช่น 0812345678" required>
                        </div>

                        <!-- วันเกิด -->
                        <div class="input-group">
                            <label>วันเกิด</label>
                            <input type="date" name="birthdate" required>
                        </div>

                        <!-- ที่อยู่ -->
                        <div class="input-group input-group-full">
                            <label>ที่อยู่ (บ้านเลขที่ / หมู่บ้าน / ถนน)</label>
                            <textarea name="address" rows="3"
                                      placeholder="เช่น 99/99 หมู่บ้านตัวอย่าง ถนนตัวอย่าง เขต/อำเภอ ฯลฯ"
                                      required></textarea>
                        </div>

                        <!-- เขต / อำเภอ -->
                        <div class="input-group">
                            <label>เขต / อำเภอ</label>
                            <input type="text" name="district" placeholder="เขต/อำเภอ" required>
                        </div>

                        <!-- แขวง / ตำบล -->
                        <div class="input-group">
                            <label>แขวง / ตำบล</label>
                            <input type="text" name="subdistrict" placeholder="แขวง/ตำบล" required>
                        </div>

                        <!-- จังหวัด -->
                        <div class="input-group">
                            <label>จังหวัด</label>
                            <input type="text" name="province" placeholder="จังหวัด" required>
                        </div>

                        <!-- ประเทศ -->
                        <div class="input-group">
                            <label>ประเทศ</label>
                            <input type="text" name="country" placeholder="ประเทศ" value="ประเทศไทย" required>
                        </div>

                        <!-- รูปโปรไฟล์ (ไม่บังคับ) -->
                        <div class="input-group input-group-full">
                            <label>รูปโปรไฟล์ (ไม่บังคับ)</label>
                            <input type="file" name="profile_image" accept="image/*">
                            <small class="muted">
                                รองรับไฟล์ .jpg .jpeg .png แนะนำขนาดไม่เกิน 2MB
                            </small>
                        </div>

                        <!-- ปุ่มสร้างบัญชี -->
                        <button class="btn-register" type="submit" name="reg_user">
                            Create Account
                        </button>

                        <!-- ลิงก์ไปหน้า Login -->
                        <p>Already a member? <a href="Login.php">Sign in</a></p>
                    </form>
                </div>
            </div>
        </div>
    </section>

</body>
</html>
