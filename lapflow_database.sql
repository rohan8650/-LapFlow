-- ============================================================
--  LapFlow LSOMS — Complete Database v3.0
--  10-15 demo entries per module | stock_movements | full data
-- ============================================================
CREATE DATABASE IF NOT EXISTS `lapflow` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `lapflow`;

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `users` (`name`,`email`,`password`,`role`) VALUES
('Admin User','admin@lapflow.in','admin123',1),
('Suresh Patil','suresh@lapflow.in','staff123',0),
('Meena Joshi','meena@lapflow.in','staff123',0);

-- ── Categories ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO `categories` (`name`) VALUES
('Motherboard Repair'),('Screen Replacement'),('Battery Replacement'),
('Keyboard Repair'),('Charging Port'),('RAM Upgrade'),('SSD Upgrade'),
('OS Installation'),('Virus Removal'),('Liquid Damage'),
('Fan Replacement'),('DC Jack Repair'),('Speaker Repair'),('Other');

-- ── Customers ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `customer_type` ENUM('Individual','Business') NOT NULL DEFAULT 'Individual',
  `name` VARCHAR(150) NOT NULL,
  `contact_person` VARCHAR(100) DEFAULT NULL,
  `mobile` VARCHAR(20) NOT NULL,
  `alt_mobile` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(80) DEFAULT NULL,
  `state` VARCHAR(80) DEFAULT NULL,
  `status` ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  `credit_limit` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `consent` ENUM('Yes','No') NOT NULL DEFAULT 'Yes',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `customers` (`customer_type`,`name`,`contact_person`,`mobile`,`alt_mobile`,`email`,`address`,`city`,`state`,`status`,`credit_limit`,`consent`) VALUES
('Individual','Rahul Sharma',NULL,'9876543210','9876543211','rahul@example.com','Flat 12, Ravi Nagar','Nagpur','Maharashtra','Active',0,'Yes'),
('Business','TechCorp Solutions','Vikram Mehta','9823456789',NULL,'info@techcorp.in','Office 5, IT Park','Mumbai','Maharashtra','Active',25000,'Yes'),
('Individual','Priya Desai',NULL,'9765432109',NULL,'priya@example.com','42 Shivaji Road','Nashik','Maharashtra','Active',0,'Yes'),
('Individual','Arun Mehta',NULL,'9700123456','9700123457','arun.mehta@gmail.com','Plot 7, Dharampeth','Nagpur','Maharashtra','Active',5000,'Yes'),
('Business','DigiPlus Enterprises','Anita Rao','9988776655',NULL,'anita@digiplus.co','B-Wing, Commerce Centre','Pune','Maharashtra','Active',50000,'Yes'),
('Individual','Kavita Nair',NULL,'9812345670',NULL,'kavita.nair@yahoo.com','House 33, Civil Lines','Nagpur','Maharashtra','Active',0,'Yes'),
('Individual','Sanjay Kulkarni',NULL,'9823456780','9823456781','sanjay.k@outlook.com','15 Laxmi Nagar','Wardha','Maharashtra','Active',0,'Yes'),
('Business','InfoSoft Pvt Ltd','Deepak Shah','9834567891',NULL,'deepak@infosoft.in','3rd Floor, Tech Tower','Pune','Maharashtra','Active',30000,'Yes'),
('Individual','Ritu Pandey',NULL,'9845678902',NULL,'ritu.pandey@gmail.com','Apt 201, Sunrise Colony','Amravati','Maharashtra','Active',0,'Yes'),
('Individual','Nikhil Borse',NULL,'9856789013',NULL,'nikhil.b@gmail.com','56 Pratap Nagar','Nagpur','Maharashtra','Inactive',0,'No'),
('Business','Smart Systems','Harish Gupta','9867890124',NULL,'harish@smartsys.in','Office 8, Business Hub','Mumbai','Maharashtra','Active',15000,'Yes'),
('Individual','Pooja Deshmukh',NULL,'9878901235',NULL,'pooja.d@gmail.com','22 Ram Nagar','Nagpur','Maharashtra','Active',0,'Yes'),
('Individual','Vijay Tiwari',NULL,'9890012346',NULL,'vijay.t@hotmail.com','Plot 9, Itwari','Nagpur','Maharashtra','Active',0,'Yes'),
('Business','NexGen IT','Rekha Sharma','9901123457',NULL,'rekha@nexgenit.com','Cyber Square, Floor 2','Pune','Maharashtra','Active',40000,'Yes'),
('Individual','Asha Kale',NULL,'9912234568',NULL,'asha.kale@gmail.com','Flat 5, Green Park','Nagpur','Maharashtra','Active',0,'Yes');

