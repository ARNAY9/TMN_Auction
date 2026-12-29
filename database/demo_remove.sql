-- ลบข้อมูล demo ทั้งหมดของ AuctionTNM (ไม่กระทบบัญชีและประมูลของผู้ใช้จริง)
-- ถ้ามีคนจริงบิดค้างอยู่ในประมูล demo จะไม่คืนเงินในกระเป๋าให้
SET NAMES utf8mb4;
START TRANSACTION;
DELETE FROM bids            WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank') OR Auction_ID IN (SELECT Auction_ID FROM auctions WHERE Created_BY IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank'));
DELETE FROM auction_winners WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank') OR Auction_ID IN (SELECT Auction_ID FROM auctions WHERE Created_BY IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank'));
DELETE FROM buy_now_history WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank') OR Auction_ID IN (SELECT Auction_ID FROM auctions WHERE Created_BY IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank'));
DELETE FROM notifications   WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
DELETE FROM topup           WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
DELETE FROM withdraw        WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
DELETE FROM auctions        WHERE Created_BY IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
DELETE FROM users           WHERE UserName IN ('demo_seller','demo_buyer','demo_ploy','demo_ton','demo_mali','demo_bank');
COMMIT;
