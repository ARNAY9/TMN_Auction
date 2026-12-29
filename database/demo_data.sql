-- ข้อมูล demo ของ AuctionTNM (import ผ่าน phpMyAdmin)
-- บัญชี: demo_buyer, demo_seller, demo_ploy, demo_ton, demo_mali, demo_bank   รหัสผ่านทุกบัญชี: demo1234
--
-- * แก้และลบเฉพาะข้อมูลของบัญชี demo_ ทั้ง 6 บัญชี และการบิด/ผู้ชนะในประมูลของบัญชีเหล่านี้
-- * import ซ้ำได้: จะล้าง demo ชุดเก่าแล้วสร้างใหม่ เวลาประมูลเริ่มนับใหม่จากตอนที่ import
-- * ถ้ามีคนจริงบิดค้างอยู่ในประมูล demo การ import ซ้ำหรือลบ จะไม่คืนเงินในกระเป๋าให้
-- * ต้องอัปโหลดโฟลเดอร์ assets/demo ขึ้นโฮสต์ด้วย ไม่งั้นรูปจะไม่ขึ้น

SET NAMES utf8mb4;
START TRANSACTION;

-- เวลาไทย (เวลาเซิร์ฟเวอร์ฐานข้อมูลอาจเป็นโซนอื่น)
SET @now = UTC_TIMESTAMP() + INTERVAL 7 HOUR;

-- ---------- ล้าง demo ชุดเก่า ----------
DELETE FROM bids            WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank') OR Auction_ID IN (SELECT Auction_ID FROM auctions WHERE Created_BY IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank'));
DELETE FROM auction_winners WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank') OR Auction_ID IN (SELECT Auction_ID FROM auctions WHERE Created_BY IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank'));
DELETE FROM buy_now_history WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank') OR Auction_ID IN (SELECT Auction_ID FROM auctions WHERE Created_BY IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank'));
DELETE FROM notifications   WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
DELETE FROM topup           WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
DELETE FROM withdraw        WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
DELETE FROM auctions        WHERE Created_BY IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
DELETE FROM users           WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');

-- ---------- ผู้ใช้ ----------
INSERT INTO users
  (UserName, Email, Password, First_Name, Last_Name, Phone, Birthdate, Address, Subdistrict, District, Province, Country, Profile_Image, Wallet)
VALUES
  ('demo_seller', 'demo_seller@example.com', '$2y$10$pKZQcwJnnntoljNdHBuoPO8hq6KWnHGEnykcInIjtmwBV79MvOzT6', 'สมชาย', 'ใจดี', '0000000000', '1990-04-12', '99/9 (ที่อยู่ตัวอย่าง)', 'สีลม', 'บางรัก', 'กรุงเทพมหานคร', 'ไทย', 'assets/demo/avatar.png', 8000),
  ('demo_buyer', 'demo_buyer@example.com', '$2y$10$pKZQcwJnnntoljNdHBuoPO8hq6KWnHGEnykcInIjtmwBV79MvOzT6', 'กานต์', 'ทดลอง', '0000000000', '1998-08-20', '99/9 (ที่อยู่ตัวอย่าง)', 'สุเทพ', 'เมืองเชียงใหม่', 'เชียงใหม่', 'ไทย', 'assets/demo/avatar.png', 27970),
  ('demo_ploy', 'demo_ploy@example.com', '$2y$10$pKZQcwJnnntoljNdHBuoPO8hq6KWnHGEnykcInIjtmwBV79MvOzT6', 'พลอย', 'ตัวอย่าง', '0000000000', '1995-01-05', '99/9 (ที่อยู่ตัวอย่าง)', 'ในเมือง', 'เมืองขอนแก่น', 'ขอนแก่น', 'ไทย', 'assets/demo/avatar.png', 26110),
  ('demo_ton', 'demo_ton@example.com', '$2y$10$pKZQcwJnnntoljNdHBuoPO8hq6KWnHGEnykcInIjtmwBV79MvOzT6', 'ต้น', 'สาธิต', '0000000000', '1993-11-30', '99/9 (ที่อยู่ตัวอย่าง)', 'คอหงส์', 'หาดใหญ่', 'สงขลา', 'ไทย', 'assets/demo/avatar.png', 10560),
  ('demo_mali', 'demo_mali@example.com', '$2y$10$pKZQcwJnnntoljNdHBuoPO8hq6KWnHGEnykcInIjtmwBV79MvOzT6', 'มะลิ', 'จำลอง', '0000000000', '1997-06-18', '99/9 (ที่อยู่ตัวอย่าง)', 'ในเมือง', 'เมืองนครราชสีมา', 'นครราชสีมา', 'ไทย', 'assets/demo/avatar.png', 14370),
  ('demo_bank', 'demo_bank@example.com', '$2y$10$pKZQcwJnnntoljNdHBuoPO8hq6KWnHGEnykcInIjtmwBV79MvOzT6', 'แบงค์', 'สมมติ', '0000000000', '1991-02-09', '99/9 (ที่อยู่ตัวอย่าง)', 'แสนสุข', 'เมืองชลบุรี', 'ชลบุรี', 'ไทย', 'assets/demo/avatar.png', 18800);

-- ---------- 1. เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว', 'อาร์มแชร์นั่งสบาย ผ้าไม่ขาด ไม่มีกลิ่น\nนัดรับหรือส่งในเขตเมืองได้', 'home_living', 'มือสอง-สภาพใหม่',
   1500, 100, NULL, 2000, @now - INTERVAL 43200 MINUTE, @now - INTERVAL 34560 MINUTE, 1, '["assets/demo/armchair.png"]', 'demo_ploy', 1);
SET @a1 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a1, 'demo_ton', 1700, @now - INTERVAL 41760 MINUTE),
  (@a1, 'demo_mali', 2100, @now - INTERVAL 38880 MINUTE),
  (@a1, 'demo_bank', 2400, @now - INTERVAL 36000 MINUTE),
  (@a1, 'demo_mali', 2900, @now - INTERVAL 34740 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a1, 'demo_mali', 2900, @now - INTERVAL 34560 MINUTE);

-- ---------- 2. แท็บเล็ต 11 นิ้ว พร้อมปากกา ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('แท็บเล็ต 11 นิ้ว พร้อมปากกา', 'ความจุ 128GB จอไม่มีรอย แบตเตอรี่ 96%\nแถมปากกาและเคส', 'phone', 'มือสอง-สภาพใหม่',
   6000, 200, 13900, 9000, @now - INTERVAL 40320 MINUTE, @now - INTERVAL 30240 MINUTE, 3, '["assets/demo/tablet.png"]', 'demo_seller', 1);
