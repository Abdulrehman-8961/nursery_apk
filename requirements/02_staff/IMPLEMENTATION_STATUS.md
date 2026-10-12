# 02 Staff — Implementation Status

Status: **Implemented and acceptance-tested**  
Completed: **1 September 2026**

Both source templates were reviewed field by field. Their original DOCX files remain unchanged; the application now provides persistent, validated and printable workflows for the same information.

## Requirement coverage

| Source requirement | Delivered outcome |
|---|---|
| Staff employment agreement | A nursery owner can create, save as draft, complete, reopen and print an agreement for each staff member. |
| Employee and employment details | Name, address, mobile, emergency contact, National Insurance number, DBS number, start date and job title are stored with the agreement. |
| Hours and pay | Monday–Friday working hours, total weekly hours, hourly pay, weekly total and monthly wage are captured. The form can calculate weekly pay from hours and rate. |
| Bank and payment terms | Account holder details, account number, sort code, month-end payment consent and holiday-pay terms are included. National Insurance and bank fields are encrypted at rest. |
| Contract clauses | Every key-worker, setting, attendance, notice and own-child clause from the template is presented in the agreement and included in its PDF. |
| Sign-off | Employee and employer names, signatures and dates are required before an agreement can be marked completed. |
| Two staff references | Reference 1 and Reference 2 are separate persistent records, each with draft and completed states. |
| Referee assessment | Referee identity, relationship, contact details, time known, reliability, professionalism, work with children/colleagues and suitability comments are captured. |
| Safeguarding and recommendation | The form records any reason the candidate should not work with children, supporting details, recommendation and reservations. |
| Office use | Receipt status, checker, check date, outcome, follow-up and notes are stored for each reference. |
| Confidential handling | Structured reference records and their PDF pack are nursery-owner-only and nursery-scoped. Staff self-service document lists do not expose reference upload categories. |
| Printing | Employment agreements and a two-page reference pack download as PDFs; blank or partially completed records can also be printed for offline completion. |
| Staff-file integration | Agreement and reference status cards appear in the staff file, with direct links from the staff register and edit screen. Existing supporting document uploads remain available. |

## Database change

- `2026_09_01_000140_create_staff_contracts_and_references_tables.php`

This migration creates `staff_contracts` and `staff_references`, enforces one agreement and two numbered references per staff member, and keeps every record linked to its nursery.

## Main entry points

- Staff → Agreement
- Staff → References
- Staff → Staff file

## Verification

- Staff acceptance suite: `php artisan test --filter=StaffRequirementsCompletionTest`
- Full regression suite: `php artisan test`
- Blade compilation: `php artisan view:cache`

The staff acceptance suite checks draft/completed validation, encrypted sensitive fields, both reference records, PDF responses, confidentiality, nursery isolation and staff-file integration.
