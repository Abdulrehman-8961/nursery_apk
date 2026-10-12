# 00 Project Overview — Implementation Status

Status: **Implemented and acceptance-tested**  
Completed: **1 September 2026**

This matrix covers the requirements stated in `Software_Development_Requirements.docx`. Existing working modules were retained; overview placeholders were replaced where the requirement needed persistence, editing, printing, reminders, or cross-module links.

## Requirement coverage

| Area | Delivered outcome | Main entry point |
|---|---|---|
| Children | Funding code, funding information and expiry are stored in the child profile and shown in Finance/Calendar. The child profile, today log and flagged text-message contacts are printable/downloadable. Required documents support multiple files. Custom child Menu Plans support create, edit, delete and landscape PDF printing. Booking stays in the child profile and is surfaced alongside funding in Finance. | Children → List / child profile / Menu plans |
| Staff | Staff can be invited by email or created directly in the office. Staff profiles are printable. The original employment agreement is now a structured draft/completion workflow with working hours, pay, bank details, all contractual clauses, dual signatures and PDF printing. Two confidential structured reference forms include safeguarding checks, recommendations, office verification and a printable reference pack. Sensitive agreement data is encrypted at rest and reference records are restricted to the nursery owner. Existing file uploads still cover DBS, training certificates, contract, references and other documents. Key Children can be filtered to one visible room and printed as a chart. | Staff → Agreement / References / Staff Records |
| Curriculum | Weekly Planning CRUD/library, Weekly Child Photo, 7 Areas of Learning and the curriculum folder/file-explorer workflow remain active. Daily Schedule is removed from current overview/navigation while its legacy URL remains safe for old bookmarks. | Curriculum |
| Tracking | The Termly Tracker now implements 8 development groups and 16 Beginning/Developing/Secure assessments with drafts, history and A4 PDF. The detailed 27-Month Review implements six parent-inclusive sections, agreed actions, photo, the 27–35 month window, drafts/history and A4 PDF. Completed reviews clear the automatic age reminder. Learning Evidence links observations, portfolios, child logs and curriculum folders. | Tracking → Termly Tracking / 27 Month Check / Learning Evidence |
| Calendar | A central red/amber/green priority calendar supports manual CRUD reminders. It automatically includes funding expiry, child-review due dates, 27-month dates, staff DBS/training/document expiry, fire-drill due dates, outings and safeguarding follow-ups. The next reminders also appear on the dashboard. | Calendar |
| Compliance | The Compliance hub now has a structured six-section library containing all 35 policy/procedure titles enumerated by the source index. Supplied content is retained, each policy has effective/review dates, applicability, status, no-change review, changed-version history, print/PDF and automatic Calendar review reminders. Separate daily (38 items), weekly (19), monthly (23), annual (30) and 24 trigger-based risk templates support drafts, completion validation, actions, audit history and PDFs. The exact accident/incident/existing-injury form stores its ten source fields, front/back body-map notes, draft/completed status, signatures and an individual PDF. Existing Safeguarding Concern, Health & Safety, medical, incident-report and compliance-report workflows remain linked. | Compliance → Policies / Risk Assessments / Accident & Injury Forms |
| Health & Safety / Fire | Medical, incident and risk tools remain linked under Health & Safety. Fire Drills are persistent and printable with date/time, evacuation duration, register headcounts, outcome/actions and next reminder. The editable Fire Plan stores instructions, assembly point, staff responsibilities, risk notes and an uploaded map, and prints with a drill chart. | Compliance → Health & Safety / Fire Safety |
| Outings | Each persistent outing stores date/time, location, children, staff in charge, phone/emergency contact, linked risk item, status, notes, editable outing-card fields and preparation checklist. The register and outing card both print to PDF with essential child/contact/medical information. | Outings |
| Stock | The reusable stock catalogue now has custom item, category-title and supplier fields. New catalogues start with ASDA, Amazon, Cleaning, Food & Kitchen, Toiletries and Learning examples. Existing reorder, quantity, alert, history, CSV and PDF workflows remain active. | Stock / Low Stock tool |
| Finance | Existing payment invoices remain the source of truth and now have a print action. The Finance funding chart shows child, code, information, expiry and booking range; expiry dates create Calendar reminders. The overview document marks broader finance redesign as a review/discussion item, so the implemented screen is the functional baseline for that later sign-off. | Finance → Invoices / Funding Codes |
| Settings / Rooms | Administrators can mark a room visible or hidden. Hidden rooms remain available in Settings for reactivation but are globally excluded from operational room selectors, dashboards, registers and related workflows. | Settings → Rooms |
| Removed/relocated items | Sleep Reports and Daily Schedule are absent from current navigation. Termly Reminders are absent from the current Tracking overview and replaced by Calendar automation. Risk Compliance lives under Compliance. Legacy routes remain available where existing tests/bookmarks require compatibility. | Navigation / Calendar / Compliance |
| Ofsted-ready structure | Policies, inspection readiness, missing documents, expiring certificates, evidence folder, parent feedback, policy review dates, actions and checklist pages remain organised for future Ofsted work. Fire pages now link to the working Fire Safety records. | Ofsted Ready |

## Database changes

- `2026_09_01_000001_add_text_message_preferences_to_children_table.php`
- `2026_09_01_000100_complete_project_overview_modules.php`
- `2026_09_01_000110_add_category_and_supplier_to_stock_catalog.php`
- `2026_09_01_000120_create_safeguarding_concerns_table.php`
- `2026_09_01_000130_extend_child_progress_reviews_for_detailed_tracking.php`
- `2026_09_01_000140_create_staff_contracts_and_references_tables.php`
- `2026_09_01_000150_complete_compliance_policies_requirements.php`

## Verification

- Existing regression suite: `php artisan test`
- Overview acceptance suite: `php artisan test --filter=ProjectOverviewCompletionTest`
- Navigation acceptance suite: `php artisan test --filter=DocsAlignedNavigationTest`
- Staff templates acceptance suite: `php artisan test --filter=StaffRequirementsCompletionTest`
- Compliance policies acceptance suite: `php artisan test --filter=CompliancePoliciesRequirementsCompletionTest`
- Blade compilation: `php artisan view:cache`

The overview acceptance suite covers nursery scoping, direct staff creation, multiple staff documents, PDFs, reviews, automatic Calendar records, Fire Safety, Outings, room visibility, Safeguarding and stock-category customisation.
