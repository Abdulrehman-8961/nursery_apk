# 04 Fire Safety — Implementation Status

Status: **Implemented and acceptance-tested**  
Completed: **2 September 2026**

All four source DOCX files were reviewed structurally and as ten rendered pages, and the supplied evacuation-procedure image was inspected in full. The original requirement files remain unchanged.

## Fire drill record and automatic log

| Requirement | Delivered outcome |
|---|---|
| One-page record fields | Date, time, children/staff present, evacuation time, all four Yes/No safety checks, problems, action needed, completed by, outcome and comments. |
| Automatic log | Saving one record immediately adds it to the historical log without duplicate entry. |
| Record actions | View, edit, remove, individual Print/PDF and Save & Print are available. |
| Log actions | Date-range filtering and a printable/exportable PDF log are available. |
| Action follow-up | A problem, failed safety check or Action Required outcome opens a highlighted action with a due date and resolution audit. |
| Reminders | Next-drill and open-action due dates appear automatically in Calendar. |
| Evacuation map link | The current site-specific map is available while completing or reviewing a drill. |

## Evacuation map

The map manager supports uploading PDF/JPG/PNG files or creating a structured site record with all eight source areas: main exit, alternative exit, evacuation routes, assembly point, alarm points, extinguishers, first-aid point and special-assistance areas.

Every replacement creates a new numbered version and retains the previous one. Uploaded/updated time, uploader, reviewer, review date, next review date and review notes are recorded. Current and historical versions can be viewed and printed/downloaded; current-map reviews appear automatically in Calendar.

## Fire plan and procedure

The editable Fire and Evacuation Plan includes the assembly point, emergency contact, evacuation procedure, staff responsibilities and risk-reduction controls derived from the supplied reference. The original reference image is displayed alongside the editable plan. The printable plan includes the current map and recent drill chart.

## Fire-plan risk assessment

All 16 hazards from `Fire_Plan_Risk_Assessment_Template.docx` are preloaded with editable risk, control and row-level review fields. Assessments support draft/completed status, overall and next-review dates, completed-by audit, history and landscape PDF export. Completed assessment reviews appear automatically in Calendar.

## Database change

- `2026_09_01_000160_complete_fire_safety_requirements.php`

This migration extends the existing fire-drill table and adds evacuation-map version, fire-risk assessment and assessment-item tables without removing legacy drill or plan data.

## Main entry points

- Compliance → Fire Drills
- Compliance → Fire Plan
- Compliance → Evacuation Map
- Compliance → Fire Risk Assessments
- Calendar → automatic drill, action, map-review and risk-review reminders

## Verification

- Fire Safety acceptance suite: `php artisan test --filter=FireSafetyRequirementsCompletionTest`
- Existing project overview Fire/Outings regression: `php artisan test --filter=ProjectOverviewCompletionTest`
- Navigation regression: `php artisan test --filter=DocsAlignedNavigationTest`
- Blade compilation: `php artisan view:cache`
- PDF visual QA: individual drill record, drill log, structured evacuation map, fire plan and 16-row risk assessment

The focused suite verifies every source field, automatic log creation, follow-up validation/resolution, all eight map areas, upload and version history, all 16 risk rows, source-image fidelity, PDFs, Calendar reminders and cross-nursery access controls.
