# 03 Compliance & Policies — Implementation Status

Status: **Implemented and acceptance-tested**  
Completed: **1 September 2026**

All nine source DOCX files were reviewed structurally and as 50 rendered pages. Their original files remain unchanged. The source index says “38 policies/procedures”, but its six category lists enumerate **35 actual titles**; every enumerated title is implemented.

## Policy library

| Requirement | Delivered outcome |
|---|---|
| Six policy sections | Safeguarding & Child Protection; Health, Safety & Wellbeing; Children's Development, Behaviour & Inclusion; Parents & Communication; Records, Privacy & Compliance; Staff & Professional Practice. |
| Indexed policy pages | All 35 titles listed in `Policies_Index_and_Structure.docx` have structured pages. The 32 supplied policy bodies are imported from their source documents. The three staff titles listed by the index but absent from the supplied body document have complete setting-review starter content. |
| Reference-only structure | Policies contain no evidence logs, signatures or annual tick boxes. Operational evidence stays in Risk, Incidents, Safeguarding, Staff and other existing modules. |
| Policy metadata | Version, effective date, last reviewed date, next review date, status and setting applicability are persistent. |
| Review with no changes | Updates last/next review dates and keeps the same version number. |
| Review with changes | Preserves the previous content in Version History, records a change summary and increments the policy version. |
| Actions | View, edit, review, version history, print and individual PDF download are implemented. |
| Review reminders | Applicable policies automatically appear in the central Calendar on their next-review date. |
| Access | Nursery owners manage policies. Nursery staff can read, print, download and view history but cannot edit or review them. Every record is nursery-scoped. |

## Policy coverage

- **Safeguarding & Child Protection:** 9 policies/procedures
- **Health, Safety & Wellbeing:** 12 policies/procedures
- **Children's Development, Behaviour & Inclusion:** 5 policies
- **Parents & Communication:** 3 policies
- **Records, Privacy & Compliance:** 1 policy
- **Staff & Professional Practice:** 5 policies

## Risk assessment coverage

| Template | Source checklist coverage |
|---|---|
| Daily | 38 checks across Opening Checks, Indoor Environment, Outdoor Area, and Children & Daily Care. |
| Weekly | 19 checks across Indoor Checks, Outdoor Checks, and Safety & Compliance. |
| Monthly | 23 checks across Equipment, Health & Safety, Safeguarding, and Staff. |
| Annual | 30 checks across Premises, Policies, Equipment, Staff, and Children. |
| Additional / trigger-based | All 24 detailed source types covering child-specific needs, activities and events. Each creates a focused six-control assessment. |

Every assessment supports a dated draft, context, per-item checkbox, per-item action/notes, overall notes, completed-by audit, completion validation, history and individual PDF. The existing weekly tick sheet and risk-compliance reports remain available.

## Accident / incident / existing injury form

The dedicated form implements all source fields:

1. Child's full name
2. Date and time of injury
3. Place where injury occurred
4. How the injury occurred
5. Description of the injury
6. Actions taken and by who
7. Witness name and signature
8. Time parents/carers were notified
9. Parent/carer name and signature
10. Childminder/practitioner name and signature

It also preserves the supplied front/back body diagram, adds front/back mark notes, supports Accident, Incident and Existing Injury types, drafts and completed validation, retains history, and downloads an individual A4 PDF. Existing quick incident reports continue to work independently.

## Database change

- `2026_09_01_000150_complete_compliance_policies_requirements.php`

This migration creates structured policy/version and risk-assessment/audit tables, and extends existing incident records with the detailed form fields without removing legacy data.

## Main entry points

- Compliance → Policies
- Compliance → Risk Assessments
- Compliance → Accident & Injury Forms
- Calendar → automatic policy-review reminders

## Verification

- Compliance acceptance suite: `php artisan test --filter=CompliancePoliciesRequirementsCompletionTest`
- Full regression suite: `php artisan test`
- Blade compilation: `php artisan view:cache`
- PDF visual QA: representative policy, 38-item daily risk assessment, and injury form rendered and inspected page by page

The focused suite checks all 35 policies and six categories, exact source content, no-change and changed reviews, version history, PDFs, Calendar reminders, risk checklist counts, trigger-based assessments, completion validation, every injury-form field, the body-map asset and cross-nursery access controls.
