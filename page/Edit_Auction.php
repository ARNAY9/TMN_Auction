<?php
// page/Edit-Auction.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$base = ''; // base URL ของเว็บ (ตอนนี้อยู่ root htdocs)

// เชื่อม DB + เช็ค login
include __DIR__ . "/../server/server.php";
include __DIR__ . "/../server/auth/login_required.php";

// ---------------- ตรวจสอบสิทธิ์ + ดึงข้อมูลประมูล ----------------
if (!isset($_GET['id'])) {
    die("ไม่พบสินค้า");
}

$id = intval($_GET['id']);

// ดึงข้อมูลประมูล
$sql  = "SELECT * FROM auctions WHERE Auction_ID = $id LIMIT 1";
$res  = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($res);

if (!$data) {
    die("ไม่พบข้อมูลประมูล");
}

// เช็คสิทธิ์: ต้องเป็นเจ้าของ
if (!isset($_SESSION['username']) || $_SESSION['username'] !== $data['Created_BY']) {
    die("คุณไม่มีสิทธิ์แก้ไขสินค้านี้");
}

// เช็คเวลา: ต้องยังไม่ถึงเวลาเริ่ม ถึงจะแก้ไขได้
$start_ts = strtotime($data['Start_Time']);
$now      = time();

if ($start_ts && $now >= $start_ts) {
    die("ประมูลนี้เริ่มไปแล้ว ไม่สามารถแก้ไขได้");
}

// แยก Start_Time / End_Time เป็น วัน + เวลา
$start_day  = '';
$start_time = '';
$end_day    = '';
$end_time   = '';

if (!empty($data['Start_Time'])) {
    $dt         = new DateTime($data['Start_Time']);
    $start_day  = $dt->format('Y-m-d');
    $start_time = $dt->format('H:i');
}

if (!empty($data['End_Time'])) {
    $dt2      = new DateTime($data['End_Time']);
    $end_day  = $dt2->format('Y-m-d');
    $end_time = $dt2->format('H:i');
}

// รูปจาก DB
$images = [];
if (!empty($data['Images_Path'])) {
    $decoded = json_decode($data['Images_Path'], true);
    if (is_array($decoded)) {
        $images = $decoded;
    }
}
$existingCount = count($images);

// ลิสต์หมวดหมู่หลัก
$category_master = [
    "electronics" => "อิเล็กทรอนิกส์ / Gadget",
    "cars"        => "รถยนต์ / อะไหล่",
    "motorcycle"  => "มอเตอร์ไซค์ / อะไหล่",
    "phone"       => "โทรศัพท์ / แท็บเล็ต",
    "computer"    => "คอมพิวเตอร์ / อุปกรณ์เสริม",
    "fashion"     => "เสื้อผ้า / แฟชั่น",
    "collectible" => "ของสะสม / โมเดล",
    "home_living" => "ของใช้ในบ้าน",
    "sport"       => "กีฬา / งานอดิเรก"
];

$currentCategory     = $data['Category'];
$currentCategoryKey  = null;
$customCategoryValue = "";

foreach ($category_master as $key => $label) {
    if ($currentCategory === $key || $currentCategory === $label) {
        $currentCategoryKey = $key;
        break;
    }
}