SET @a2 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a2, 'demo_buyer', 6500, @now - INTERVAL 38880 MINUTE),
  (@a2, 'demo_bank', 7800, @now - INTERVAL 37440 MINUTE),
  (@a2, 'demo_ton', 9000, @now - INTERVAL 34560 MINUTE),
  (@a2, 'demo_bank', 9800, @now - INTERVAL 31680 MINUTE),
  (@a2, 'demo_buyer', 10600, @now - INTERVAL 30300 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a2, 'demo_buyer', 10600, @now - INTERVAL 30240 MINUTE);

-- ---------- 3. ลูกบาสเกตบอล เบอร์ 7 หนัง PU ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('ลูกบาสเกตบอล เบอร์ 7 หนัง PU', 'ลูกบาสขนาดมาตรฐานเบอร์ 7 เล่นได้ทั้งในร่มและกลางแจ้ง\nแถมที่สูบลม', 'sport', 'ใหม่',
   300, 20, NULL, NULL, @now - INTERVAL 36000 MINUTE, @now - INTERVAL 28800 MINUTE, 1, '["assets/demo/basketball.png"]', 'demo_ton', 1);
SET @a3 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a3, 'demo_mali', 340, @now - INTERVAL 34560 MINUTE),
  (@a3, 'demo_ploy', 420, @now - INTERVAL 31680 MINUTE),
  (@a3, 'demo_mali', 480, @now - INTERVAL 29160 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a3, 'demo_mali', 480, @now - INTERVAL 28800 MINUTE);

-- ---------- 4. เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้ ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้', 'เล่นได้ 33/45 รอบ หัวเข็มเปลี่ยนใหม่\nมีรอยที่ฝาครอบเล็กน้อย', 'collectible', 'มือสอง-สภาพพอใช้',
   3000, 100, NULL, 4000, @now - INTERVAL 31680 MINUTE, @now - INTERVAL 23040 MINUTE, 2, '["assets/demo/turntable.png"]', 'demo_seller', 1);
SET @a4 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a4, 'demo_ploy', 3300, @now - INTERVAL 30240 MINUTE),
  (@a4, 'demo_bank', 4100, @now - INTERVAL 28800 MINUTE),
  (@a4, 'demo_ton', 4800, @now - INTERVAL 25920 MINUTE),
  (@a4, 'demo_ploy', 5500, @now - INTERVAL 24480 MINUTE),
  (@a4, 'demo_bank', 6200, @now - INTERVAL 23160 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a4, 'demo_bank', 6200, @now - INTERVAL 23040 MINUTE);

-- ---------- 5. เครื่องชงกาแฟ แรงดัน 15 บาร์ ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('เครื่องชงกาแฟ แรงดัน 15 บาร์', 'ใช้งาน 4 เดือน ล้างตะกรันแล้ว\nแถมก้านชง 2 ขนาด', 'home_living', 'มือสอง-สภาพใหม่',
   1800, 100, 3990, NULL, @now - INTERVAL 27360 MINUTE, @now - INTERVAL 24480 MINUTE, 1, '["assets/demo/coffeemaker.png"]', 'demo_mali', 1);
SET @a5 = LAST_INSERT_ID();
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a5, 'demo_ploy', 3990, @now - INTERVAL 24480 MINUTE);
INSERT INTO buy_now_history (Auction_ID, UserName, Price, Created_at) VALUES (@a5, 'demo_ploy', 3990, @now - INTERVAL 24480 MINUTE);

-- ---------- 6. เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม', 'เป้ผ้ากันน้ำ มีช่องใส่โน้ตบุ๊ก 15 นิ้ว\nซิป 2 ทาง สายสะพายปรับได้', 'fashion', 'ใหม่',
   700, 50, NULL, 1000, @now - INTERVAL 24480 MINUTE, @now - INTERVAL 17280 MINUTE, 1, '["assets/demo/backpack.png"]', 'demo_bank', 1);
SET @a6 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a6, 'demo_buyer', 800, @now - INTERVAL 23040 MINUTE),
  (@a6, 'demo_ton', 950, @now - INTERVAL 21600 MINUTE),
  (@a6, 'demo_buyer', 1150, @now - INTERVAL 18720 MINUTE),
  (@a6, 'demo_ton', 1350, @now - INTERVAL 17520 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a6, 'demo_ton', 1350, @now - INTERVAL 17280 MINUTE);

-- ---------- 7. แว่นกันแดด เลนส์โพลาไรซ์ ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('แว่นกันแดด เลนส์โพลาไรซ์', 'กรอบดำด้าน เลนส์ตัดแสงสะท้อน UV400\nพร้อมกล่องและผ้าเช็ด', 'fashion', 'ใหม่',
   450, 20, 1290, NULL, @now - INTERVAL 20160 MINUTE, @now - INTERVAL 14400 MINUTE, 1, '["assets/demo/sunglasses.png"]', 'demo_ploy', 1);
SET @a7 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a7, 'demo_mali', 490, @now - INTERVAL 18720 MINUTE),
  (@a7, 'demo_bank', 650, @now - INTERVAL 17280 MINUTE),
  (@a7, 'demo_buyer', 780, @now - INTERVAL 14700 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a7, 'demo_buyer', 780, @now - INTERVAL 14400 MINUTE);

-- ---------- 8. ล้อแม็กซ์ 18 นิ้ว ลาย 5 ก้าน (ชุด 4 วง) ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('ล้อแม็กซ์ 18 นิ้ว ลาย 5 ก้าน (ชุด 4 วง)', 'ล้อแม็กซ์ 18 นิ้ว ครบชุด 4 วง\nมีรอยขีดข่วนตามการใช้งาน ไม่คด ไม่ร้าว', 'cars', 'มือสอง-สภาพพอใช้',
   6000, 200, NULL, NULL, @now - INTERVAL 11520 MINUTE, @now - INTERVAL 4320 MINUTE, 1, '["assets/demo/wheel.png"]', 'demo_seller', 1);
SET @a8 = LAST_INSERT_ID();

