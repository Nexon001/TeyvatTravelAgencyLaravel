USE teyvat_travel;
DROP PROCEDURE IF EXISTS sp_package_book;
DROP PROCEDURE IF EXISTS sp_my_packages;
DELIMITER $$
CREATE PROCEDURE sp_package_book(IN p_pkg BIGINT, IN p_customer BIGINT, IN p_ref VARCHAR(12), IN p_name VARCHAR(255), IN p_email VARCHAR(255), IN p_phone VARCHAR(40), IN p_in DATE)
BEGIN
  DECLARE v_days INT; DECLARE v_slots INT; DECLARE v_used INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
  START TRANSACTION;
  SELECT days, total_slots INTO v_days, v_slots FROM tour_packages WHERE id = p_pkg AND is_active FOR UPDATE;
  SELECT COUNT(*) INTO v_used FROM bookings WHERE tour_package_id = p_pkg AND status <> 'cancelled';
  IF v_days IS NULL OR v_used >= v_slots THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Package unavailable';
  END IF;
  INSERT INTO bookings (customer_id, tour_package_id, reference, name, email, phone, check_in, check_out, days, status, created_at, updated_at)
  VALUES (p_customer, p_pkg, p_ref, p_name, p_email, p_phone, p_in, p_in + INTERVAL (v_days - 1) DAY, v_days, 'pending', NOW(), NOW());
  COMMIT;
END$$
CREATE PROCEDURE sp_my_packages(IN p_customer BIGINT)
  SELECT b.*, p.title, DATEDIFF(b.check_in, CURDATE()) AS days_to_go
  FROM bookings b LEFT JOIN tour_packages p ON p.id = b.tour_package_id
  WHERE b.customer_id = p_customer ORDER BY b.id DESC$$
DELIMITER ;
