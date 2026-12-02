# Wallet hardening — acceptance checklist

DB version: `1.1.0` (theme bump runs `Schema::install()` via `em_marketplace_maybe_install`).

## Cases to verify on a staging WP + WooCommerce

1. **Idempotent credit**  
   Mark the same order `processing` then `completed` (or re-fire `em_process_order_earnings`).  
   Expect: one `sale_credit` row per order item (`uniq_type_ref`).

2. **Multi-vendor order**  
   Two products with different `_em_vendor_id`.  
   Expect: each vendor wallet credited with its own net after commission.

3. **Hold release**  
   Set `em_hold_days` to 0 for instant available, or run `do_action('em_release_pending_balances')` after `available_at`.  
   Expect: pending → available once; re-run does not double-add (`status='pending'` CAS).

4. **Payout request + concurrent reject/complete**  
   Request payout, then complete with transaction code + deposit id.  
   Second complete/reject returns error; reject refunds reserved amount only once (`payout_refund` unique on payout id).

5. **Partial refund before release**  
   Refund one line while credit still `pending`.  
   Expect: pending reduced; `sale_reversal` logged.

6. **Refund after release (available)**  
   Expect: available decreased by proportional vendor net.

7. **Refund after payout**  
   Expect: open row in **المنتور مارکت → اختلاف‌های مالی**; available not forced negative.

8. **Finance role**  
   User with role `em_finance` can open تسویه‌ها / اختلاف‌های مالی; cannot manage vendors/settings without extra caps.

## Policy note

Automatic clawback from future sales / forced negative balance is **not** enabled. Resolve discrepancies manually after product-owner policy.
