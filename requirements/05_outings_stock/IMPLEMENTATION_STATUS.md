# 05 Outings and Stock — Implementation Status

Status: **Complete**

## Source files reviewed

- `Outings_Card_Reference.jpg` — visually inspected at original resolution.
- `Stock_List_Requirements.docx` — rendered to PDF and visually inspected (1 page).

The original requirement files remain unchanged in this folder.

## Outings card coverage

The printable Outing Card workflow now provides:

- Six cut-out child emergency cards per A4 sheet, matching the 2-column × 3-row reference structure.
- The reference instruction to use emergency records/contact details off the premises.
- Child name, address, telephone number, date of birth and GP name.
- The emergency medical-treatment authorisation statement.
- A clear granted/not-recorded permission status.
- Child name, parent name, signature/signed-by value and signed date.
- Missing-field readiness warnings in the outing form, cards list and PDF.
- Additional operational outing sheet containing itinerary details, checklist, risk link, emergency contacts, medical alerts and notes.
- Persistent outing register, child selection, calendar date, edit/delete actions, printable register and tenant-scoped downloads.

Emergency-card details are read from the persistent child profile, including `consent_permissions.emergency_medical_treatment`, `signed_by` and `signed_at`. GP names support both the current child-doctors records and the legacy child GP field.

## Stock-list coverage

All 33 starter items from the DOCX are available under the exact source categories:

- **Groceries (12):** Milk, Bread, Cheese, Butter, Eggs, Fruit, Vegetables, Cereal, Pasta, Rice, Snacks, Juice.
- **Household (6):** Toilet Roll, Kitchen Roll, Bin Bags, Washing Up Liquid, Laundry Detergent, Cleaning Spray.
- **Baby Care (4):** Nappies, Baby Wipes, Sudocrem, Hand Soap.
- **Amazon / Online (5):** Toys, Books, Crafts, Storage, Equipment.
- **Kosher Store (6):** Kosher Meat, Chicken, Fish, Challah, Kosher Dairy, Kosher Snacks.

Existing nurseries receive missing source items through scoped data migrations; case-insensitive name collisions are normalized to the exact official label/category while custom suppliers remain untouched. New nurseries receive the complete starter catalog on first use. Previous generic starter rows are retained for backward compatibility and no user-managed catalog data is removed.

The existing stock workflow also retains custom item/category/supplier management, quantities, ordering, draft notes, email sending/resending, history and CSV/PDF export.

## Key implementation files

- `app/Support/StockStarterCatalog.php`
- `app/Http/Controllers/OutingController.php`
- `app/Http/Controllers/LowStockController.php`
- `app/Models/Child.php`
- `resources/views/pdf/outing_card.blade.php`
- `resources/views/outings/form.blade.php`
- `resources/views/outings/records.blade.php`
- `resources/views/low_stock/index.blade.php`
- `database/migrations/2026_09_02_000170_backfill_outings_stock_starter_catalog.php`
- `database/migrations/2026_09_02_000171_normalize_outings_stock_starter_catalog.php`
- `tests/Feature/OutingsStockRequirementsCompletionTest.php`

## Acceptance verification

- Scoped migrations `000170` (backfill) and `000171` (exact label/category normalization) applied successfully.
- Focused Outings/Stock acceptance suite: **4 passed**.
- Existing Project Overview regression suite: **6 passed**.
- Navigation and route regression suite: **33 passed**.
- Complete Laravel test suite: **116 passed**.
- Blade templates compiled successfully.
- Visual PDF QA passed: six complete emergency cards on the first A4 sheet, overflow and missing-permission state on the next sheet, compact operational appendix, and an unclipped one-page stock report.
