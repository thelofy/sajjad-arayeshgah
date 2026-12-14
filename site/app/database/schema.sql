-- Barbershop booking + shop schema (MySQL 5.7+ / MariaDB 10.3+)
-- All money values are integers in Toman.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(100) NOT NULL PRIMARY KEY,
  `value` MEDIUMTEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(15) NOT NULL,
  name VARCHAR(100) NULL,
  email VARCHAR(150) NULL,
  birth_date DATE NULL,
  password_hash VARCHAR(255) NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'customer', -- customer, barber, reception, manager, admin
  status VARCHAR(20) NOT NULL DEFAULT 'active', -- active, blocked
  wallet_balance INT NOT NULL DEFAULT 0,       -- general wallet (refunds, top-ups)
  shop_credit INT NOT NULL DEFAULT 0,          -- cashback usable only in shop
  points INT NOT NULL DEFAULT 0,
  trusted TINYINT(1) NOT NULL DEFAULT 0,       -- no deposit needed
  visits_count INT NOT NULL DEFAULT 0,
  no_show_count INT NOT NULL DEFAULT 0,
  avg_interval_days SMALLINT NULL,
  last_visit_at DATETIME NULL,
  cycle_reminded_at DATETIME NULL,
  pref_drink VARCHAR(20) NULL,
  pref_mode VARCHAR(20) NULL,
  hair_profile VARCHAR(255) NULL,
  referral_code VARCHAR(12) NULL,
  referred_by INT UNSIGNED NULL,
  admin_note TEXT NULL,
  sms_opt_in TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_users_mobile (mobile),
  UNIQUE KEY uq_users_ref (referral_code),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  title VARCHAR(120) NULL,
  bio TEXT NULL,
  photo VARCHAR(255) NULL,
  specialties VARCHAR(255) NULL,
  instagram VARCHAR(100) NULL,
  chair_no VARCHAR(10) NULL,
  commission_service_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  commission_product_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
  accepts_online TINYINT(1) NOT NULL DEFAULT 1,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_staff_slug (slug),
  KEY idx_staff_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  slug VARCHAR(160) NOT NULL,
  description TEXT NULL,
  duration_min SMALLINT NOT NULL DEFAULT 30,
  buffer_min SMALLINT NOT NULL DEFAULT 0,
  price INT NOT NULL DEFAULT 0,
  price_from TINYINT(1) NOT NULL DEFAULT 0,
  deposit_mode VARCHAR(10) NOT NULL DEFAULT 'inherit', -- inherit, none, fixed, percent
  deposit_value INT NOT NULL DEFAULT 0,
  related_products VARCHAR(255) NULL, -- comma separated product ids (click & collect suggestions)
  image VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  online TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_services_slug (slug),
  KEY idx_services_cat (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_services (
  staff_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  price_override INT NULL,
  duration_override SMALLINT NULL,
  PRIMARY KEY (staff_id, service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- weekday: 0 = Saturday ... 6 = Friday (Iranian week)
CREATE TABLE IF NOT EXISTS staff_hours (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NOT NULL,
  weekday TINYINT NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'work', -- work, break
  KEY idx_hours_staff (staff_id, weekday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS staff_timeoff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  reason VARCHAR(255) NULL,
  KEY idx_timeoff_staff (staff_id, starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS holidays (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  day DATE NOT NULL,
  title VARCHAR(150) NULL,
  UNIQUE KEY uq_holiday_day (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS offpeak_rules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  weekday TINYINT NULL,  -- null = any day
  day DATE NULL,         -- specific date (optional)
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  discount_pct TINYINT NOT NULL DEFAULT 10,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(12) NOT NULL,
  user_id INT UNSIGNED NULL,
  staff_id INT UNSIGNED NOT NULL,
  group_code VARCHAR(12) NULL,
  guest_name VARCHAR(100) NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending', -- pending, awaiting_payment, confirmed, completed, cancelled, no_show, expired
  source VARCHAR(10) NOT NULL DEFAULT 'online', -- online, walkin, phone, admin
  subtotal INT NOT NULL DEFAULT 0,
  discount INT NOT NULL DEFAULT 0,
  offpeak_discount INT NOT NULL DEFAULT 0,
  total INT NOT NULL DEFAULT 0,
  deposit_amount INT NOT NULL DEFAULT 0,
  paid_amount INT NOT NULL DEFAULT 0,
  coupon_id INT UNSIGNED NULL,
  membership_id INT UNSIGNED NULL,
  pref_drink VARCHAR(20) NULL,
  pref_mode VARCHAR(20) NULL,
  customer_note TEXT NULL,
  staff_note TEXT NULL,
  style_ref VARCHAR(255) NULL,
  hold_expires_at DATETIME NULL,
  reminder_day_sent TINYINT(1) NOT NULL DEFAULT 0,
  reminder_hour_sent TINYINT(1) NOT NULL DEFAULT 0,
  review_sms_sent TINYINT(1) NOT NULL DEFAULT 0,
  cashback_given TINYINT(1) NOT NULL DEFAULT 0,
  cancelled_at DATETIME NULL,
  cancel_reason VARCHAR(255) NULL,
  completed_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_booking_code (code),
  KEY idx_booking_staff_time (staff_id, start_at),
  KEY idx_booking_user (user_id),
  KEY idx_booking_status (status, start_at),
  KEY idx_booking_group (group_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NULL,
  name VARCHAR(150) NOT NULL,
  duration_min SMALLINT NOT NULL,
  price INT NOT NULL,
  KEY idx_bitems_booking (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS waitlist (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  day DATE NOT NULL,
  staff_id INT UNSIGNED NULL,
  service_ids VARCHAR(255) NOT NULL,
  status VARCHAR(15) NOT NULL DEFAULT 'waiting', -- waiting, offered, booked, expired, cancelled
  token VARCHAR(40) NULL,
  offer_start DATETIME NULL,
  offer_staff_id INT UNSIGNED NULL,
  offer_expires_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  KEY idx_wait_day (day, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS style_notes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  booking_id INT UNSIGNED NULL,
  staff_id INT UNSIGNED NULL,
  notes TEXT NOT NULL,
  photo VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_style_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS prescriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NOT NULL,
  product_ids VARCHAR(255) NOT NULL,
  coupon_id INT UNSIGNED NULL,
  send_at DATETIME NOT NULL,
  sent TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY idx_presc_send (sent, send_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_pcat_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  name VARCHAR(180) NOT NULL,
  slug VARCHAR(200) NOT NULL,
  brand VARCHAR(100) NULL,
  sku VARCHAR(60) NULL,
  short_desc VARCHAR(300) NULL,
  description TEXT NULL,
  how_to_use TEXT NULL,
  price INT NOT NULL DEFAULT 0,
  sale_price INT NULL,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(255) NULL,
  gallery TEXT NULL,
  hair_types VARCHAR(100) NULL, -- straight,wavy,curly,thin
  finish VARCHAR(20) NULL,      -- matte, natural, shine
  hold VARCHAR(20) NULL,        -- light, medium, strong
  weight_g INT NULL,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sold_count INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_products_slug (slug),
  KEY idx_products_cat (category_id, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(12) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'awaiting_payment', -- awaiting_payment, paid, processing, shipped, ready_pickup, delivered, cancelled, refunded
  fulfillment VARCHAR(15) NOT NULL DEFAULT 'post', -- post, courier, pickup
  booking_id INT UNSIGNED NULL,
  staff_id INT UNSIGNED NULL, -- prescribing barber (commission)
  recipient_name VARCHAR(100) NULL,
  recipient_mobile VARCHAR(15) NULL,
  province VARCHAR(60) NULL,
  city VARCHAR(60) NULL,
  address VARCHAR(400) NULL,
  postal_code VARCHAR(15) NULL,
  subtotal INT NOT NULL DEFAULT 0,
  discount INT NOT NULL DEFAULT 0,
  shipping INT NOT NULL DEFAULT 0,
  credit_used INT NOT NULL DEFAULT 0,
  wallet_used INT NOT NULL DEFAULT 0,
  giftcard_used INT NOT NULL DEFAULT 0,
  giftcard_id INT UNSIGNED NULL,
  total INT NOT NULL DEFAULT 0,
  coupon_id INT UNSIGNED NULL,
  tracking_code VARCHAR(60) NULL,
  note VARCHAR(500) NULL,
  admin_note VARCHAR(500) NULL,
  stock_reduced TINYINT(1) NOT NULL DEFAULT 0,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_order_code (code),
  KEY idx_orders_user (user_id),
  KEY idx_orders_status (status),
  KEY idx_orders_booking (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  name VARCHAR(180) NOT NULL,
  price INT NOT NULL,
  qty INT NOT NULL,
  KEY idx_oitems_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS coupons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  title VARCHAR(150) NULL,
  type VARCHAR(10) NOT NULL DEFAULT 'percent', -- percent, fixed
  value INT NOT NULL,
  max_discount INT NULL,
  min_amount INT NOT NULL DEFAULT 0,
  scope VARCHAR(10) NOT NULL DEFAULT 'all', -- all, booking, shop
  user_id INT UNSIGNED NULL, -- personal coupon
  usage_limit INT NULL,
  per_user_limit INT NULL DEFAULT 1,
  used_count INT NOT NULL DEFAULT 0,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_coupon_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS coupon_uses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  coupon_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  ref_type VARCHAR(15) NOT NULL,
  ref_id INT UNSIGNED NOT NULL,
  amount INT NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_cuses (coupon_id, user_id),
  KEY idx_cuses_ref (ref_type, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  purpose VARCHAR(15) NOT NULL, -- booking, order, giftcard, membership, wallet
  ref_id INT UNSIGNED NOT NULL,
  amount INT NOT NULL,
  gateway VARCHAR(20) NOT NULL DEFAULT 'zarinpal',
  authority VARCHAR(64) NULL,
  ref_code VARCHAR(64) NULL,
  card_pan VARCHAR(30) NULL,
  status VARCHAR(15) NOT NULL DEFAULT 'init', -- init, paid, failed, cancelled
  message VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  verified_at DATETIME NULL,
  UNIQUE KEY uq_pay_authority (authority),
  KEY idx_pay_ref (purpose, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallet_tx (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  wallet VARCHAR(10) NOT NULL DEFAULT 'main', -- main, shop
  amount INT NOT NULL, -- positive credit, negative debit
  balance_after INT NOT NULL,
  reason VARCHAR(255) NOT NULL,
  ref_type VARCHAR(15) NULL,
  ref_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY idx_wtx_user (user_id, created_at),
  KEY idx_wtx_ref (ref_type, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NOT NULL,
  source VARCHAR(10) NOT NULL, -- service, product
  ref_id INT UNSIGNED NOT NULL,
  base_amount INT NOT NULL,
  amount INT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending', -- pending, paid
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_comm (source, ref_id, staff_id),
  KEY idx_comm_staff (staff_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NULL,
  product_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NOT NULL,
  staff_id INT UNSIGNED NULL,
  rating TINYINT NOT NULL,
  comment TEXT NULL,
  reply TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending', -- pending, approved, rejected
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_review_booking (booking_id),
  KEY idx_reviews_staff (staff_id, status),
  KEY idx_reviews_product (product_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gallery (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NULL,
  image VARCHAR(255) NOT NULL,
  staff_id INT UNSIGNED NULL,
  face_shapes VARCHAR(100) NULL, -- round,square,oval,long
  hair_types VARCHAR(100) NULL,  -- straight,wavy,curly,thin
  service_id INT UNSIGNED NULL,
  is_lookbook TINYINT(1) NOT NULL DEFAULT 1,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gift_cards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL,
  amount INT NOT NULL,
  balance INT NOT NULL,
  buyer_id INT UNSIGNED NULL,
  sender_name VARCHAR(100) NULL,
  recipient_name VARCHAR(100) NULL,
  recipient_mobile VARCHAR(15) NULL,
  message VARCHAR(300) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'awaiting_payment', -- awaiting_payment, active, used, void
  redeemed_by INT UNSIGNED NULL,
  expires_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_gift_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT NULL,
  price INT NOT NULL,
  duration_days SMALLINT NOT NULL DEFAULT 30,
  perks TEXT NULL, -- JSON: [{"service_id":1,"count":2}]
  shop_discount_pct TINYINT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS memberships (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'awaiting_payment', -- awaiting_payment, active, expired, cancelled
  remaining TEXT NULL, -- JSON {"service_id": count}
  shop_discount_pct TINYINT NOT NULL DEFAULT 0,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  price INT NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_mem_user (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_templates (
  `key` VARCHAR(50) NOT NULL PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  body TEXT NOT NULL,
  pattern_code VARCHAR(60) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(15) NOT NULL,
  template VARCHAR(50) NULL,
  body TEXT NULL,
  provider VARCHAR(20) NOT NULL,
  status VARCHAR(10) NOT NULL,
  response VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_sms_created (created_at),
  KEY idx_sms_mobile (mobile)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS otp_codes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mobile VARCHAR(15) NOT NULL,
  code_hash VARCHAR(255) NOT NULL,
  attempts TINYINT NOT NULL DEFAULT 0,
  used TINYINT(1) NOT NULL DEFAULT 0,
  ip VARCHAR(45) NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_otp_mobile (mobile, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  `key` VARCHAR(120) NOT NULL PRIMARY KEY,
  hits INT NOT NULL DEFAULT 0,
  reset_at INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  details VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_act_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(150) NOT NULL,
  body MEDIUMTEXT NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_pages_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(300) NOT NULL,
  answer TEXT NOT NULL,
  sort INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chairs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(50) NOT NULL,
  token VARCHAR(20) NOT NULL,
  staff_id INT UNSIGNED NULL,
  UNIQUE KEY uq_chair_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