-- ── Vendors ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `vendors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `vendor_name` VARCHAR(150) NOT NULL,
  `company` VARCHAR(150) DEFAULT NULL,
  `service_product` VARCHAR(200) DEFAULT NULL,
  `repair_type` VARCHAR(100) DEFAULT NULL,
  `cost_per_job` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `turnaround_time` VARCHAR(50) DEFAULT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `location` VARCHAR(200) DEFAULT NULL,
  `bank_name` VARCHAR(100) DEFAULT NULL,
  `account_number` VARCHAR(50) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `vendors` (`vendor_name`,`company`,`service_product`,`repair_type`,`cost_per_job`,`turnaround_time`,`phone`,`email`,`status`,`location`) VALUES
('Raj Electronics','Raj Tech Pvt Ltd','Motherboard,Chip Level','Chip Level',800,'3 Days','9812345678','raj@rajtech.in',1,'Sitabuldi, Nagpur'),
('MobiCare Services','MobiCare India','Display,Touch Panel','Display Repair',600,'2 Days','9823456781','info@mobicare.in',1,'Dharampeth, Nagpur'),
('TechParts Hub','TechParts Hub','Hardware Parts Supply','Hardware Supply',400,'1 Day','9834567892','parts@techpartshub.com',1,'Itwari, Nagpur'),
('PowerFix Solutions','PowerFix','Power Supply,DC Jack','Power Repair',500,'2 Days','9845678903','powerfix@gmail.com',1,'Mahal, Nagpur'),
('CoolTech Services','CoolTech','Thermal,Fan,Cooling','Cooling System',350,'1 Day','9856789014','cooltech@mail.com',1,'Sadar, Nagpur'),
('DataSave Labs','DataSave','Data Recovery,SSD','Data Recovery',1200,'5 Days','9867890125','datasave@labs.in',1,'Wardha Road, Nagpur'),
('KeyFix Workshop','KeyFix','Keyboard,Trackpad','Keyboard Repair',300,'1 Day','9878901236','keyfix@workshop.com',1,'Cotton Market, Nagpur'),
('ScreenZone','ScreenZone India','LCD,OLED Screen','Screen Replacement',700,'3 Days','9890012347','info@screenzone.in',1,'WHC Road, Nagpur'),
('SoundTech Repairs','SoundTech','Speaker,Audio Jack','Audio Repair',400,'2 Days','9901123458','soundtech@repair.in',0,'Gandhibagh, Nagpur'),
('NetFix Solutions','NetFix','WiFi,LAN,Bluetooth','Network Repair',450,'2 Days','9912234569','netfix@solutions.in',1,'Laxmi Nagar, Nagpur'),
('OSInstall Pro','OSInstall','Windows,Linux,Mac OS','OS & Software',250,'1 Day','9923345670','osinstall@pro.in',1,'Online/Remote'),
('BatteryWorld','BatteryWorld India','Laptop Battery,Cell','Battery Replacement',200,'1 Day','9934456781','battery@world.in',1,'Sitabuldi, Nagpur');

-- ── Job Cards ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `job` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `cust_name` VARCHAR(150) NOT NULL,
  `phone_no` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `device` VARCHAR(50) DEFAULT 'Laptop',
  `brand` VARCHAR(80) DEFAULT NULL,
  `model` VARCHAR(100) DEFAULT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `problem` TEXT NOT NULL,
  `est_cost` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `advance` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `priority` ENUM('Normal','High','Urgent') NOT NULL DEFAULT 'Normal',
  `status` ENUM('Pending','In Repair','Completed','Delivered') NOT NULL DEFAULT 'Pending',
  `assigned_technician` VARCHAR(100) DEFAULT NULL,
  `outsourced_vendor` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `job` (`cust_name`,`phone_no`,`email`,`device`,`brand`,`model`,`category`,`problem`,`est_cost`,`advance`,`priority`,`status`,`assigned_technician`,`outsourced_vendor`) VALUES
('Rahul Sharma','9876543210','rahul@example.com','Laptop','Dell','Inspiron 15 3000','Battery Replacement','Laptop not powering on. Battery not charging at all.',1500,500,'High','In Repair','Suresh Patil',''),
('Priya Desai','9765432109','priya@example.com','Laptop','HP','Pavilion 14','Screen Replacement','Screen cracked badly after drop. Display flickering.',3500,1000,'Normal','Pending','','ScreenZone'),
('Arun Mehta','9700123456','arun.mehta@gmail.com','Desktop','Assembled','Custom PC','Virus Removal','Severe virus infection. System extremely slow. Multiple popups.',800,0,'Normal','Completed','Meena Joshi',''),
('TechCorp Solutions','9823456789','info@techcorp.in','Laptop','Lenovo','ThinkPad X1 Carbon','Keyboard Repair','Keyboard not working. Liquid spilled yesterday.',2200,500,'Urgent','In Repair','Suresh Patil','KeyFix Workshop'),
('DigiPlus Enterprises','9988776655','anita@digiplus.co','Laptop','Asus','VivoBook 15','Motherboard Repair','Laptop completely dead. No power LED. Suspected motherboard.',4500,2000,'Urgent','In Repair','','Raj Electronics'),
('Kavita Nair','9812345670',NULL,'Laptop','HP','Envy 13','Charging Port','Charging port loose. Laptop charges only at certain angle.',800,200,'Normal','Completed','Suresh Patil',''),
('Sanjay Kulkarni','9823456780','sanjay.k@outlook.com','Laptop','Dell','Latitude 5490','RAM Upgrade','Customer wants RAM upgrade from 8GB to 16GB.',1800,1800,'Normal','Delivered','Meena Joshi',''),
('InfoSoft Pvt Ltd','9834567891','deepak@infosoft.in','Desktop','HP','ProDesk 400','OS Installation','Windows 10 corrupt. Fresh install needed with drivers.',1200,600,'High','In Repair','Meena Joshi',''),
('Ritu Pandey','9845678902',NULL,'Laptop','Acer','Aspire 5','Fan Replacement','Laptop overheating. Fan making loud noise. Shutting down randomly.',900,300,'High','Pending','','CoolTech Services'),
('Nikhil Borse','9856789013',NULL,'Mobile','Samsung','Galaxy S21','Screen Replacement','Display cracked. Touch not working on left side.',3200,1000,'Normal','Completed','Suresh Patil','MobiCare Services'),
('Smart Systems','9867890124','harish@smartsys.in','Laptop','Lenovo','IdeaPad 3','SSD Upgrade','Old HDD very slow. Customer wants SSD upgrade 512GB.',2500,1000,'Normal','Delivered','Meena Joshi',''),
('Pooja Deshmukh','9878901235',NULL,'Laptop','Dell','Inspiron 14','Motherboard Repair','Laptop starts, POST fails. Suspected motherboard issue.',3800,1000,'Urgent','In Repair','','Raj Electronics'),
('Vijay Tiwari','9890012346','vijay.t@hotmail.com','Laptop','HP','Pavilion 15','Liquid Damage','Water spilled on keyboard. Laptop not booting.',2800,800,'Urgent','In Repair','Suresh Patil',''),
('NexGen IT','9901123457','rekha@nexgenit.com','Laptop','Apple','MacBook Pro 2020','OS Installation','macOS upgrade needed. Slow performance cleanup.',2000,1000,'High','Completed','Meena Joshi',''),
('Asha Kale','9912234568',NULL,'Laptop','Asus','ZenBook 14','Battery Replacement','Battery drains in 30 mins. Needs replacement.',1400,500,'Normal','Pending','','');

-- ── Products ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sku` VARCHAR(50) DEFAULT NULL UNIQUE,
  `name` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `quantity` INT NOT NULL DEFAULT 0,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `cost_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `reorder_level` INT NOT NULL DEFAULT 5,
  `supplier` VARCHAR(150) DEFAULT NULL,
  `image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `products` (`sku`,`name`,`category`,`description`,`quantity`,`price`,`cost_price`,`reorder_level`,`supplier`) VALUES
