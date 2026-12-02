# Wallet partial refund — acceptance (DB `1.1.1`)

Scope: remaining-reversible math, pending partials that still release once, amount-only refunds, cancel-after-partial, idempotent discrepancies.

## Source invariants (static / pure PHP)

Run (when PHP CLI available):

```bash
php elementor-market/modules/wallet/tests/logic_remaining_reversible.php
```

| Case | Expected |
|------|----------|
| Partial pending 20k of 80k | `sale_credit.amount=60k`, status stays `pending`, wallet `pending` −20k |
| Hold expiry after partial | `release_pending` moves **60k once** (current amount), not original 80k |
| Two partials | Second capped by `remaining_reversible`; never exceed `original_net` |
| Cancel after partial | Only remaining reversed |
| Amount-only partial | One `unallocated_amount_refund` discrepancy; **no** blind full reverse |
| Amount-only verified full | Per-item reverse of `remaining_reversible` only |
| Refund after payout | One `refund_after_payout` row; retry idempotent on `(reason, reference_type, reference_id)` |
| Concurrent release vs partial | Money moves once (pending reduce **or** available debit) |

Invariant after any refund sequence: `|sale_reversal| + remaining credit (pending/completed amount) = original_net`.

## Staging WP + WooCommerce (not executed in this agent environment)

Mark each as **اجرانشده** until run on staging:

1. Idempotent credit on processing→completed — اجرانشده
2. Multi-vendor order nets — اجرانشده
3. Hold release CAS — اجرانشده
4. Payout complete/reject once — اجرانشده
5. Partial refund before release + leftover release — اجرانشده
6. Refund after available — اجرانشده
7. Refund after payout → finance discrepancy — اجرانشده
8. Amount-only partial → discrepancy only — اجرانشده
9. Cancel after partial — اجرانشده

## Legacy data note

Credits already force-marked `reversed` by the old pending-partial bug may have stuck leftover. Diagnostic only (no auto-clawback):

```sql
SELECT id, amount, status, meta FROM wp_em_wallet_transactions
WHERE type = 'sale_credit' AND status = 'reversed' AND amount > 0;
```

## Policy

No automatic clawback from future sales / forced negative balance. Finance resolves open discrepancies manually.
