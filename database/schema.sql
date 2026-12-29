-- โครงสร้างตารางของ AuctionTNM สำหรับติดตั้งใหม่ในฐานข้อมูลเปล่า
-- เขียนขึ้นจากคอลัมน์ที่โค้ดใช้งาน ชนิดข้อมูลอาจต่างจากฐานข้อมูลบนโฮสต์จริง
-- ไม่ต้อง import ถ้ามีตารางอยู่แล้ว

SET NAMES utf8mb4;

CREATE TABLE users (
  UserName      VARCHAR(50)  NOT NULL PRIMARY KEY,
  Email         VARCHAR(100) NOT NULL UNIQUE,
  Password      VARCHAR(255) NOT NULL,
  First_Name    VARCHAR(100),
  Last_Name     VARCHAR(100),
  Phone         VARCHAR(20),
  Birthdate     DATE,
  Address       TEXT,
  Subdistrict   VARCHAR(100),
  District      VARCHAR(100),
  Province      VARCHAR(100),
  Country       VARCHAR(100),
  Profile_Image VARCHAR(255),
  Wallet        DECIMAL(12,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE auctions (
  Auction_ID         INT AUTO_INCREMENT PRIMARY KEY,
  Item_Name          VARCHAR(255) NOT NULL,
  Description        TEXT,
  Category           VARCHAR(100),
  Item_Condition     VARCHAR(50),
  Start_Price        DECIMAL(12,2) NOT NULL,
  Bid_Step           DECIMAL(12,2) NOT NULL,
  Buy_Now_Price      DECIMAL(12,2),
  Reserve_Price      DECIMAL(12,2),
  Start_Time         DATETIME NOT NULL,
  End_Time           DATETIME NOT NULL,
  Anti_Snipe_Minutes INT NOT NULL DEFAULT 0,
  Images_Path        TEXT,
  Created_BY         VARCHAR(50) NOT NULL,
  Result_Processed   TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (Created_BY) REFERENCES users (UserName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bids (
  Bids_ID    INT AUTO_INCREMENT PRIMARY KEY,
  Auction_ID INT NOT NULL,
  UserName   VARCHAR(50) NOT NULL,
  Bid_Amount DECIMAL(12,2) NOT NULL,
  Created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (Auction_ID) REFERENCES auctions (Auction_ID),
  FOREIGN KEY (UserName) REFERENCES users (UserName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE auction_winners (
  Winner_ID  INT AUTO_INCREMENT PRIMARY KEY,
  Auction_ID INT NOT NULL,
  UserName   VARCHAR(50) NOT NULL,
  Price      DECIMAL(12,2) NOT NULL,
  Created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (Auction_ID) REFERENCES auctions (Auction_ID),
  FOREIGN KEY (UserName) REFERENCES users (UserName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ไม่ผูก foreign key กับ auctions เพราะหน้าลบประมูลไม่ได้ลบประวัติในตารางนี้
CREATE TABLE buy_now_history (
  History_ID INT AUTO_INCREMENT PRIMARY KEY,
  Auction_ID INT NOT NULL,
  UserName   VARCHAR(50) NOT NULL,
  Price      DECIMAL(12,2) NOT NULL,
  Created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notifications (
  Notification_ID INT AUTO_INCREMENT PRIMARY KEY,
  UserName        VARCHAR(50) NOT NULL,
  Message         TEXT NOT NULL,
  Link            VARCHAR(255),
  Is_Read         TINYINT(1) NOT NULL DEFAULT 0,
  Created_At      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (UserName) REFERENCES users (UserName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE topup (
  Topup_ID   INT AUTO_INCREMENT PRIMARY KEY,
  UserName   VARCHAR(50) NOT NULL,
  Amount     DECIMAL(12,2) NOT NULL,
  Created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (UserName) REFERENCES users (UserName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE withdraw (
  Withdraw_ID INT AUTO_INCREMENT PRIMARY KEY,
  UserName    VARCHAR(50) NOT NULL,
  Amount      DECIMAL(12,2) NOT NULL,
  Status      VARCHAR(20) NOT NULL DEFAULT 'success',
  Created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (UserName) REFERENCES users (UserName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