('BAT-65W-UNI','Laptop Battery 65W Universal','Battery Replacement','Universal 65W battery fits Dell/HP/Lenovo — 4-cell Li-ion',15,850,600,5,'BatteryWorld'),
('SCR-156-FHD','15.6" FHD IPS Display Panel','Screen Replacement','Full HD 1920×1080 IPS 15.6" slim bezel panel',6,2800,2100,3,'ScreenZone'),
('RAM-DDR4-8G','DDR4 8GB RAM Stick 2666MHz','RAM Upgrade','Kingston/Generic DDR4 2666MHz 8GB single stick',22,1800,1380,8,'TechParts Hub'),
('SSD-256-SAT','256GB SATA III SSD','SSD Upgrade','2.5" SATA III 256GB — Adata/WD compatible',10,2200,1700,5,'TechParts Hub'),
('SSD-512-NVM','512GB NVMe M.2 SSD','SSD Upgrade','PCIe Gen3 M.2 2280 512GB NVMe SSD',7,4200,3300,3,'TechParts Hub'),
('KB-DEL-GEN','Dell Compatible Keyboard','Keyboard Repair','Generic Dell laptop keyboard black — series 3000/5000',5,650,440,5,'KeyFix Workshop'),
('KB-HP-GEN','HP Pavilion Keyboard','Keyboard Repair','HP Pavilion 14/15 series replacement keyboard',4,600,400,5,'KeyFix Workshop'),
('THP-5G','Thermal Paste 5g Tube','Other','High performance thermal compound — Noctua NT-H1 equiv.',35,120,55,10,'TechParts Hub'),
('CP-USBC-GEN','USB-C Charging Port Module','Charging Port','Universal USB-C charging port board module',8,380,240,5,'PowerFix Solutions'),
('CP-DCSJ','DC Power Jack 65W','DC Jack Repair','5.5mm DC barrel jack for Dell/HP laptops',12,220,120,8,'PowerFix Solutions'),
('FAN-UNI-5V','Laptop Cooling Fan Universal','Fan Replacement','Universal 5V DC brushless laptop cooling fan',9,450,290,5,'CoolTech Services'),
('SCR-173-FHD','17.3" FHD Display Panel','Screen Replacement','Full HD 17.3" slim ADS panel — 30-pin connector',3,3400,2600,2,'ScreenZone'),
('RAM-DDR4-16G','DDR4 16GB RAM Stick 3200MHz','RAM Upgrade','Corsair/Kingston 16GB 3200MHz DDR4 single stick',11,3200,2500,4,'TechParts Hub'),
('BAT-45W-HPP','HP Pavilion Battery 45W','Battery Replacement','HP Pavilion 14/15 series OEM-spec battery 4-cell',10,780,560,5,'BatteryWorld'),
('WIFI-AC-M2','WiFi 6 M.2 Card AC3000','Other','Intel AX200 dual-band 2.4/5GHz Wi-Fi 6 + Bluetooth 5.2',14,950,720,5,'NetFix Solutions');

