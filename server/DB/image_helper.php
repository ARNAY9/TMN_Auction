<?php
// server/DB/image_helper.php
// ใช้ร่วมกันในหน้าที่รับหรือลบรูปสินค้า

/**
 * ตรวจว่าไฟล์ที่อัปโหลดเป็นรูปจริง
 * คืนนามสกุลที่ใช้บันทึกได้ หรือ null ถ้าไม่ผ่าน
 */
function safe_image_ext(string $tmpPath, string $originalName): ?string
{
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'], true)) {
        return null;
    }

    return @getimagesize($tmpPath) === false ? null : $ext;
}

/**
 * ลบรูปได้เฉพาะไฟล์ที่อยู่ใน assets/uploads เท่านั้น
 */
function delete_uploaded_image(string $path): void
{
    $root = realpath(__DIR__ . '/../../assets/uploads');
    $file = realpath(__DIR__ . '/../../' . ltrim($path, '/\\'));

    if ($root === false || $file === false) {
        return;
    }

    if (strpos($file, $root . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
        @unlink($file);
    }
}