-- ---------- 9. หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L', 'หมวกกันน็อกเต็มใบ ใช้งาน 3 ครั้ง\nชิลด์ใส ไม่มีรอย ไม่เคยตกกระแทก', 'motorcycle', 'มือสอง-สภาพใหม่',
   800, 50, NULL, 2500, @now - INTERVAL 10080 MINUTE, @now - INTERVAL 2880 MINUTE, 1, '["assets/demo/helmet.png"]', 'demo_ploy', 1);
SET @a9 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a9, 'demo_ton', 900, @now - INTERVAL 8640 MINUTE),
  (@a9, 'demo_buyer', 1200, @now - INTERVAL 4320 MINUTE);

-- ---------- 10. กีตาร์โปร่ง ไม้สปรูซ พร้อมกระเป๋า ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('กีตาร์โปร่ง ไม้สปรูซ พร้อมกระเป๋า', 'กีตาร์โปร่งเสียงดี เปลี่ยนสายใหม่แล้ว\nแถมกระเป๋าและปิ๊ก 3 อัน', 'sport', 'มือสอง-สภาพใหม่',
   4500, 100, 4500, NULL, @now - INTERVAL 7200 MINUTE, @now - INTERVAL 2880 MINUTE, 1, '["assets/demo/guitar.png"]', 'demo_seller', 1);
SET @a10 = LAST_INSERT_ID();
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a10, 'demo_ploy', 4500, @now - INTERVAL 2880 MINUTE);
INSERT INTO buy_now_history (Auction_ID, UserName, Price, Created_at) VALUES (@a10, 'demo_ploy', 4500, @now - INTERVAL 2880 MINUTE);

-- ---------- 11. นาฬิกาข้อมือผู้ชาย สายหนังแท้ ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('นาฬิกาข้อมือผู้ชาย สายหนังแท้', 'หน้าปัดสีดำ 40 มม. กันน้ำ 50 เมตร\nรับประกัน 1 ปี', 'fashion', 'ใหม่',
   1500, 100, 4900, NULL, @now + INTERVAL 4320 MINUTE, @now + INTERVAL 47520 MINUTE, 2, '["assets/demo/watch.png"]', 'demo_ton', 0);
SET @a11 = LAST_INSERT_ID();

-- ---------- 12. จักรยานเสือหมอบ เฟรมอะลูมิเนียม ไซซ์ 52 ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('จักรยานเสือหมอบ เฟรมอะลูมิเนียม ไซซ์ 52', 'เสือหมอบเฟรมอะลูมิเนียม เกียร์ 16 สปีด\nเหมาะกับความสูง 165-175 ซม.', 'sport', 'มือสอง-สภาพใหม่',
   7500, 250, 15000, 9000, @now + INTERVAL 1440 MINUTE, @now + INTERVAL 44640 MINUTE, 5, '["assets/demo/bicycle.png"]', 'demo_seller', 0);
SET @a12 = LAST_INSERT_ID();

-- ---------- 13. รองเท้าผ้าใบ สีขาว-ฟ้า ไซซ์ 42 ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('รองเท้าผ้าใบ สีขาว-ฟ้า ไซซ์ 42', 'รองเท้าผ้าใบพื้นนุ่ม น้ำหนักเบา\nไซซ์ EU 42 / 27 ซม.', 'fashion', 'ใหม่',
   900, 50, 2500, NULL, @now - INTERVAL 2880 MINUTE, @now + INTERVAL 30240 MINUTE, 1, '["assets/demo/sneaker.png"]', 'demo_ton', 0);
SET @a13 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a13, 'demo_ploy', 950, @now - INTERVAL 1800 MINUTE),
  (@a13, 'demo_buyer', 1050, @now - INTERVAL 1200 MINUTE);

-- ---------- 14. หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ', 'หุ่นยนต์ไขลานเดินได้จริง สีไม่ลอก\nของสะสมส่วนตัว', 'collectible', 'มือสอง-สภาพใหม่',
   900, 50, NULL, NULL, @now - INTERVAL 12960 MINUTE, @now - INTERVAL 5760 MINUTE, 2, '["assets/demo/robot.png"]', 'demo_ton', 1);
SET @a14 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a14, 'demo_ploy', 1000, @now - INTERVAL 11520 MINUTE),
  (@a14, 'demo_bank', 1300, @now - INTERVAL 10080 MINUTE),
  (@a14, 'demo_mali', 1650, @now - INTERVAL 8640 MINUTE),
  (@a14, 'demo_bank', 1900, @now - INTERVAL 7200 MINUTE),
  (@a14, 'demo_mali', 2250, @now - INTERVAL 5820 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a14, 'demo_mali', 2250, @now - INTERVAL 5760 MINUTE);

-- ---------- 15. โมเดลรถแข่ง สเกล 1:18 สีเหลือง ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('โมเดลรถแข่ง สเกล 1:18 สีเหลือง', 'โมเดลโลหะ เปิดประตูและฝากระโปรงได้\nกล่องครบ ไม่เคยตั้งโชว์', 'collectible', 'ใหม่',
   1000, 100, NULL, 1500, @now - INTERVAL 8640 MINUTE, @now - INTERVAL 1440 MINUTE, 2, '["assets/demo/racecar.png"]', 'demo_seller', 1);
SET @a15 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a15, 'demo_ploy', 1200, @now - INTERVAL 7200 MINUTE),
  (@a15, 'demo_ton', 1600, @now - INTERVAL 5760 MINUTE),
  (@a15, 'demo_buyer', 2100, @now - INTERVAL 1560 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a15, 'demo_buyer', 2100, @now - INTERVAL 1440 MINUTE);

-- ---------- 16. จอยเกมไร้สาย สีขาว ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('จอยเกมไร้สาย สีขาว', 'เชื่อมต่อบลูทูธหรือสาย USB-C\nใช้ได้กับคอมพิวเตอร์และมือถือ', 'electronics', 'ใหม่',
   700, 50, 1590, NULL, @now - INTERVAL 5760 MINUTE, @now - INTERVAL 2880 MINUTE, 1, '["assets/demo/gamepad.png"]', 'demo_seller', 1);
SET @a16 = LAST_INSERT_ID();
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a16, 'demo_ton', 1590, @now - INTERVAL 2880 MINUTE);
INSERT INTO buy_now_history (Auction_ID, UserName, Price, Created_at) VALUES (@a16, 'demo_ton', 1590, @now - INTERVAL 2880 MINUTE);