$isOtherCategory = false;
if ($currentCategoryKey === null && $currentCategory !== "") {
    $isOtherCategory    = true;
    $customCategoryValue = $currentCategory;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขประมูล: <?= htmlspecialchars($data['Item_Name']) ?></title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>

<body>

    <?php include __DIR__ . "/../server/DB/header.php"; ?>

    <section class="new-auction">
        <div class="container">
            <div class="title">
                <h1>แก้ไขประมูล</h1>
            </div>

            <?php if (!empty($_SESSION['errors'])): ?>
                <div class="error-box">
                    <?php foreach ($_SESSION['errors'] as $err): ?>
                        <p class="error-text"><?= htmlspecialchars($err) ?></p>
                    <?php endforeach; ?>
                </div>
                <?php unset($_SESSION['errors']); ?>
            <?php endif; ?>

            <form class="add-img"
                  action="<?= $base ?>/server/DB/update_auction.php"
                  method="POST"
                  enctype="multipart/form-data">

                <input type="hidden" name="auction_id" value="<?= $id ?>">

                <!-- hidden ไว้ให้ JS เติม existing_images[] / delete_images[] -->
                <div id="existing-hidden-container"></div>
                <div id="delete-hidden-container"></div>

                <!-- ---------------- รูปสินค้า ---------------- -->
                <div class="input-group">
                    <label>รูปสินค้า (รวมรูปเดิม + รูปใหม่ สูงสุด 15 รูป)</label>

                    <!-- พื้นที่อัปโหลดก่อนเลือกรูป -->
                    <div class="items-add" id="upload-area">
                        <div class="img" id="preview-box">
                            <div class="placeholder-icon"></div>
                            <h3 class="placeholder-text">เพิ่มรูปภาพ<br>หรือลากแล้ววาง</h3>
                        </div>
                    </div>

                    <!-- input file จริง สำหรับ "รูปใหม่" -->
                    <input type="file"
                           name="new_images[]"
                           id="image-input"
                           accept="image/*"
                           style="display:none;"
                           multiple>

                    <!-- แกลเลอรี่หลังมีรูปแล้ว -->
                    <div id="gallery-container" style="display:none;">
                        <div class="product-gallery-wrap product-gallery-wrap-flex input-product">
                            <button type="button" class="gallery-arrow gallery-prev btn-prev-left">&#10094;</button>

                            <div class="product-gallery gallery-thumb" id="thumbs-box">
                                <!-- ใส่รูปด้วย JS (ทั้งรูปเดิม + ใหม่) -->
                            </div>

                            <button type="button" class="gallery-arrow gallery-next btn-prev-right">&#10095;</button>
                        </div>

                        <div class="gallery-actions" style="margin-top:10px; display:flex; gap:10px;">
                            <button type="button" id="btn-add-more" class="btn-form" style="width:110px;">เพิ่มรูปเพิ่ม</button>
                            <button type="button" id="btn-reset-images" class="btn-form" style="width:110px;">ลบรูปทั้งหมด</button>
                        </div>
                    </div>

                    <!-- LIGHTBOX ดูรูปใหญ่ -->
                    <div id="lightbox" class="lightbox hidden">
                        <div class="lightbox-backdrop"></div>

                        <div class="lightbox-content">
                            <button type="button" class="lightbox-close">&times;</button>

                            <button type="button" class="lightbox-prev">&#10094;</button>

                            <img class="lightbox-image" src="" alt="preview">

                            <button type="button" class="lightbox-next">&#10095;</button>
                        </div>
                    </div>
                </div>

                <!-- ---------------- ฟอร์มข้อมูลสินค้า ---------------- -->
                <div class="input-group">
                    <label>ชื่อสินค้า</label>
                    <input type="text" name="item_name"
                           value="<?= htmlspecialchars($data['Item_Name']) ?>" required>
                </div>

                <div class="input-group">
                    <label>รายละเอียด</label>
                    <textarea name="description" rows="4"><?= htmlspecialchars($data['Description']) ?></textarea>
                </div>

                <div class="input-group">
                    <label>หมวดหมู่</label>
                    <select id="category" name="category" required>
                        <option value="" disabled <?= (!$currentCategoryKey && !$isOtherCategory) ? 'selected' : '' ?>>
                            เลือกหมวดหมู่
                        </option>
                        <?php foreach ($category_master as $key => $label): ?>
                            <option value="<?= $key ?>" <?= ($currentCategoryKey === $key) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="other" <?= $isOtherCategory ? 'selected' : '' ?>>อื่น ๆ (ระบุเอง)</option>
                    </select>
                </div>

                <div class="input-group"
                     id="custom-category-group"
                     style="<?= $isOtherCategory ? '' : 'display:none;' ?>">
                    <label>ระบุหมวดหมู่</label>
                    <input type="text"
                           name="custom_category"
                           id="custom_category"
                           placeholder="เช่น เครื่องเสียงรถยนต์, ของแต่ง JDM"
                           value="<?= htmlspecialchars($customCategoryValue) ?>">
                </div>

                <div class="input-group">
                    <label>สภาพ</label>
                    <select name="item_condition" required>
                        <?php
                        $conds = [
                            "ใหม่",
                            "มือสอง-สภาพใหม่",
                            "มือสอง-สภาพพอใช้",
                            "ใช้งานไม่ได้"
                        ];
                        foreach ($conds as $c): ?>
                            <option value="<?= $c ?>" <?= ($data['Item_Condition'] === $c) ? 'selected' : '' ?>>
                                <?= $c ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>ราคาเริ่มต้น (฿)</label>
                        <input required type="number" step="1" min="1" name="start_price"
                               value="<?= (float) $data['Start_Price'] ?>">
                    </div>
                    <div class="input-group">
                        <label>บิดขั้นต่ำ (฿)</label>
                        <input required type="number" step="1" min="1" name="bid_step"
                               value="<?= (float) $data['Bid_Step'] ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>ซื้อทันที (฿, ว่างได้)</label>
                        <input type="number" step="1" min="1" name="buy_now_price"
                               value="<?= $data['Buy_Now_Price'] !== null ? (float) $data['Buy_Now_Price'] : '' ?>">
                    </div>
                    <div class="input-group">
                        <label>ราคาขั้นต่ำ (฿, ว่างได้)</label>
                        <input type="number" step="1" min="1" name="reserve_price"
                               value="<?= $data['Reserve_Price'] !== null ? (float) $data['Reserve_Price'] : '' ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>วันที่เริ่ม</label>
                        <input required type="text"
                               id="start_day"
                               name="start_day"
                               class="date-input"
                               placeholder="เลือกวันที่เริ่ม"
                               value="<?= htmlspecialchars($start_day) ?>">
                    </div>
                    <div class="input-group">
                        <label>เวลาเริ่ม</label>
                        <input required type="text"
                               id="start_time"
                               name="start_time"
                               class="time-input"
                               placeholder="เลือกเวลาเริ่ม"
                               value="<?= htmlspecialchars($start_time) ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>วันที่สิ้นสุด</label>
                        <input required type="text"
                               id="end_day"
                               name="end_day"
                               class="date-input"
                               placeholder="เลือกวันที่สิ้นสุด"
                               value="<?= htmlspecialchars($end_day) ?>">
                    </div>
                    <div class="input-group">
                        <label>เวลาสิ้นสุด</label>
                        <input required type="text"
                               id="end_time"
                               name="end_time"
                               class="time-input"
                               placeholder="เลือกเวลาสิ้นสุด"
                               value="<?= htmlspecialchars($end_time) ?>">
                    </div>
                </div>

                <div class="input-group">
                    <label>ป้องกันการสไนป์ (นาที)</label>
                    <input required type="number" step="1" min="0" name="anti_snipe_minutes"
                           value="<?= (int) $data['Anti_Snipe_Minutes'] ?>">
                </div>

                <button class="btn-form" type="submit" name="update_auction">บันทึกการแก้ไข</button>
            </form>

            <!-- ปุ่มลบประมูล -->
            <form action="<?= $base ?>/server/DB/delete_auction.php"
                  method="POST"
                  onsubmit="return confirm('ยืนยันการลบประมูลนี้หรือไม่? การลบไม่สามารถย้อนกลับได้');"
                  style="margin-top:20px;">
                <input type="hidden" name="auction_id" value="<?= $id ?>">
                <button type="submit" class="btn-delete-auction">
                    ลบประมูลนี้
                </button>
            </form>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/th.js"></script>

    <script>
    // ---------- CONFIG & DATA จาก PHP ----------
    const MAX_TOTAL = 15;
    const BASE      = <?= json_encode($base) ?>; // ใช้สร้าง path รูปให้ตรงกับระบบ

    const existingImagesPHP = <?= json_encode($images, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;

    // ---- สถานะรูปเดิม + รูปใหม่ ----
    let existingImages = (existingImagesPHP || []).map(path => ({
        path: path,
        deleted: false
    }));
    let filesArray   = [];      // File objects ของรูปใหม่
    let previewItems = [];      // สำหรับ lightbox: {kind:'existing'|'new', index, src}

    // ---------- element ----------
    const uploadArea            = document.getElementById('upload-area');
    const previewBox            = document.getElementById('preview-box');
    const fileInput             = document.getElementById('image-input');
    const galleryContainer      = document.getElementById('gallery-container');
    const thumbsBox             = document.getElementById('thumbs-box');

    const btnAddMore            = document.getElementById('btn-add-more');
    const btnResetImages        = document.getElementById('btn-reset-images');

    const hiddenExistingContainer = document.getElementById('existing-hidden-container');
    const hiddenDeleteContainer   = document.getElementById('delete-hidden-container');

    const galleryPrevBtn = () => document.querySelector('#gallery-container .gallery-prev');
    const galleryNextBtn = () => document.querySelector('#gallery-container .gallery-next');

    function updateArrows() {
        const gallery = thumbsBox;
        const btnPrev = galleryPrevBtn();
        const btnNext = galleryNextBtn();

        if (!gallery || !btnPrev || !btnNext) return;

        const needArrow = gallery.scrollWidth > gallery.clientWidth + 1;

        if (needArrow) {
            btnPrev.classList.remove('hidden-arrow');
            btnNext.classList.remove('hidden-arrow');
        } else {
            btnPrev.classList.add('hidden-arrow');
            btnNext.classList.add('hidden-arrow');
        }
    }

    // LIGHTBOX
    const lightbox         = document.getElementById('lightbox');
    const lightboxImg      = document.querySelector('.lightbox-image');
    const lightboxPrev     = document.querySelector('.lightbox-prev');
    const lightboxNext     = document.querySelector('.lightbox-next');
    const lightboxClose    = document.querySelector('.lightbox-close');
    const lightboxBackdrop = document.querySelector('.lightbox-backdrop');

    let currentIndex = 0;

    function showUploadArea() {
        uploadArea.style.display       = 'block';
        galleryContainer.style.display = 'none';
        updateArrows();
    }

    function showGallery() {
        uploadArea.style.display       = 'none';
        galleryContainer.style.display = 'block';
    }

    function resetPlaceholder() {
        showUploadArea();
        previewBox.innerHTML = `
            <div class="placeholder-icon"></div>
            <h3 class="placeholder-text">เพิ่มรูปภาพ<br>หรือลากแล้ววาง</h3>
        `;
        updateArrows();
    }

    function countExistingActive() {
        return existingImages.filter(img => !img.deleted).length;
    }

    function isSameFile(a, b) {
        return a.name === b.name &&
               a.size === b.size &&
               a.lastModified === b.lastModified;
    }

    function normalizeFileName(name) {
        return name
            .toString()
            .toLowerCase()
            .split('\\').pop()
            .split('/').pop()
            .trim();
    }

    function normalizeForCompare(name) {
        const base  = normalizeFileName(name);
        const parts = base.split('_');
        return parts.length > 1 ? parts[parts.length - 1] : base;
    }

    function isDuplicateWithExisting(file) {
        const newName = normalizeForCompare(file.name);
        return existingImages.some(img => {
            if (img.deleted) return false;
            const oldName = normalizeForCompare(img.path);
            return oldName === newName;
        });
    }

    function syncFileInput() {
        const dt = new DataTransfer();
        filesArray.forEach(f => dt.items.add(f));
        fileInput.files = dt.files;
    }

    function rebuildHiddenInputs() {
        hiddenExistingContainer.innerHTML = "";
        hiddenDeleteContainer.innerHTML   = "";

        existingImages.forEach(img => {
            if (!img.deleted) {
                const keep = document.createElement('input');
                keep.type  = 'hidden';
                keep.name  = 'existing_images[]';
                keep.value = img.path;
                hiddenExistingContainer.appendChild(keep);
            } else {
                const del = document.createElement('input');
                del.type  = 'hidden';
                del.name  = 'delete_images[]';
                del.value = img.path;
                hiddenDeleteContainer.appendChild(del);
            }
        });
    }

    function createThumbWrapper(src, previewIndex, onDelete) {
        const wrapper = document.createElement('div');
        wrapper.classList.add('thumb-item');
        wrapper.style.position = 'relative';
        wrapper.style.display  = 'inline-block';

        const img = document.createElement('img');
        img.src = src;
        img.classList.add('product-img');
        img.style.width        = '220px';
        img.style.height       = '220px';
        img.style.objectFit    = 'cover';
        img.style.borderRadius = '12px';
        img.style.margin       = '5px';
        img.style.cursor       = 'pointer';

        img.addEventListener('click', () => {
            openLightbox(previewIndex);
        });

        const delBtn = document.createElement('button');
        delBtn.type           = 'button';
        delBtn.textContent    = '×';
        delBtn.style.position = 'absolute';
        delBtn.style.top      = '2px';
        delBtn.style.right    = '6px';
        delBtn.style.border   = 'none';
        delBtn.style.borderRadius = '50%';
        delBtn.style.width    = '22px';
        delBtn.style.height   = '22px';
        delBtn.style.cursor   = 'pointer';
        delBtn.style.background = 'rgba(0,0,0,0.6)';
        delBtn.style.color    = '#fff';
        delBtn.style.fontSize = '16px';
        delBtn.style.lineHeight = '20px';
        delBtn.style.textAlign  = 'center';

        delBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            if (typeof onDelete === 'function') {
                onDelete();
            }
        });

        wrapper.appendChild(img);
        wrapper.appendChild(delBtn);
        return wrapper;
    }

    function renderGallery() {
        thumbsBox.innerHTML = "";
        previewItems        = [];

        const activeExistingCount = countExistingActive();
        const hasNew              = filesArray.length > 0;

        if (activeExistingCount === 0 && !hasNew) {
            resetPlaceholder();
            return;
        } else {
            showGallery();
        }

        // รูปเดิม
        existingImages.forEach((img, idx) => {
            if (img.deleted) return;

            const src = BASE + "/" + img.path; // <-- ใช้ BASE แทน /auction/
            const previewIndex = previewItems.length;
            previewItems.push({
                kind: 'existing',
                index: idx,
                src: src
            });

            const thumb = createThumbWrapper(src, previewIndex, () => {
                existingImages[idx].deleted = true;
                rebuildHiddenInputs();
                renderGallery();
            });
            thumbsBox.appendChild(thumb);
        });

        // รูปใหม่
        filesArray.forEach((file, fIdx) => {
            const previewIndex = previewItems.length;
            previewItems.push({
                kind: 'new',
                index: fIdx,
                src: null
            });

            const reader = new FileReader();
            reader.onload = (e) => {
                const src = e.target.result;
                previewItems[previewIndex].src = src;

                const thumb = createThumbWrapper(src, previewIndex, () => {
                    filesArray.splice(fIdx, 1);
                    syncFileInput();
                    renderGallery();
                });
                thumbsBox.appendChild(thumb);
            };
            reader.readAsDataURL(file);
        });

        const prevBtn = galleryPrevBtn();
        const nextBtn = galleryNextBtn();
        if (prevBtn && nextBtn) {
            prevBtn.onclick = () => {
                thumbsBox.scrollBy({ left: -150, behavior: 'smooth' });
            };
            nextBtn.onclick = () => {
                thumbsBox.scrollBy({ left: 150, behavior: 'smooth' });
            };
        }

        updateArrows();
    }

    function handleFiles(fileList) {
        const activeExisting = countExistingActive();
        let availableSlots   = MAX_TOTAL - activeExisting;

        if (availableSlots <= 0) {
            alert("มีรูปครบ " + MAX_TOTAL + " รูปแล้ว (รวมรูปเดิม) ไม่สามารถเพิ่มรูปใหม่ได้");
            return;
        }

        const incoming = Array.from(fileList);
        const baseArray = filesArray;
        const newFiles  = [];

        let dupNamesExisting = [];
        let dupNamesNew      = [];

        incoming.forEach(f => {
            const dupWithNewOld   = baseArray.some(ex => isSameFile(ex, f));
            const dupWithNewBatch = newFiles.some(ex => isSameFile(ex, f));
            const dupWithExisting = isDuplicateWithExisting(f);

            if (dupWithExisting) {
                dupNamesExisting.push(f.name);
                return;
            }
            if (dupWithNewOld || dupWithNewBatch) {
                dupNamesNew.push(f.name);
                return;
            }

            newFiles.push(f);
        });

        if (dupNamesExisting.length || dupNamesNew.length) {
            let msg = "";
            if (dupNamesExisting.length) {
                msg += "ไฟล์ต่อไปนี้ซ้ำกับรูปเดิมในประกาศ:\n- " +
                       dupNamesExisting.join("\n- ") + "\n";
            }
            if (dupNamesNew.length) {
                msg += (msg ? "\n" : "") +
                       "ไฟล์ต่อไปนี้ซ้ำกับรูปที่เลือกไว้แล้ว:\n- " +
                       dupNamesNew.join("\n- ");
            }
            alert(msg);
        }

        filesArray = filesArray.concat(newFiles);

        if (filesArray.length > availableSlots) {
            alert("สามารถเพิ่มรูปใหม่ได้สูงสุด " + availableSlots +
                  " รูป (รวมรูปทั้งหมดไม่เกิน " + MAX_TOTAL + ")");
            filesArray = filesArray.slice(0, availableSlots);
        }

        syncFileInput();
        renderGallery();
    }

    function openLightbox(index) {
        if (!previewItems.length) return;
        const item = previewItems[index];
        if (!item || !item.src) return;

        currentIndex   = index;
        lightboxImg.src = item.src;
        lightbox.classList.remove('hidden');
    }

    function closeLightbox() {
        lightbox.classList.add('hidden');
    }

    function showNext() {
        if (!previewItems.length) return;
        currentIndex = (currentIndex + 1) % previewItems.length;
        const item   = previewItems[currentIndex];
        if (item && item.src) {
            lightboxImg.src = item.src;
        }
    }

    function showPrev() {
        if (!previewItems.length) return;
        currentIndex = (currentIndex - 1 + previewItems.length) % previewItems.length;
        const item   = previewItems[currentIndex];
        if (item && item.src) {
            lightboxImg.src = item.src;
        }
    }

    lightboxNext.addEventListener('click', showNext);
    lightboxPrev.addEventListener('click', showPrev);
    lightboxClose.addEventListener('click', closeLightbox);
    lightboxBackdrop.addEventListener('click', closeLightbox);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeLightbox();
        }
    });

    uploadArea.addEventListener('click', () => {
        const activeExisting = countExistingActive();
        if (activeExisting >= MAX_TOTAL) {
            alert("มีรูปครบ " + MAX_TOTAL + " รูปแล้ว (รวมรูปเดิม) ไม่สามารถเพิ่มรูปใหม่ได้");
            return;
        }
        fileInput.click();
    });

    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        handleFiles(e.dataTransfer.files);
    });

    fileInput.addEventListener('change', () => {
        if (!fileInput.files.length) return;
        handleFiles(fileInput.files);
    });

    btnAddMore.addEventListener('click', () => {
        const activeExisting = countExistingActive();
        if (activeExisting >= MAX_TOTAL) {
            alert("มีรูปครบ " + MAX_TOTAL + " รูปแล้ว (รวมรูปเดิม) ไม่สามารถเพิ่มรูปใหม่ได้");
            return;
        }
        fileInput.click();
    });

    btnResetImages.addEventListener('click', () => {
        if (!confirm("ลบรูปทั้งหมด? (รวมทั้งรูปเดิม และรูปใหม่ทั้งหมด)")) return;

        filesArray = [];
        syncFileInput();

        existingImages.forEach(img => {
            img.deleted = true;
        });

        rebuildHiddenInputs();
        renderGallery();
    });

    const categorySelect      = document.getElementById('category');
    const customCategoryGroup = document.getElementById('custom-category-group');
    const customCategoryInput = document.getElementById('custom_category');

    if (categorySelect) {
        categorySelect.addEventListener('change', () => {
            if (categorySelect.value === 'other') {
                customCategoryGroup.style.display = 'block';
                customCategoryInput.required = true;
            } else {
                customCategoryGroup.style.display = 'none';
                customCategoryInput.required = false;
                customCategoryInput.value = "";
            }
        });
    }

    if (thumbsBox) {
        thumbsBox.addEventListener('scroll', updateArrows);
    }
    window.addEventListener('resize', updateArrows);

    const startDayInput = document.getElementById('start_day');
    const endDayInput   = document.getElementById('end_day');

    const startDayPicker = flatpickr(startDayInput, {
        dateFormat: "Y-m-d",
        minDate: "today",
        locale: "th",
        onChange: function (selectedDates) {
            if (selectedDates.length > 0) {
                endDayPicker.set('minDate', selectedDates[0]);
            }
        }
    });

    const endDayPicker = flatpickr(endDayInput, {
        dateFormat: "Y-m-d",
        minDate: "today",
        locale: "th"
    });

    flatpickr("#start_time", {
        enableTime: true,
        noCalendar: true,
        dateFormat: "H:i",
        time_24hr: true,
        minuteIncrement: 1
    });

    flatpickr("#end_time", {
        enableTime: true,
        noCalendar: true,
        dateFormat: "H:i",
        time_24hr: true,
        minuteIncrement: 1
    });

    (function init() {
        rebuildHiddenInputs();
        if (countExistingActive() > 0) {
            renderGallery();
        } else {
            resetPlaceholder();
        }
        updateArrows();
    })();
    </script>

</body>

</html>
