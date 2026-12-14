USE autoline_db;
-- Run once. Preserve all supplier IDs and historical orders.
ALTER TABLE suppliers ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1;
-- Keep five suppliers with the most purchase orders, breaking ties by ID.
CREATE TEMPORARY TABLE keep_suppliers AS SELECT s.supplier_id FROM suppliers s LEFT JOIN purchase_orders o ON o.supplier_id=s.supplier_id GROUP BY s.supplier_id ORDER BY COUNT(o.order_id) DESC,s.supplier_id LIMIT 5;
UPDATE suppliers s LEFT JOIN keep_suppliers k ON k.supplier_id=s.supplier_id SET s.active=IF(k.supplier_id IS NULL,0,1);
DROP TEMPORARY TABLE keep_suppliers;