-- ── Stock Movements ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `type` ENUM('IN','OUT','ADJUSTMENT','INITIAL') NOT NULL DEFAULT 'ADJUSTMENT',
  `quantity` INT NOT NULL,
  `balance` INT NOT NULL DEFAULT 0,
  `reason` VARCHAR(200) DEFAULT NULL,
  `reference` VARCHAR(100) DEFAULT NULL,
  `user_id` INT NOT NULL,
  `user_name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)
) ENGINE=InnoDB;

INSERT INTO `stock_movements` (`product_id`,`product_name`,`type`,`quantity`,`balance`,`reason`,`reference`,`user_id`,`user_name`) VALUES
(1,'Laptop Battery 65W Universal','INITIAL',15,15,'Opening stock',NULL,1,'Admin User'),
(2,'15.6" FHD IPS Display Panel','INITIAL',6,6,'Opening stock',NULL,1,'Admin User'),
(3,'DDR4 8GB RAM Stick 2666MHz','INITIAL',22,22,'Opening stock',NULL,1,'Admin User'),
(4,'256GB SATA III SSD','INITIAL',10,10,'Opening stock',NULL,1,'Admin User'),
(5,'512GB NVMe M.2 SSD','INITIAL',7,7,'Opening stock',NULL,1,'Admin User'),
(6,'Dell Compatible Keyboard','INITIAL',5,5,'Opening stock',NULL,1,'Admin User'),
(7,'HP Pavilion Keyboard','INITIAL',4,4,'Opening stock',NULL,1,'Admin User'),
(8,'Thermal Paste 5g Tube','INITIAL',35,35,'Opening stock',NULL,1,'Admin User'),
(9,'USB-C Charging Port Module','INITIAL',8,8,'Opening stock',NULL,1,'Admin User'),
(10,'DC Power Jack 65W','INITIAL',12,12,'Opening stock',NULL,1,'Admin User'),
(11,'Laptop Cooling Fan Universal','INITIAL',9,9,'Opening stock',NULL,1,'Admin User'),
(12,'17.3" FHD Display Panel','INITIAL',3,3,'Opening stock',NULL,1,'Admin User'),
(13,'DDR4 16GB RAM Stick 3200MHz','INITIAL',11,11,'Opening stock',NULL,1,'Admin User'),
(14,'HP Pavilion Battery 45W','INITIAL',10,10,'Opening stock',NULL,1,'Admin User'),
(15,'WiFi 6 M.2 Card AC3000','INITIAL',14,14,'Opening stock',NULL,1,'Admin User'),
(1,'Laptop Battery 65W Universal','OUT',1,14,'Used in job repair','Job #1',2,'Suresh Patil'),
(3,'DDR4 8GB RAM Stick 2666MHz','OUT',1,21,'Used in job repair','Job #7',3,'Meena Joshi'),
(8,'Thermal Paste 5g Tube','OUT',3,32,'Used in job repair','Jobs #1,5,12',2,'Suresh Patil'),
(11,'Laptop Cooling Fan Universal','OUT',1,8,'Used in job repair','Job #9',2,'Suresh Patil');

-- ── Invoices ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_no` VARCHAR(50) NOT NULL UNIQUE,
  `date` DATE DEFAULT NULL,
  `job_id` INT DEFAULT NULL,
  `customer` VARCHAR(150) NOT NULL,
  `model` VARCHAR(100) DEFAULT NULL,
  `repair_cost` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `vendor_cost` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `parts_cost` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `discount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `gst_type` ENUM('Non-GST','GST') NOT NULL DEFAULT 'Non-GST',
  `gst_percent` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `gst_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `profit` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `status` ENUM('Unpaid','Paid','Partial') NOT NULL DEFAULT 'Unpaid',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`job_id`) REFERENCES `job`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO `invoices` (`invoice_no`,`date`,`job_id`,`customer`,`model`,`repair_cost`,`vendor_cost`,`parts_cost`,`discount`,`gst_type`,`gst_percent`,`gst_amount`,`total`,`profit`,`status`) VALUES
