USE precious_satin_bouquet;

CREATE TEMPORARY TABLE order_number_migration AS
SELECT id, user_id, order_no AS old_order_no,
       CONCAT('ORD-', LPAD(id, 5, '0')) AS new_order_no
FROM orders;

START TRANSACTION;

UPDATE notifications n
JOIN order_number_migration m
  ON n.user_id = m.user_id
 AND n.message LIKE CONCAT('%', m.old_order_no, '%')
SET n.message = REPLACE(n.message, m.old_order_no, m.new_order_no),
    n.title = REPLACE(n.title, m.old_order_no, m.new_order_no);

UPDATE orders o
JOIN order_number_migration m ON m.id = o.id
SET o.order_no = CONCAT('MIGRATING-ORD-', o.id);

UPDATE orders o
JOIN order_number_migration m ON m.id = o.id
SET o.order_no = m.new_order_no;

COMMIT;

DROP TEMPORARY TABLE order_number_migration;