-- ---------- 17. โคมไฟตั้งโต๊ะ สไตล์วินเทจ ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('โคมไฟตั้งโต๊ะ สไตล์วินเทจ', 'โคมไฟโลหะสีแดง ปรับระดับได้\nใช้หลอดขั้ว E27 (แถมหลอด LED 1 ดวง)', 'home_living', 'ใหม่',
   350, 20, 890, NULL, @now - INTERVAL 1440 MINUTE, @now + INTERVAL 43200 MINUTE, 1, '["assets/demo/lamp.png"]', 'demo_ploy', 0);
SET @a17 = LAST_INSERT_ID();

-- ---------- 18. โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB', 'น้ำหนัก 1.3 กก. แบตเตอรี่ใช้งานได้ 8 ชั่วโมง\nลงระบบใหม่พร้อมใช้', 'computer', 'มือสอง-สภาพใหม่',
   9000, 300, 19900, 12000, @now - INTERVAL 8640 MINUTE, @now - INTERVAL 1440 MINUTE, 5, '["assets/demo/laptop.png"]', 'demo_bank', 1);
SET @a18 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a18, 'demo_ploy', 9500, @now - INTERVAL 7200 MINUTE),
  (@a18, 'demo_ton', 11000, @now - INTERVAL 5760 MINUTE),
  (@a18, 'demo_buyer', 12500, @now - INTERVAL 4320 MINUTE),
  (@a18, 'demo_ploy', 13800, @now - INTERVAL 2880 MINUTE),
  (@a18, 'demo_buyer', 15200, @now - INTERVAL 1500 MINUTE);
INSERT INTO auction_winners (Auction_ID, UserName, Price, Created_at) VALUES (@a18, 'demo_buyer', 15200, @now - INTERVAL 1440 MINUTE);

-- ---------- 19. สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB', 'แบตเตอรี่ 94% เครื่องไม่เคยซ่อม\nอุปกรณ์ครบกล่อง (รายการนี้ใกล้หมดเวลา)', 'phone', 'มือสอง-สภาพใหม่',
   8000, 200, 16000, NULL, @now - INTERVAL 4320 MINUTE, @now + INTERVAL 180 MINUTE, 3, '["assets/demo/phone.png"]', 'demo_seller', 0);
SET @a19 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a19, 'demo_ton', 8500, @now - INTERVAL 2880 MINUTE),
  (@a19, 'demo_ploy', 9200, @now - INTERVAL 1440 MINUTE),
  (@a19, 'demo_ton', 10000, @now - INTERVAL 300 MINUTE);

-- ---------- 20. คีย์บอร์ด Mechanical 65% Hot-swap ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('คีย์บอร์ด Mechanical 65% Hot-swap', 'คีย์บอร์ดไร้สาย 3 โหมด เปลี่ยนสวิตช์ได้\nใช้งาน 2 เดือน', 'computer', 'มือสอง-สภาพใหม่',
   1200, 50, 3500, 2000, @now - INTERVAL 2880 MINUTE, @now + INTERVAL 20160 MINUTE, 2, '["assets/demo/keyboard.png"]', 'demo_ploy', 0);
SET @a20 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a20, 'demo_buyer', 1300, @now - INTERVAL 1680 MINUTE),
  (@a20, 'demo_ton', 1500, @now - INTERVAL 1080 MINUTE);

-- ---------- 21. กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm', 'กล้องฟิล์มทำงานปกติ วัดแสงตรง\nเลนส์ใส ไม่มีฝ้า มีรอยถลอกที่ตัวกล้องเล็กน้อย', 'collectible', 'มือสอง-สภาพพอใช้',
   2500, 100, 6500, NULL, @now - INTERVAL 1440 MINUTE, @now + INTERVAL 43200 MINUTE, 2, '["assets/demo/camera.png"]', 'demo_seller', 0);
SET @a21 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a21, 'demo_ploy', 2700, @now - INTERVAL 900 MINUTE),
  (@a21, 'demo_buyer', 3000, @now - INTERVAL 540 MINUTE),
  (@a21, 'demo_ploy', 3400, @now - INTERVAL 120 MINUTE);

-- ---------- 22. หูฟังไร้สายครอบหู ตัดเสียงรบกวน ----------
INSERT INTO auctions
  (Item_Name, Description, Category, Item_Condition, Start_Price, Bid_Step, Buy_Now_Price, Reserve_Price, Start_Time, End_Time, Anti_Snipe_Minutes, Images_Path, Created_BY, Result_Processed)
VALUES
  ('หูฟังไร้สายครอบหู ตัดเสียงรบกวน', 'หูฟังบลูทูธ 5.3 ตัดเสียงรบกวน ANC\nแบตเตอรี่ใช้งานได้ 40 ชั่วโมง ประกันศูนย์ 1 ปี', 'electronics', 'ใหม่',
   1500, 100, 4990, 2000, @now - INTERVAL 720 MINUTE, @now + INTERVAL 43200 MINUTE, 1, '["assets/demo/headphones.png"]', 'demo_seller', 0);
SET @a22 = LAST_INSERT_ID();
INSERT INTO bids (Auction_ID, UserName, Bid_Amount, Created_at) VALUES
  (@a22, 'demo_ton', 1700, @now - INTERVAL 600 MINUTE),
  (@a22, 'demo_ploy', 2000, @now - INTERVAL 420 MINUTE),
  (@a22, 'demo_buyer', 2300, @now - INTERVAL 60 MINUTE);

-- ---------- เติมเงิน / ถอนเงิน ----------
INSERT INTO topup (UserName, Amount, Created_at) VALUES
  ('demo_seller', 10000, @now - INTERVAL 44640 MINUTE),
  ('demo_buyer', 40000, @now - INTERVAL 44640 MINUTE),
  ('demo_ploy', 30000, @now - INTERVAL 44640 MINUTE),
  ('demo_ton', 25000, @now - INTERVAL 44640 MINUTE),
  ('demo_mali', 20000, @now - INTERVAL 44640 MINUTE),
  ('demo_bank', 25000, @now - INTERVAL 44640 MINUTE),
  ('demo_buyer', 15000, @now - INTERVAL 5760 MINUTE),
  ('demo_ploy', 8000, @now - INTERVAL 4320 MINUTE),
  ('demo_buyer', 5000, @now - INTERVAL 360 MINUTE);
