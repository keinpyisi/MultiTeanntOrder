Expense Calculation logic

For 2026/04 accounting data
the total must be 

448930.00

-- SELECT
--   COALESCE(SUM(COALESCE(ehp.quantity, 0)::numeric * COALESCE(ehp.price, 0)::numeric), 0) AS expense_total_price_2026_04
-- FROM fuji.expense_has_product ehp
-- WHERE COALESCE(ehp.supplier_confirmed, 0) = 1
--   AND COALESCE(ehp.rejected::int, 0) = 0
--   AND COALESCE(ehp.rejected_confirm::int, 0) = 0
--   AND ehp.confirmed_delivery_date IS NOT NULL
--   AND TRIM(ehp.confirmed_delivery_date::text) <> ''
--   AND EXISTS (
--     SELECT 1
--     FROM fuji.expense_has_invoice ehi
--     WHERE ehi.expense_expense_id = ehp.expense_expense_id
--       AND ehi.product_product_id = ehp.product_product_id
--       AND ehi.accounting_target_month = '2026-04'
--   );

-- SELECT
--   COALESCE(SUM(COALESCE(ohp.quantity, 0)::numeric * COALESCE(ohp.price, 0)::numeric), 0) AS order_total_price_2026_04
-- FROM fuji.order_has_product ohp
-- WHERE COALESCE(ohp.supplier_confirmed, 0) = 1
--   AND COALESCE(ohp.rejected::int, 0) = 0
--   AND COALESCE(ohp.rejected_confirm::int, 0) = 0
--   AND ohp.confirmed_delivery_date IS NOT NULL
--   AND TRIM(ohp.confirmed_delivery_date::text) <> ''
--   AND EXISTS (
--     SELECT 1
--     FROM fuji.order_has_invoice ohi
--     WHERE ohi.order_order_id = ohp.order_order_id
--       AND ohi.product_product_id = ohp.product_product_id
--       AND ohi.accounting_target_month = '2026-04'
--   );