('INV-00001',DATE_SUB(CURDATE(),INTERVAL 25 DAY),3,'Arun Mehta','Custom PC',800,0,0,0,'Non-GST',0,0,800,800,'Paid'),
('INV-00002',DATE_SUB(CURDATE(),INTERVAL 22 DAY),1,'Rahul Sharma','Dell Inspiron 15',700,0,850,0,'Non-GST',0,0,1550,700,'Partial'),
('INV-00003',DATE_SUB(CURDATE(),INTERVAL 20 DAY),6,'Kavita Nair','HP Envy 13',800,0,380,0,'Non-GST',0,0,1180,800,'Paid'),
('INV-00004',DATE_SUB(CURDATE(),INTERVAL 18 DAY),7,'Sanjay Kulkarni','Dell Latitude 5490',1800,0,1800,0,'GST',18,324,3924,0,'Paid'),
('INV-00005',DATE_SUB(CURDATE(),INTERVAL 15 DAY),11,'Smart Systems','Lenovo IdeaPad 3',2500,0,2500,200,'GST',18,450,5250,200,'Paid'),
('INV-00006',DATE_SUB(CURDATE(),INTERVAL 13 DAY),14,'NexGen IT','MacBook Pro 2020',2000,0,0,0,'GST',18,360,2360,2000,'Paid'),
('INV-00007',DATE_SUB(CURDATE(),INTERVAL 10 DAY),10,'Nikhil Borse','Samsung Galaxy S21',2200,600,0,0,'Non-GST',0,0,2200,1600,'Paid'),
('INV-00008',DATE_SUB(CURDATE(),INTERVAL 8 DAY),8,'InfoSoft Pvt Ltd','HP ProDesk 400',1200,0,0,100,'Non-GST',0,0,1100,1200,'Partial'),
('INV-00009',DATE_SUB(CURDATE(),INTERVAL 5 DAY),2,'Priya Desai','HP Pavilion 14',3500,700,2800,0,'Non-GST',0,0,6300,2800,'Unpaid'),
('INV-00010',DATE_SUB(CURDATE(),INTERVAL 3 DAY),4,'TechCorp Solutions','Lenovo ThinkPad X1',2200,300,650,0,'GST',18,396,3546,1900,'Partial'),
('INV-00011',DATE_SUB(CURDATE(),INTERVAL 2 DAY),5,'DigiPlus Enterprises','Asus VivoBook 15',4500,800,0,500,'GST',18,810,5610,3700,'Unpaid'),
('INV-00012',DATE_SUB(CURDATE(),INTERVAL 1 DAY),9,'Ritu Pandey','Acer Aspire 5',900,350,450,0,'Non-GST',0,0,1350,550,'Unpaid'),
('INV-00013',CURDATE(),13,'Vijay Tiwari','HP Pavilion 15',2800,0,0,0,'Non-GST',0,0,2800,2800,'Unpaid'),
('INV-00014',CURDATE(),12,'Pooja Deshmukh','Dell Inspiron 14',3800,800,0,0,'GST',18,684,4484,3000,'Unpaid'),
('INV-00015',CURDATE(),15,'Asha Kale','Asus ZenBook 14',1400,0,780,0,'Non-GST',0,0,2180,1400,'Unpaid');