INSERT INTO withdraw (UserName, Amount, Status, Created_at) VALUES
  ('demo_seller', 2000, 'success', @now - INTERVAL 1440 MINUTE);

-- ---------- แจ้งเตือน ----------
INSERT INTO notifications (UserName, Message, Link, Is_Read, Created_At) VALUES
  ('demo_ploy', 'สร้างประมูลสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 43212 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ที่ราคา ฿1,700.00', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 41760 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ราคา ฿1,700.00', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 41760 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 40332 MINUTE),
  ('demo_mali', 'คุณบิดสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ที่ราคา ฿2,100.00', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 38880 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ราคา ฿2,100.00', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 38880 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" (ราคาใหม่ ฿2,100.00)', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 38880 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ที่ราคา ฿6,500.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 38880 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ราคา ฿6,500.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 38880 MINUTE),
  ('demo_bank', 'คุณบิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ที่ราคา ฿7,800.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 37440 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ราคา ฿7,800.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 37440 MINUTE),
  ('demo_buyer', 'มีผู้บิดแซงคุณในสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" (ราคาใหม่ ฿7,800.00)', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 37440 MINUTE),
  ('demo_ton', 'สร้างประมูลสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 36012 MINUTE),
  ('demo_bank', 'คุณบิดสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ที่ราคา ฿2,400.00', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 36000 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ราคา ฿2,400.00', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 36000 MINUTE),
  ('demo_mali', 'มีผู้บิดแซงคุณในสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" (ราคาใหม่ ฿2,400.00)', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 36000 MINUTE),
  ('demo_mali', 'คุณบิดสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ที่ราคา ฿2,900.00', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 34740 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ราคา ฿2,900.00', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 34740 MINUTE),
  ('demo_bank', 'มีผู้บิดแซงคุณในสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" (ราคาใหม่ ฿2,900.00)', CONCAT('/page/view_auction.php?id=', @a1), 1, @now - INTERVAL 34740 MINUTE),
  ('demo_mali', 'คุณชนะประมูลสินค้า "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" ในราคา ฿2,900.00', CONCAT('/page/view_auction.php?id=', @a1), 0, @now - INTERVAL 34560 MINUTE),
  ('demo_ploy', 'สินค้าของคุณ "เก้าอี้อาร์มแชร์ ผ้ากำมะหยี่ สีเขียว" มีผู้ชนะประมูลในราคา ฿2,900.00', CONCAT('/page/view_auction.php?id=', @a1), 0, @now - INTERVAL 34560 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ที่ราคา ฿9,000.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 34560 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ราคา ฿9,000.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 34560 MINUTE),
  ('demo_bank', 'มีผู้บิดแซงคุณในสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" (ราคาใหม่ ฿9,000.00)', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 34560 MINUTE),
  ('demo_mali', 'คุณบิดสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" ที่ราคา ฿340.00', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 34560 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" ราคา ฿340.00', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 34560 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 31692 MINUTE),
  ('demo_bank', 'คุณบิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ที่ราคา ฿9,800.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 31680 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ราคา ฿9,800.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 31680 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" (ราคาใหม่ ฿9,800.00)', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 31680 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" ที่ราคา ฿420.00', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 31680 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" ราคา ฿420.00', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 31680 MINUTE),
  ('demo_mali', 'มีผู้บิดแซงคุณในสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" (ราคาใหม่ ฿420.00)', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 31680 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ที่ราคา ฿10,600.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 30300 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ราคา ฿10,600.00', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 30300 MINUTE),
  ('demo_bank', 'มีผู้บิดแซงคุณในสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" (ราคาใหม่ ฿10,600.00)', CONCAT('/page/view_auction.php?id=', @a2), 1, @now - INTERVAL 30300 MINUTE),
  ('demo_buyer', 'คุณชนะประมูลสินค้า "แท็บเล็ต 11 นิ้ว พร้อมปากกา" ในราคา ฿10,600.00', CONCAT('/page/view_auction.php?id=', @a2), 0, @now - INTERVAL 30240 MINUTE),
  ('demo_seller', 'สินค้าของคุณ "แท็บเล็ต 11 นิ้ว พร้อมปากกา" มีผู้ชนะประมูลในราคา ฿10,600.00', CONCAT('/page/view_auction.php?id=', @a2), 0, @now - INTERVAL 30240 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ที่ราคา ฿3,300.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 30240 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ราคา ฿3,300.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 30240 MINUTE),
  ('demo_mali', 'คุณบิดสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" ที่ราคา ฿480.00', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 29160 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" ราคา ฿480.00', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 29160 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" (ราคาใหม่ ฿480.00)', CONCAT('/page/view_auction.php?id=', @a3), 1, @now - INTERVAL 29160 MINUTE),
  ('demo_mali', 'คุณชนะประมูลสินค้า "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" ในราคา ฿480.00', CONCAT('/page/view_auction.php?id=', @a3), 0, @now - INTERVAL 28800 MINUTE),
  ('demo_ton', 'สินค้าของคุณ "ลูกบาสเกตบอล เบอร์ 7 หนัง PU" มีผู้ชนะประมูลในราคา ฿480.00', CONCAT('/page/view_auction.php?id=', @a3), 0, @now - INTERVAL 28800 MINUTE),
  ('demo_bank', 'คุณบิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ที่ราคา ฿4,100.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 28800 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ราคา ฿4,100.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 28800 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" (ราคาใหม่ ฿4,100.00)', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 28800 MINUTE),
  ('demo_mali', 'สร้างประมูลสินค้า "เครื่องชงกาแฟ แรงดัน 15 บาร์" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a5), 1, @now - INTERVAL 27372 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ที่ราคา ฿4,800.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 25920 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ราคา ฿4,800.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 25920 MINUTE),
  ('demo_bank', 'มีผู้บิดแซงคุณในสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" (ราคาใหม่ ฿4,800.00)', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 25920 MINUTE),
  ('demo_bank', 'สร้างประมูลสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 24492 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ที่ราคา ฿5,500.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 24480 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ราคา ฿5,500.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 24480 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" (ราคาใหม่ ฿5,500.00)', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 24480 MINUTE),
  ('demo_ploy', 'คุณซื้อทันทีสินค้า "เครื่องชงกาแฟ แรงดัน 15 บาร์" ในราคา ฿3,990.00 และเป็นผู้ชนะประมูล', CONCAT('/page/view_auction.php?id=', @a5), 1, @now - INTERVAL 24480 MINUTE),
  ('demo_mali', 'สินค้าของคุณ "เครื่องชงกาแฟ แรงดัน 15 บาร์" ถูกซื้อทันทีในราคา ฿3,990.00', CONCAT('/page/view_auction.php?id=', @a5), 1, @now - INTERVAL 24480 MINUTE),
  ('demo_bank', 'คุณบิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ที่ราคา ฿6,200.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 23160 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ราคา ฿6,200.00', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 23160 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" (ราคาใหม่ ฿6,200.00)', CONCAT('/page/view_auction.php?id=', @a4), 1, @now - INTERVAL 23160 MINUTE),
  ('demo_bank', 'คุณชนะประมูลสินค้า "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" ในราคา ฿6,200.00', CONCAT('/page/view_auction.php?id=', @a4), 0, @now - INTERVAL 23040 MINUTE),
  ('demo_seller', 'สินค้าของคุณ "เครื่องเล่นแผ่นเสียง ตัวเครื่องไม้" มีผู้ชนะประมูลในราคา ฿6,200.00', CONCAT('/page/view_auction.php?id=', @a4), 0, @now - INTERVAL 23040 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ที่ราคา ฿800.00', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 23040 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ราคา ฿800.00', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 23040 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ที่ราคา ฿950.00', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 21600 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ราคา ฿950.00', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 21600 MINUTE),
  ('demo_buyer', 'มีผู้บิดแซงคุณในสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" (ราคาใหม่ ฿950.00)', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 21600 MINUTE),
  ('demo_ploy', 'สร้างประมูลสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 20172 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ที่ราคา ฿1,150.00', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 18720 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ราคา ฿1,150.00', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 18720 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" (ราคาใหม่ ฿1,150.00)', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 18720 MINUTE),
  ('demo_mali', 'คุณบิดสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" ที่ราคา ฿490.00', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 18720 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" ราคา ฿490.00', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 18720 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ที่ราคา ฿1,350.00', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 17520 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ราคา ฿1,350.00', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 17520 MINUTE),
  ('demo_buyer', 'มีผู้บิดแซงคุณในสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" (ราคาใหม่ ฿1,350.00)', CONCAT('/page/view_auction.php?id=', @a6), 1, @now - INTERVAL 17520 MINUTE),
  ('demo_ton', 'คุณชนะประมูลสินค้า "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" ในราคา ฿1,350.00', CONCAT('/page/view_auction.php?id=', @a6), 0, @now - INTERVAL 17280 MINUTE),
  ('demo_bank', 'สินค้าของคุณ "เป้เดินทาง 40 ลิตร กันน้ำ สีส้ม" มีผู้ชนะประมูลในราคา ฿1,350.00', CONCAT('/page/view_auction.php?id=', @a6), 0, @now - INTERVAL 17280 MINUTE),
  ('demo_bank', 'คุณบิดสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" ที่ราคา ฿650.00', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 17280 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" ราคา ฿650.00', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 17280 MINUTE),
  ('demo_mali', 'มีผู้บิดแซงคุณในสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" (ราคาใหม่ ฿650.00)', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 17280 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" ที่ราคา ฿780.00', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 14700 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" ราคา ฿780.00', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 14700 MINUTE),
  ('demo_bank', 'มีผู้บิดแซงคุณในสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" (ราคาใหม่ ฿780.00)', CONCAT('/page/view_auction.php?id=', @a7), 1, @now - INTERVAL 14700 MINUTE),
  ('demo_buyer', 'คุณชนะประมูลสินค้า "แว่นกันแดด เลนส์โพลาไรซ์" ในราคา ฿780.00', CONCAT('/page/view_auction.php?id=', @a7), 0, @now - INTERVAL 14400 MINUTE),
  ('demo_ploy', 'สินค้าของคุณ "แว่นกันแดด เลนส์โพลาไรซ์" มีผู้ชนะประมูลในราคา ฿780.00', CONCAT('/page/view_auction.php?id=', @a7), 0, @now - INTERVAL 14400 MINUTE),
  ('demo_ton', 'สร้างประมูลสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 12972 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "ล้อแม็กซ์ 18 นิ้ว ลาย 5 ก้าน (ชุด 4 วง)" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a8), 1, @now - INTERVAL 11532 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ที่ราคา ฿1,000.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 11520 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ราคา ฿1,000.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 11520 MINUTE),
  ('demo_ploy', 'สร้างประมูลสินค้า "หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a9), 1, @now - INTERVAL 10092 MINUTE),
  ('demo_bank', 'คุณบิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ที่ราคา ฿1,300.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 10080 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ราคา ฿1,300.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 10080 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" (ราคาใหม่ ฿1,300.00)', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 10080 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 8652 MINUTE),
  ('demo_bank', 'สร้างประมูลสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 8652 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L" ที่ราคา ฿900.00', CONCAT('/page/view_auction.php?id=', @a9), 1, @now - INTERVAL 8640 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L" ราคา ฿900.00', CONCAT('/page/view_auction.php?id=', @a9), 1, @now - INTERVAL 8640 MINUTE),
  ('demo_mali', 'คุณบิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ที่ราคา ฿1,650.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 8640 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ราคา ฿1,650.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 8640 MINUTE),
  ('demo_bank', 'มีผู้บิดแซงคุณในสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" (ราคาใหม่ ฿1,650.00)', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 8640 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "กีตาร์โปร่ง ไม้สปรูซ พร้อมกระเป๋า" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a10), 1, @now - INTERVAL 7212 MINUTE),
  ('demo_bank', 'คุณบิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ที่ราคา ฿1,900.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 7200 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ราคา ฿1,900.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 7200 MINUTE),
  ('demo_mali', 'มีผู้บิดแซงคุณในสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" (ราคาใหม่ ฿1,900.00)', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 7200 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" ที่ราคา ฿1,200.00', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 7200 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" ราคา ฿1,200.00', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 7200 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ที่ราคา ฿9,500.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 7200 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ราคา ฿9,500.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 7200 MINUTE),
  ('demo_mali', 'คุณบิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ที่ราคา ฿2,250.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 5820 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ราคา ฿2,250.00', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 5820 MINUTE),
  ('demo_bank', 'มีผู้บิดแซงคุณในสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" (ราคาใหม่ ฿2,250.00)', CONCAT('/page/view_auction.php?id=', @a14), 1, @now - INTERVAL 5820 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "จอยเกมไร้สาย สีขาว" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a16), 1, @now - INTERVAL 5772 MINUTE),
  ('demo_mali', 'คุณชนะประมูลสินค้า "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" ในราคา ฿2,250.00', CONCAT('/page/view_auction.php?id=', @a14), 0, @now - INTERVAL 5760 MINUTE),
  ('demo_ton', 'สินค้าของคุณ "หุ่นยนต์สังกะสี ไขลาน สไตล์วินเทจ" มีผู้ชนะประมูลในราคา ฿2,250.00', CONCAT('/page/view_auction.php?id=', @a14), 0, @now - INTERVAL 5760 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" ที่ราคา ฿1,600.00', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 5760 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" ราคา ฿1,600.00', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 5760 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" (ราคาใหม่ ฿1,600.00)', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 5760 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ที่ราคา ฿11,000.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 5760 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ราคา ฿11,000.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 5760 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" (ราคาใหม่ ฿11,000.00)', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 5760 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a19), 1, @now - INTERVAL 4332 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L" ที่ราคา ฿1,200.00', CONCAT('/page/view_auction.php?id=', @a9), 1, @now - INTERVAL 4320 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L" ราคา ฿1,200.00', CONCAT('/page/view_auction.php?id=', @a9), 1, @now - INTERVAL 4320 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L" (ราคาใหม่ ฿1,200.00)', CONCAT('/page/view_auction.php?id=', @a9), 1, @now - INTERVAL 4320 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ที่ราคา ฿12,500.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 4320 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ราคา ฿12,500.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 4320 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" (ราคาใหม่ ฿12,500.00)', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 4320 MINUTE),
  ('demo_ton', 'สร้างประมูลสินค้า "รองเท้าผ้าใบ สีขาว-ฟ้า ไซซ์ 42" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a13), 1, @now - INTERVAL 2892 MINUTE),
  ('demo_ploy', 'สร้างประมูลสินค้า "คีย์บอร์ด Mechanical 65% Hot-swap" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a20), 1, @now - INTERVAL 2892 MINUTE),
  ('demo_buyer', 'การประมูล "หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L" สิ้นสุดลง แต่ราคาสูงสุดยังไม่ถึงราคาขั้นต่ำ ระบบได้คืนเงินให้คุณแล้ว', CONCAT('/page/view_auction.php?id=', @a9), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_ploy', 'การประมูล "หมวกกันน็อกเต็มใบ สีแดง ไซซ์ L" สิ้นสุดลงโดยไม่มีผู้ชนะ (ราคาสูงสุดยังไม่ถึงราคาขั้นต่ำ)', CONCAT('/page/view_auction.php?id=', @a9), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_ploy', 'คุณซื้อทันทีสินค้า "กีตาร์โปร่ง ไม้สปรูซ พร้อมกระเป๋า" ในราคา ฿4,500.00 และเป็นผู้ชนะประมูล', CONCAT('/page/view_auction.php?id=', @a10), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_seller', 'สินค้าของคุณ "กีตาร์โปร่ง ไม้สปรูซ พร้อมกระเป๋า" ถูกซื้อทันทีในราคา ฿4,500.00', CONCAT('/page/view_auction.php?id=', @a10), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_ton', 'คุณซื้อทันทีสินค้า "จอยเกมไร้สาย สีขาว" ในราคา ฿1,590.00 และเป็นผู้ชนะประมูล', CONCAT('/page/view_auction.php?id=', @a16), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_seller', 'สินค้าของคุณ "จอยเกมไร้สาย สีขาว" ถูกซื้อทันทีในราคา ฿1,590.00', CONCAT('/page/view_auction.php?id=', @a16), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ที่ราคา ฿13,800.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ราคา ฿13,800.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_buyer', 'มีผู้บิดแซงคุณในสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" (ราคาใหม่ ฿13,800.00)', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" ที่ราคา ฿8,500.00', CONCAT('/page/view_auction.php?id=', @a19), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" ราคา ฿8,500.00', CONCAT('/page/view_auction.php?id=', @a19), 1, @now - INTERVAL 2880 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "รองเท้าผ้าใบ สีขาว-ฟ้า ไซซ์ 42" ที่ราคา ฿950.00', CONCAT('/page/view_auction.php?id=', @a13), 1, @now - INTERVAL 1800 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "รองเท้าผ้าใบ สีขาว-ฟ้า ไซซ์ 42" ราคา ฿950.00', CONCAT('/page/view_auction.php?id=', @a13), 1, @now - INTERVAL 1800 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "คีย์บอร์ด Mechanical 65% Hot-swap" ที่ราคา ฿1,300.00', CONCAT('/page/view_auction.php?id=', @a20), 1, @now - INTERVAL 1680 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "คีย์บอร์ด Mechanical 65% Hot-swap" ราคา ฿1,300.00', CONCAT('/page/view_auction.php?id=', @a20), 1, @now - INTERVAL 1680 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" ที่ราคา ฿2,100.00', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 1560 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" ราคา ฿2,100.00', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 1560 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" (ราคาใหม่ ฿2,100.00)', CONCAT('/page/view_auction.php?id=', @a15), 1, @now - INTERVAL 1560 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ที่ราคา ฿15,200.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 1500 MINUTE),
  ('demo_bank', 'มีผู้บิดสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ราคา ฿15,200.00', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 1500 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" (ราคาใหม่ ฿15,200.00)', CONCAT('/page/view_auction.php?id=', @a18), 1, @now - INTERVAL 1500 MINUTE),
  ('demo_ploy', 'สร้างประมูลสินค้า "โคมไฟตั้งโต๊ะ สไตล์วินเทจ" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a17), 1, @now - INTERVAL 1452 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a21), 1, @now - INTERVAL 1452 MINUTE),
  ('demo_buyer', 'คุณชนะประมูลสินค้า "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" ในราคา ฿2,100.00', CONCAT('/page/view_auction.php?id=', @a15), 0, @now - INTERVAL 1440 MINUTE),
  ('demo_seller', 'สินค้าของคุณ "โมเดลรถแข่ง สเกล 1:18 สีเหลือง" มีผู้ชนะประมูลในราคา ฿2,100.00', CONCAT('/page/view_auction.php?id=', @a15), 0, @now - INTERVAL 1440 MINUTE),
  ('demo_buyer', 'คุณชนะประมูลสินค้า "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" ในราคา ฿15,200.00', CONCAT('/page/view_auction.php?id=', @a18), 0, @now - INTERVAL 1440 MINUTE),
  ('demo_bank', 'สินค้าของคุณ "โน้ตบุ๊ก 14 นิ้ว RAM 16GB SSD 512GB" มีผู้ชนะประมูลในราคา ฿15,200.00', CONCAT('/page/view_auction.php?id=', @a18), 0, @now - INTERVAL 1440 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" ที่ราคา ฿9,200.00', CONCAT('/page/view_auction.php?id=', @a19), 1, @now - INTERVAL 1440 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" ราคา ฿9,200.00', CONCAT('/page/view_auction.php?id=', @a19), 1, @now - INTERVAL 1440 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" (ราคาใหม่ ฿9,200.00)', CONCAT('/page/view_auction.php?id=', @a19), 1, @now - INTERVAL 1440 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "รองเท้าผ้าใบ สีขาว-ฟ้า ไซซ์ 42" ที่ราคา ฿1,050.00', CONCAT('/page/view_auction.php?id=', @a13), 1, @now - INTERVAL 1200 MINUTE),
  ('demo_ton', 'มีผู้บิดสินค้า "รองเท้าผ้าใบ สีขาว-ฟ้า ไซซ์ 42" ราคา ฿1,050.00', CONCAT('/page/view_auction.php?id=', @a13), 1, @now - INTERVAL 1200 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "รองเท้าผ้าใบ สีขาว-ฟ้า ไซซ์ 42" (ราคาใหม่ ฿1,050.00)', CONCAT('/page/view_auction.php?id=', @a13), 1, @now - INTERVAL 1200 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "คีย์บอร์ด Mechanical 65% Hot-swap" ที่ราคา ฿1,500.00', CONCAT('/page/view_auction.php?id=', @a20), 1, @now - INTERVAL 1080 MINUTE),
  ('demo_ploy', 'มีผู้บิดสินค้า "คีย์บอร์ด Mechanical 65% Hot-swap" ราคา ฿1,500.00', CONCAT('/page/view_auction.php?id=', @a20), 1, @now - INTERVAL 1080 MINUTE),
  ('demo_buyer', 'มีผู้บิดแซงคุณในสินค้า "คีย์บอร์ด Mechanical 65% Hot-swap" (ราคาใหม่ ฿1,500.00)', CONCAT('/page/view_auction.php?id=', @a20), 1, @now - INTERVAL 1080 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" ที่ราคา ฿2,700.00', CONCAT('/page/view_auction.php?id=', @a21), 1, @now - INTERVAL 900 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" ราคา ฿2,700.00', CONCAT('/page/view_auction.php?id=', @a21), 1, @now - INTERVAL 900 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a22), 1, @now - INTERVAL 732 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" ที่ราคา ฿1,700.00', CONCAT('/page/view_auction.php?id=', @a22), 1, @now - INTERVAL 600 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" ราคา ฿1,700.00', CONCAT('/page/view_auction.php?id=', @a22), 0, @now - INTERVAL 600 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" ที่ราคา ฿3,000.00', CONCAT('/page/view_auction.php?id=', @a21), 1, @now - INTERVAL 540 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" ราคา ฿3,000.00', CONCAT('/page/view_auction.php?id=', @a21), 0, @now - INTERVAL 540 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" (ราคาใหม่ ฿3,000.00)', CONCAT('/page/view_auction.php?id=', @a21), 0, @now - INTERVAL 540 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" ที่ราคา ฿2,000.00', CONCAT('/page/view_auction.php?id=', @a22), 1, @now - INTERVAL 420 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" ราคา ฿2,000.00', CONCAT('/page/view_auction.php?id=', @a22), 0, @now - INTERVAL 420 MINUTE),
  ('demo_ton', 'มีผู้บิดแซงคุณในสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" (ราคาใหม่ ฿2,000.00)', CONCAT('/page/view_auction.php?id=', @a22), 0, @now - INTERVAL 420 MINUTE),
  ('demo_ton', 'คุณบิดสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" ที่ราคา ฿10,000.00', CONCAT('/page/view_auction.php?id=', @a19), 1, @now - INTERVAL 300 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" ราคา ฿10,000.00', CONCAT('/page/view_auction.php?id=', @a19), 0, @now - INTERVAL 300 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "สมาร์ตโฟน จอ 6.1 นิ้ว ความจุ 256GB" (ราคาใหม่ ฿10,000.00)', CONCAT('/page/view_auction.php?id=', @a19), 0, @now - INTERVAL 300 MINUTE),
  ('demo_ploy', 'คุณบิดสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" ที่ราคา ฿3,400.00', CONCAT('/page/view_auction.php?id=', @a21), 1, @now - INTERVAL 120 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" ราคา ฿3,400.00', CONCAT('/page/view_auction.php?id=', @a21), 0, @now - INTERVAL 120 MINUTE),
  ('demo_buyer', 'มีผู้บิดแซงคุณในสินค้า "กล้องฟิล์ม 35mm พร้อมเลนส์ 50mm" (ราคาใหม่ ฿3,400.00)', CONCAT('/page/view_auction.php?id=', @a21), 0, @now - INTERVAL 120 MINUTE),
  ('demo_buyer', 'คุณบิดสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" ที่ราคา ฿2,300.00', CONCAT('/page/view_auction.php?id=', @a22), 1, @now - INTERVAL 60 MINUTE),
  ('demo_seller', 'มีผู้บิดสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" ราคา ฿2,300.00', CONCAT('/page/view_auction.php?id=', @a22), 0, @now - INTERVAL 60 MINUTE),
  ('demo_ploy', 'มีผู้บิดแซงคุณในสินค้า "หูฟังไร้สายครอบหู ตัดเสียงรบกวน" (ราคาใหม่ ฿2,300.00)', CONCAT('/page/view_auction.php?id=', @a22), 0, @now - INTERVAL 60 MINUTE),
  ('demo_ton', 'สร้างประมูลสินค้า "นาฬิกาข้อมือผู้ชาย สายหนังแท้" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a11), 1, @now - INTERVAL 42 MINUTE),
  ('demo_seller', 'สร้างประมูลสินค้า "จักรยานเสือหมอบ เฟรมอะลูมิเนียม ไซซ์ 52" สำเร็จ', CONCAT('/page/view_auction.php?id=', @a12), 1, @now - INTERVAL 42 MINUTE);

COMMIT;
