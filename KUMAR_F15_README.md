# F15 double-billing fix: for Kumar Shagata Biswas

Base: `main` at commit b173d8b. The code is AI-assisted (Claude Code).
Say so in your commit and in SRS Section 9.
Read every line before you commit: the faculty may ask you to explain or change it in the viva.

## The bug

Three-way matching (F15) compared each invoice with the full quantity accepted on the goods receipt.
It never looked at earlier invoices.
So if a supplier sent invoice INV-A for 10 kg of flour and later INV-B for the same 10 kg, **both** were marked `matched`.
Both could then be posted to the supplier ledger (F16), and the restaurant would pay for the flour twice.

## The fix

`app/Services/InvoiceMatchingService.php`:
- New `alreadyInvoiced()`: adds up the quantity of a PO line on earlier invoices that will be paid, meaning status `matched` or `accepted_after_dispute` (the list is in `BILLED_STATUSES`).
- billable = accepted − already invoiced. An invoice line now matches only if its quantity equals the billable quantity.
- An invoice still in `discrepancy` doesn't count as billed. If a wrong invoice is replaced by a corrected one, the corrected one can still match.
- The check and the save now run in one `DB::transaction`, with the purchase order locked (`lockForUpdate`). Two invoices entered at the same moment can't both match.
- `match_results` now also stores `already_invoiced` and `billable`.

`resources/views/invoices/match.blade.php`: under "Accepted" the page now shows, for example, "10 already billed · 0 left to bill", so the user sees why an invoice failed.

`tests/Feature/InvoiceDoubleBillingTest.php`: 4 new tests.
- A second invoice for the same goods is a discrepancy and can't be posted to the ledger.
- Billing on one order doesn't affect another order.
- An invoice accepted after a dispute counts as billed.
- A wrong invoice still in discrepancy doesn't use up the goods.

The first and third tests fail on the old code and pass with the fix.

## Steps

Set your own Git name and email in the folder first: `git config user.name "..."` and `git config user.email "..."`.

```bash
git checkout main
git pull
git checkout -b kumar/f15-double-billing
# unzip this file inside the project folder, so the 3 files replace or add at the same paths
php artisan test --filter=InvoiceDoubleBillingTest     # 4 pass
php artisan test                                       # everything passes
git add app/Services/InvoiceMatchingService.php resources/views/invoices/match.blade.php tests/Feature/InvoiceDoubleBillingTest.php
git commit -m "F15: do not match goods that were already billed on another invoice" -m "AI-assisted (Claude Code)."
git push -u origin kumar/f15-double-billing
```

Then open a pull request on GitHub into `main`.

## Write these yourself in docs/SRS.md

- Section 8: one row for each of the 4 tests (feature, scenario, expected result, "Passed (automated: InvoiceDoubleBillingTest)").
- Section 9: one line saying this F15 change was AI-assisted, and what you checked.
- Section 10: your own entry. List the features you own and what you did on each.

## A follow-up you can do yourself (good viva material)

One gap is still open.
An invoice in `discrepancy` can later be accepted through a dispute (F14, `DisputeService::resolve()` with `accept_invoice`).
If another invoice for the same goods was matched in the meantime, both become payable.
Try to fix it on your own:
1. In `resolve()`, before setting `accepted_after_dispute`, check that the quantity on this invoice is not more than accepted − already billed.
2. Write a test for it.

## Practise before the viva

1. Change `$billable` back to `$accepted`, run `php artisan test --filter=InvoiceDoubleBillingTest`, and see which tests fail. Then undo with `git checkout -- app/Services/InvoiceMatchingService.php`.
2. Be ready to explain:
   - what "three-way" means (PO price, receipt quantity, invoice);
   - why a discrepancy invoice doesn't count as billed;
   - why the order is locked during matching.
