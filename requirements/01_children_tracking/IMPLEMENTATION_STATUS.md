# 01 Children Tracking — Implementation Status

Status: **Implemented and acceptance-tested**  
Completed: **1 September 2026**

This implementation follows `Termly_Tracker_Requirements.docx`, `Termly_Tracker_Reference_UI.png`, `27_Month_Progress_Review.docx`, `27_Month_Reference_Visual.jpg`, and `Weekly_Menu_Reference.jpg`.

## Requirement coverage

| Reference | Delivered outcome | Main entry point |
|---|---|---|
| Termly Tracker | A one-child, one-term form records child, DOB, room, key person, term and review date. It includes all 8 required groups and all 16 criteria, with one Beginning / Developing / Secure radio choice per criterion and optional notes for every area. Strengths, next steps, parent comments and completed-by details are retained. | Tracking → Termly Tracking → New tracker |
| Termly workflow | Incomplete work can be saved as a draft. Completion is blocked until all 16 assessment choices have been made. The list shows term, status and `x/16` progress. Each child supports a new tracker, editing, filtered history and an A4 PDF. | Tracking → Termly Tracking / View history |
| 27-Month Progress Review | The form includes child details, current age, key person/childminder, parent/carer contributor, completion and parent-provided dates, and an optional recent photo. All six named sections are implemented with practitioner observations and Parent Voice where required. | Tracking → 27 Month Check → New review |
| 27-month actions and workflow | Split Setting and Parent/Carer agreed actions, final parent comments, draft/complete controls, history and A4 PDF are implemented. Completed reviews require all six practitioner sections, contributor name and both agreed-action fields. | Tracking → 27 Month Check / View history |
| Age window and reminders | Children aged 27–35 months are marked in the review window; younger children show as upcoming and unreviewed children above 35 months show as overdue. A completed review clears the age-based alert and suppresses its automatic Calendar reminder. | Tracking → 27 Month Check / Calendar |
| Weekly Menu | The editable reference-style grid uses Monday–Friday rows and Breakfast, Morning snack, Lunch, Afternoon snack and Tea columns, followed by Comments or changes. Plans support create, edit, delete, saved history and landscape PDF printing. | Children → child profile → Menu plans |
| Security | Review records, histories, photos, menu plans and PDF downloads are nursery-scoped. Cross-nursery record access is rejected. | All tracking/menu endpoints |

## Database change

- `2026_09_01_000130_extend_child_progress_reviews_for_detailed_tracking.php`
  - adds term and key person
  - adds structured termly assessment and 27-month review JSON
  - adds review photo and parent-provided date

## Verification

- Children Tracking acceptance suite: `php artisan test --filter=ChildrenTrackingDetailedTest` — **3 passed**
- Full regression suite: `php artisan test` — **101 passed**
- Blade compilation: `php artisan view:cache` — **passed**

The focused suite verifies draft and completion rules, all 16 termly criteria, all six 27-month sections, review history, PDFs, the age window, Monday–Friday menu structure and nursery isolation.
