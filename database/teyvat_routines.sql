USE teyvat_travel;
DROP TRIGGER IF EXISTS bookings_before_insert;
DROP TRIGGER IF EXISTS bookings_before_update;
DROP PROCEDURE IF EXISTS sp_kpis;
DROP PROCEDURE IF EXISTS sp_booking_search;
DROP PROCEDURE IF EXISTS sp_booking_set_status;
DROP PROCEDURE IF EXISTS sp_package_list;
DROP PROCEDURE IF EXISTS sp_package_save;
DROP PROCEDURE IF EXISTS sp_package_delete;
DROP PROCEDURE IF EXISTS sp_passenger_list;
DROP PROCEDURE IF EXISTS sp_passenger_save;
DROP PROCEDURE IF EXISTS sp_passenger_delete;
DELIMITER $$

CREATE TRIGGER bookings_before_insert BEFORE INSERT ON bookings FOR EACH ROW
BEGIN
  SET NEW.invoice_reference = CONCAT('INV-', NEW.reference);
  SET NEW.payment_deadline = LEAST(NEW.check_in, CURDATE() + INTERVAL 3 DAY);
  IF NEW.tour_package_id IS NOT NULL THEN
    SET NEW.total_amount = (SELECT price FROM tour_packages WHERE id = NEW.tour_package_id);
  END IF;
END$$

CREATE TRIGGER bookings_before_update BEFORE UPDATE ON bookings FOR EACH ROW
BEGIN
  IF OLD.status = 'cancelled' AND NEW.status <> 'cancelled' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A cancelled booking cannot be reopened';
  END IF;
END$$

CREATE PROCEDURE sp_kpis()
  SELECT COUNT(*) AS total, COALESCE(SUM(status='pending'),0) AS pending,
    COALESCE(SUM(status='confirmed'),0) AS confirmed,
    (SELECT COUNT(*) FROM tour_packages WHERE is_active) AS packages,
    COALESCE(SUM(IF(status='confirmed', total_amount, 0)),0) AS revenue
  FROM bookings$$

CREATE PROCEDURE sp_booking_search(IN p_q VARCHAR(100), IN p_status VARCHAR(20))
  SELECT * FROM bookings
  WHERE (p_q = '' OR reference LIKE CONCAT('%',p_q,'%') OR name LIKE CONCAT('%',p_q,'%') OR email LIKE CONCAT('%',p_q,'%'))
    AND (p_status = '' OR status = p_status)
  ORDER BY id DESC$$

CREATE PROCEDURE sp_booking_set_status(IN p_id BIGINT, IN p_status VARCHAR(20), IN p_user BIGINT)
BEGIN
  UPDATE bookings SET status = p_status, updated_at = NOW() WHERE id = p_id AND status <> p_status;
  IF ROW_COUNT() > 0 THEN
    INSERT INTO booking_events (booking_id, user_id, type) VALUES (p_id, p_user, p_status);
  END IF;
END$$

CREATE PROCEDURE sp_package_list()
  SELECT p.*, GREATEST(CAST(p.total_slots AS SIGNED) - COUNT(b.id), 0) AS slots_left
  FROM tour_packages p
  LEFT JOIN bookings b ON b.tour_package_id = p.id AND b.status <> 'cancelled'
  GROUP BY p.id ORDER BY p.title$$

CREATE PROCEDURE sp_package_save(IN p_id BIGINT, IN p_title VARCHAR(160), IN p_days INT, IN p_price DECIMAL(10,2), IN p_slots INT, IN p_active BOOLEAN)
BEGIN
  IF p_id IS NULL THEN
    INSERT INTO tour_packages (title, days, price, total_slots, is_active, created_at, updated_at)
    VALUES (p_title, p_days, p_price, p_slots, p_active, NOW(), NOW());
  ELSE
    UPDATE tour_packages SET title=p_title, days=p_days, price=p_price, total_slots=p_slots,
      is_active=p_active, updated_at=NOW() WHERE id=p_id;
  END IF;
END$$

CREATE PROCEDURE sp_package_delete(IN p_id BIGINT)
  DELETE FROM tour_packages WHERE id = p_id$$

CREATE PROCEDURE sp_passenger_list(IN p_booking BIGINT)
  SELECT * FROM passengers WHERE booking_id = p_booking ORDER BY id$$

CREATE PROCEDURE sp_passenger_save(IN p_id BIGINT, IN p_booking BIGINT, IN p_name VARCHAR(150), IN p_birth DATE, IN p_nat VARCHAR(80))
BEGIN
  IF p_id IS NULL THEN
    INSERT INTO passengers (booking_id, full_name, birth_date, nationality, created_at, updated_at)
    VALUES (p_booking, p_name, p_birth, p_nat, NOW(), NOW());
  ELSE
    UPDATE passengers SET full_name=p_name, birth_date=p_birth, nationality=p_nat, updated_at=NOW()
    WHERE id=p_id AND booking_id=p_booking;
  END IF;
END$$

CREATE PROCEDURE sp_passenger_delete(IN p_id BIGINT, IN p_booking BIGINT)
  DELETE FROM passengers WHERE id = p_id AND booking_id = p_booking$$
DELIMITER ;