-- ── Payments ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `payment_type` ENUM('Customer','Vendor') NOT NULL DEFAULT 'Customer',
  `payer_name` VARCHAR(150) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `method` VARCHAR(50) NOT NULL DEFAULT 'Cash',
  `payment_date` DATE DEFAULT NULL,
  `reference` VARCHAR(100) DEFAULT NULL,
  `job_id` INT DEFAULT NULL,
  `invoice_no` VARCHAR(50) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`job_id`) REFERENCES `job`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO `payments` (`payment_type`,`payer_name`,`amount`,`method`,`payment_date`,`invoice_no`,`notes`) VALUES
('Customer','Arun Mehta',800,'Cash',DATE_SUB(CURDATE(),INTERVAL 25 DAY),'INV-00001','Full payment — virus removal job'),
('Customer','Rahul Sharma',500,'UPI',DATE_SUB(CURDATE(),INTERVAL 22 DAY),'INV-00002','Advance received'),
('Customer','Kavita Nair',1180,'Cash',DATE_SUB(CURDATE(),INTERVAL 20 DAY),'INV-00003','Full payment on delivery'),
('Customer','Sanjay Kulkarni',3924,'Online Transfer',DATE_SUB(CURDATE(),INTERVAL 18 DAY),'INV-00004','Full NEFT payment incl. GST'),
('Customer','Smart Systems',3000,'Cheque',DATE_SUB(CURDATE(),INTERVAL 15 DAY),'INV-00005','Partial cheque'),
('Customer','Smart Systems',2250,'UPI',DATE_SUB(CURDATE(),INTERVAL 14 DAY),'INV-00005','Balance paid via UPI'),
('Customer','NexGen IT',2360,'Online Transfer',DATE_SUB(CURDATE(),INTERVAL 13 DAY),'INV-00006','Full NEFT payment'),
('Customer','Nikhil Borse',2200,'Cash',DATE_SUB(CURDATE(),INTERVAL 10 DAY),'INV-00007','Full cash payment'),
('Customer','InfoSoft Pvt Ltd',600,'Cheque',DATE_SUB(CURDATE(),INTERVAL 8 DAY),'INV-00008','Partial payment cheque'),
('Customer','Rahul Sharma',1050,'UPI',DATE_SUB(CURDATE(),INTERVAL 7 DAY),'INV-00002','Balance amount paid'),
('Vendor','Raj Electronics',800,'Bank Transfer',DATE_SUB(CURDATE(),INTERVAL 20 DAY),NULL,'Motherboard repair payment'),
('Vendor','MobiCare Services',600,'Cash',DATE_SUB(CURDATE(),INTERVAL 18 DAY),NULL,'Display repair — Samsung S21'),
('Vendor','ScreenZone',700,'UPI',DATE_SUB(CURDATE(),INTERVAL 10 DAY),NULL,'HP Pavilion screen supply'),
('Vendor','CoolTech Services',350,'Cash',DATE_SUB(CURDATE(),INTERVAL 7 DAY),NULL,'Cooling fan replacement service'),
('Vendor','KeyFix Workshop',300,'Cash',DATE_SUB(CURDATE(),INTERVAL 5 DAY),NULL,'Keyboard repair ThinkPad');
