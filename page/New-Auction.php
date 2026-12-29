<?php
    ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// page/New-Auction.php

// base URL ของเว็บ (ตอนนี้โปรเจกต์อยู่ที่ root htdocs)
$base = '';

// เชื่อม DB + session + เช็คล็อกอิน
include __DIR__ . "/../server/server.php";
include __DIR__ . "/../server/auth/login_required.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Auction</title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>

<body>

    <?php include __DIR__ . '/../server/DB/header.php'; ?>

    <section class="new-auction">
        <div class="container">
            <div class="title">
                <h1>สร้างประมูลใหม่</h1>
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
                  action="<?= $base ?>/server/DB/create_auction.php"
                  method="POST"
                  enctype="multipart/form-data">

                <!-- พื้นที่อัปโหลดก่อนเลือกรูป -->
                <div class="items-add" id="upload-area">
                    <div class="img" id="preview-box">
                        <div class="placeholder-icon"></div>
                        <h3 class="placeholder-text">เพิ่มรูปภาพ<br>หรือลากแล้ววาง</h3>
                    </div>
                </div>

                <!-- input file จริง -->
                <input type="file"
                       name="images[]"
                       id="image-input"
                       accept="image/*"
                       style="display:none;"
                       multiple
                       required>

                <!-- แกลเลอรี่หลังเลือกแล้ว (ซ่อนไว้ก่อน) -->
                <div id="gallery-container" style="display:none;">
                    <div class="product-gallery-wrap product-gallery-wrap-flex input-product">
                        <button type="button" class="gallery-arrow gallery-prev btn-prev-left">&#10094;</button>

                        <div class="product-gallery gallery-thumb" id="thumbs-box">
                            <!-- ใส่รูปด้วย JS -->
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

                <div class="input-group">
                    <label>ชื่อสินค้า</label>
                    <input type="text" name="item_name" required>
                </div>

                <div class="input-group">
                    <label>รายละเอียด</label>
                    <textarea name="description" rows="4"></textarea>
                </div>

                <div class="input-group">
                    <label>หมวดหมู่</label>
                    <select id="category" name="category" required>
                        <option value="" disabled selected>เลือกหมวดหมู่</option>
                        <option value="electronics">อิเล็กทรอนิกส์ / Gadget</option>
                        <option value="cars">รถยนต์ / อะไหล่</option>
                        <option value="motorcycle">มอเตอร์ไซค์ / อะไหล่</option>
                        <option value="phone">โทรศัพท์ / แท็บเล็ต</option>
                        <option value="computer">คอมพิวเตอร์ / อุปกรณ์เสริม</option>
                        <option value="fashion">เสื้อผ้า / แฟชั่น</option>
                        <option value="collectible">ของสะสม / โมเดล</option>
                        <option value="home_living">ของใช้ในบ้าน</option>
                        <option value="sport">กีฬา / งานอดิเรก</option>
                        <option value="other">อื่น ๆ (ระบุเอง)</option>
                    </select>
                </div>

                <!-- ช่องให้ใส่หมวดหมู่เอง ตอนเลือก "อื่น ๆ" -->
                <div class="input-group" id="custom-category-group" style="display:none;">
                    <label>ระบุหมวดหมู่</label>
                    <input
                        type="text"
                        name="custom_category"
                        id="custom_category"
                        placeholder="เช่น เครื่องเสียงรถยนต์, ของแต่ง JDM ฯลฯ"
                    >
                </div>

                <div class="input-group">
                    <label>สภาพ</label>
                    <select name="item_condition" required>
                        <option>ใหม่</option>
                        <option>มือสอง-สภาพใหม่</option>
                        <option>มือสอง-สภาพพอใช้</option>
                        <option>ใช้งานไม่ได้</option>
                    </select>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>ราคาเริ่มต้น (฿)</label>
                        <input required type="number" step="1" min="1" name="start_price">
                    </div>
                    <div class="input-group">
                        <label>บิดขั้นต่ำ (฿)</label>
                        <input required type="number" step="1" min="1" name="bid_step" value="10">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>ซื้อทันที (฿, ว่างได้)</label>
                        <input type="number" step="1" min="1" name="buy_now_price">
                    </div>
                    <div class="input-group">
                        <label>ราคาขั้นต่ำ (฿, ว่างได้)</label>
                        <input type="number" step="1" min="1" name="reserve_price">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>วันที่เริ่ม</label>
                        <input required type="text" id="start_day" name="start_day" class="date-input"
                               placeholder="เลือกวันที่เริ่ม">
                    </div>
                    <div class="input-group">
                        <label>เวลาเริ่ม</label>
                        <input required type="text" id="start_time" name="start_time" class="time-input"
                               placeholder="เลือกเวลาเริ่ม">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>วันที่สิ้นสุด</label>
                        <input required type="text" id="end_day" name="end_day" class="date-input"
                               placeholder="เลือกวันที่สิ้นสุด">
                    </div>
                    <div class="input-group">
                        <label>เวลาสิ้นสุด</label>
                        <input required type="text" id="end_time" name="end_time" class="time-input"
                               placeholder="เลือกเวลาสิ้นสุด">
                    </div>
                </div>

                <div class="input-group">
                    <label>ป้องกันการสไนป์ (นาที)</label>
                    <input required type="number" step="1" min="0" name="anti_snipe_minutes" value="1">
                </div>

                <button class="btn-form" type="submit" name="new_auction">สร้าง</button>
            </form>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/th.js"></script>

    <script>
        const uploadArea      = document.getElementById('upload-area');
        const previewBox      = document.getElementById('preview-box');
        const fileInput       = document.getElementById('image-input');
        const galleryContainer= document.getElementById('gallery-container');
        const thumbsBox       = document.getElementById('thumbs-box');

        const btnAddMore      = document.getElementById('btn-add-more');
        const btnResetImages  = document.getElementById('btn-reset-images');

        const galleryPrevBtn  = () => document.querySelector('#gallery-container .gallery-prev');
        const galleryNextBtn  = () => document.querySelector('#gallery-container .gallery-next');

        const btnPrev = galleryPrevBtn();
        const btnNext = galleryNextBtn();
        const gallery = thumbsBox;

        function updateArrows() {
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
        const lightbox          = document.getElementById('lightbox');
        const lightboxImg       = document.querySelector('.lightbox-image');
        const lightboxPrev      = document.querySelector('.lightbox-prev');
        const lightboxNext      = document.querySelector('.lightbox-next');
        const lightboxClose     = document.querySelector('.lightbox-close');
        const lightboxBackdrop  = document.querySelector('.lightbox-backdrop');

        let filesArray    = [];
        let previewUrls   = [];
        let currentIndex  = 0;
        let appendMode    = false;

        function showUploadArea() {
            uploadArea.style.display       = 'block';
            galleryContainer.style.display = 'none';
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

        function isSameFile(a, b) {
            return a.name === b.name &&
                   a.size === b.size &&
                   a.lastModified === b.lastModified;
        }

        function syncFileInput() {
            const dt = new DataTransfer();
            filesArray.forEach(f => dt.items.add(f));
            fileInput.files = dt.files;
        }

        function renderGallery() {
            if (!filesArray.length) {
                filesArray  = [];
                previewUrls = [];
                fileInput.value = "";
                resetPlaceholder();
                return;
            }

            previewUrls       = [];
            thumbsBox.innerHTML = "";

            filesArray.forEach((file, idx) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    const url = e.target.result;
                    previewUrls[idx] = url;

                    const wrapper = document.createElement('div');
                    wrapper.classList.add('thumb-item');
                    wrapper.style.position = 'relative';
                    wrapper.style.display  = 'inline-block';

                    const img = document.createElement('img');
                    img.src = url;
                    img.classList.add('product-img');
                    img.style.width        = '220px';
                    img.style.height       = '220px';
                    img.style.objectFit    = 'cover';
                    img.style.borderRadius = '12px';
                    img.style.margin       = '5px';
                    img.style.cursor       = 'pointer';

                    img.addEventListener('click', () => {
                        openLightbox(idx);
                    });

                    const delBtn = document.createElement('button');
                    delBtn.type          = 'button';
                    delBtn.textContent   = '×';
                    delBtn.style.position= 'absolute';
                    delBtn.style.top     = '2px';
                    delBtn.style.right   = '6px';
                    delBtn.style.border  = 'none';
                    delBtn.style.borderRadius = '50%';
                    delBtn.style.width   = '22px';
                    delBtn.style.height  = '22px';
                    delBtn.style.cursor  = 'pointer';
                    delBtn.style.background = 'rgba(0,0,0,0.6)';
                    delBtn.style.color   = '#fff';
                    delBtn.style.fontSize= '16px';
                    delBtn.style.lineHeight= '20px';
                    delBtn.style.textAlign = 'center';

                    delBtn.addEventListener('click', (event) => {
                        event.stopPropagation();
                        deleteImage(idx);
                    });

                    wrapper.appendChild(img);
                    wrapper.appendChild(delBtn);
                    thumbsBox.appendChild(wrapper);
                };
                reader.readAsDataURL(file);
            });

            showGallery();

            const prevBtnLocal = btnPrev || galleryPrevBtn();
            const nextBtnLocal = btnNext || galleryNextBtn();

            if (prevBtnLocal && nextBtnLocal) {
                prevBtnLocal.onclick = () => {
                    thumbsBox.scrollBy({ left: -150, behavior: 'smooth' });
                };
                nextBtnLocal.onclick = () => {
                    thumbsBox.scrollBy({ left: 150, behavior: 'smooth' });
                };
            }

            updateArrows();
        }

        function handleFiles(fileList) {
            const incoming = Array.from(fileList);

            const existing = appendMode ? filesArray : [];
            const newFiles = [];

            incoming.forEach(f => {
                const dupInExisting = existing.some(ex => isSameFile(ex, f));
                const dupInNew      = newFiles.some(ex => isSameFile(ex, f));

                if (!dupInExisting && !dupInNew) {
                    newFiles.push(f);
                }
            });

            const dupCount = incoming.length - newFiles.length;
            if (dupCount > 0) {
                alert(`มีรูปซ้ำ ${dupCount} รูป ระบบจะไม่เพิ่มรูปซ้ำ`);
            }

            if (appendMode) {
                filesArray = filesArray.concat(newFiles);
            } else {
                filesArray = newFiles;
            }

            if (filesArray.length > 15) {
                alert("สามารถเพิ่มรูปได้สูงสุด 15 รูปเท่านั้น");
                filesArray = filesArray.slice(0, 15);
            }

            syncFileInput();
            renderGallery();
            appendMode = false;
        }

        function deleteImage(index) {
            filesArray.splice(index, 1);
            syncFileInput();
            renderGallery();
        }

        uploadArea.addEventListener('click', () => {
            appendMode = false;
            fileInput.click();
        });

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            appendMode = false;
            handleFiles(e.dataTransfer.files);
        });

        fileInput.addEventListener('change', () => {
            if (!fileInput.files.length) return;
            handleFiles(fileInput.files);
        });

        btnAddMore.addEventListener('click', () => {
            appendMode = true;
            fileInput.click();
        });

        btnResetImages.addEventListener('click', () => {
            if (!confirm("ลบรูปทั้งหมด?")) return;
            filesArray   = [];
            previewUrls  = [];
            fileInput.value = "";
            resetPlaceholder();
        });

        function openLightbox(index) {
            if (!previewUrls.length) return;
            currentIndex    = index;
            lightboxImg.src = previewUrls[currentIndex];
            lightbox.classList.remove('hidden');
        }

        function closeLightbox() {
            lightbox.classList.add('hidden');
        }

        function showNext() {
            if (!previewUrls.length) return;
            currentIndex = (currentIndex + 1) % previewUrls.length;
            lightboxImg.src = previewUrls[currentIndex];
        }

        function showPrev() {
            if (!previewUrls.length) return;
            currentIndex = (currentIndex - 1 + previewUrls.length) % previewUrls.length;
            lightboxImg.src = previewUrls[currentIndex];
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

        // ------ แสดง/ซ่อนช่อง "ระบุหมวดหมู่เอง" ------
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

        // date pickers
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

        // time pickers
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

        updateArrows();
    </script>

</body>

</html>
