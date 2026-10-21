# Mobile daily-record modal parity

Scope: the 33 daily-record modules in `LogModuleRegistry`, their shared mobile add/edit editor, dashboard record dialogs, and the child dashboard panel. This includes source/options comparisons, native rendering tests, and open/cancel checks on the connected 2306EPN60G Android phone. Pixel identity across every device and live-data state is not certified.

## Source checks

- Fixed choices and modal titles are compared directly with `resources/views/home.blade.php` by `tests/Unit/LogModalOptionsTest.php`.
- All 10 customisable choice groups load the same `/labels/{action}?room_id=...` endpoint as Laravel. Labels use the dashboard's original titles and value normalisation. Behaviour colours are preserved.
- Bath/Need items, health symptoms and observation topics use multi-select controls. Reactions use the exact Laravel values and emoji controls.
- Duration dropdown ranges, measurement units/components, temperature ranges, vaccine names, stool choices, meal quantities/menu types, medicine units and reminder repeats follow the dashboard.
- Reminder-only hidden fields and Need's hidden timestamps are not offered as extra controls. Old saved values are retained in the payload without adding non-Laravel visible choices.
- Solid quantity amounts and formatted measurement values use the web-compatible string types. Editing a stored duration splits total minutes into hours and remaining minutes.
- Sleep supports Start Sleeping and Stop Sleeping, including the mixed-selection restriction. Child-specific actions load the selected child's room labels, and refresh the panel after saving.

## Visual evidence

- Bath reference: [C:/Users/ABDULR~1/AppData/Local/Temp/codex-clipboard-3f2d5aec-f7c9-42d3-9d33-087f85645166.png](C:/Users/ABDULR~1/AppData/Local/Temp/codex-clipboard-3f2d5aec-f7c9-42d3-9d33-087f85645166.png), 636 x 817 px.
- Child-panel reference: [C:/Users/ABDULR~1/AppData/Local/Temp/codex-clipboard-1183a4d1-0803-4450-8532-7f527ae17180.png](C:/Users/ABDULR~1/AppData/Local/Temp/codex-clipboard-1183a4d1-0803-4450-8532-7f527ae17180.png), 1920 x 911 px.
- Native rendering: [bath-mobile.png](C:/Users/ABDULREHMAN/.codex/visualizations/2026/10/20/01a15852-3991-7241-bf4e-f6ec46414c70/bath-mobile.png), 390 x 844 px, logical viewport 390 x 844, pixel ratio 1.
- Native rendering: [child-panel-mobile.png](C:/Users/ABDULREHMAN/.codex/visualizations/2026/10/20/01a15852-3991-7241-bf4e-f6ec46414c70/child-panel-mobile.png), 390 x 844 px, logical viewport 390 x 844, pixel ratio 1.

The source and native captures were viewed together. No image scaling was used. The source child panel and mobile panel both use a 340px logical width. The desktop Bath dialog is 500px wide; the phone dialog fits the available viewport, with horizontal child scrolling and vertical form scrolling.

- **Fonts/typography:** modal titles and body text reuse the existing Fraunces and Sora glyphs from `public/fonts/pdf`, decoded from WOFF to TTF. The child-panel text uses the app's native font; desktop Inter/Segoe UI rendering remains a platform-dependent visual difference.
- **Spacing follow-up:** shared dashboard modal body top padding increased from 4px to 20px to separate child avatars from the green header.
- **Spacing/layout:** the child panel copies the photo dimensions, badge position, tabs, three-column action layout, 7px gaps, colours and border radii. Dialogs use the Laravel green header/footer, Save/Cancel, compact duration controls and Add Photo/Add Note.
- **Colours/tokens:** action backgrounds/icon colours and panel tokens come from the final desktop CSS rules in `home.blade.php`.
- **Images/assets:** action icons reuse the website's Font Awesome font. Photo widgets retain real image support; the captures exercise the initial-letter fallback, not a network photo upload.
- **Copy/content:** modal titles and choice values are source-checked. Test fixtures use known children; displayed times reflect the test run.

## Verification

- PHP source-parity tests: 5 tests, 96 assertions passed.
- Flutter regression suite: 48 tests, including rendering all 33 Laravel module descriptors at 320px width, Bath save payloads, Sleep stop, label refresh, and child-panel refresh/alignment.
- Dart analysis: no issues found in all changed Dart production files.
- Android build: debug APK built and installed on the connected phone; final packaging is recorded in the task response. The build-only socket workaround uses a short workspace directory; project Gradle settings are unchanged.
- No database schema changes, migrations, or SQL are required.

## Physical-device checks

- 34 modal actions across all 33 modules opened and cancelled successfully on the connected Android phone, including separate Sign In and Sign Out dialogs. No records were saved or messages sent.
- The chosen child opens the Actions/Today/Details panel. Bath item/reaction selection and Add Note were exercised; the generated summary reflected the selection.
- Captures: [Bath on phone](C:/Users/ABDULREHMAN/.codex/visualizations/2026/10/20/01a15852-3991-7241-bf4e-f6ec46414c70/device-modals/baths.png), [modal results](C:/Users/ABDULREHMAN/.codex/visualizations/2026/10/20/01a15852-3991-7241-bf4e-f6ec46414c70/device-modal-results.json). The phone resolution is 1220 x 2712, density 480 (3 physical pixels per logical pixel).
- A real missing child-photo URL was observed; the panel now shows the child initial when the network image fails. Hidden computed tooth labels retain their selected value in save payloads.

## Audited modules

| Module | Laravel choices/control data used |
|---|---|
| attendance | type: sign_in, sign_out |
| bottles | Room labels: bottle / type; duration_hours: 0, 1, 2 ... (24 choices); duration_minutes: 0, 1, 2 ... (60 choices); unit: oz, ml; reaction: happy, smile, okay, sad |
| diapers | type: bm, bm_wet, wet, dry; quantity: small, medium, large; stool_consistency: soft, firm, loose; stool_color: yellow, brown, green; Checkboxes: Open-Air Accident, Diaper Cream, Diaper Leak |
| sleeps | duration_hours: 0, 1, 2 ... (24 choices); duration_minutes: 0, 1, 2 ... (60 choices); Start / Stop Sleeping |
| activities | Room labels: activity / type; duration_hours: 0, 1, 2 ... (24 choices); duration_minutes: 0, 1, 2 ... (60 choices); reaction: happy, smile, okay, sad; Checkboxes: Add to portfolio |
| solids | Room labels: solid / type; quantity_amount: little, some, most, all; quantity_unit: teaspoon(s), g, oz, piece(s), tbsp; menu_type: breakfast, am_snack, lunch, pm_snack, dinner; reaction: happy, smile, okay, sad |
| cups | Room labels: cup / type; unit: oz, ml; reaction: happy, smile, okay, sad |
| potties | Checkboxes: poo, pee, empty, accident |
| healths | Room labels: health / type; Checkboxes: Only visible to Staff (private) |
| temperatures | unit: c, f; Per-unit measurement component ranges; Checkboxes: Only visible to Staff (private) |
| medicines | unit: teaspoon(s), ml, oz, unit(s), drop(s), tablet(s) |
| medicine-reminders | repeat: once, daily, hourly, every_3_hours |
| vaccines | name: DTap, Hepatitis A, Hepatitis B (HBV) ... (12 choices); reaction: happy, smile, okay, sad |
| doctor-visits | reaction: happy, smile, okay, sad |
| heights | unit: ft/in, inch, cm; Per-unit measurement component ranges |
| weights | unit: lbs, lbs/oz, kg; Per-unit measurement component ranges |
| head-sizes | unit: inch, cm; Per-unit measurement component ranges |
| teethings | tooth_key: upper_right_second_molar, upper_right_first_molar, upper_right_canine ... (20 choices); Checkboxes: erupted, lost |
| moods | Room labels: mood / type; reaction: happy, smile, okay, sad |
| milestones | Room labels: milestone / type; Checkboxes: Add to portfolio |
| observations | topics: Not Assessed, Not Observed, Developing, Not Mastered, Proficient, Advanced; Checkboxes: Add to portfolio, Only visible to Staff (private) |
| lessons | duration_hours: 0, 1, 2 ... (24 choices); duration_minutes: 0, 1, 2 ... (60 choices); Checkboxes: Only visible to Staff (private) |
| behaviors | Room labels: behavior / type; Checkboxes: all_day, Only visible to Staff (private) |
| diaries | Checkboxes: Add to portfolio |
| messages | Checkboxes: Only visible to staff (private) |
| photos | Checkboxes: Add to portfolio |
| documents | Web fields, attachments and notes |
| incident-reports | Checkboxes: Only visible to Staff (private) |
| needs | Room labels: need / items |
| name-to-faces | scope: in, all; Checkboxes: Room, Playground |
| nursings | last_side: left, right; reaction: happy, smile, neutral, sad |
| pumpings | volume: 10, 9, 8 ... (15 choices); side: left, both, right |
| baths | Room labels: bath / items; reaction: happy, smile, neutral, sad |

## Files changed

- `app/Support/Api/LogModuleRegistry.php`: web option/control metadata, titles, defaults, measurement ranges and data types.
- `app/Http/Resources/V1/LogRecordResource.php`: duration edit values.
- `nursery_apk/lib/models/log_module.dart`: consume the additional form metadata.
- `nursery_apk/lib/services/nursery_service.dart`: room-label lookup and sleep-stop fields.
- `nursery_apk/lib/screens/logs/log_form_controller.dart`: shared controls, selection payloads and source ranges.
- `nursery_apk/lib/screens/logs/log_form_screen.dart`: load/refresh room choices in full-screen forms.
- `nursery_apk/lib/screens/home/quick_action_sheet.dart`: Laravel-style dialog, child selector, choices and Sleep modes.
- `nursery_apk/lib/screens/home/dashboard_screen.dart`: child drawer navigation and fresh child data after saves.
- `nursery_apk/lib/screens/children/child_dashboard_sheet.dart`: source-matched panel structure, icons and tabs.
- `nursery_apk/lib/screens/settings/settings_screens.dart`: open label customisation in the current room/action.
- `nursery_apk/lib/widgets/form_fields.dart`: reusable Add Photo presentation.
- `nursery_apk/pubspec.yaml`, `nursery_apk/assets/fonts/`: website font assets and their notice.
- `nursery_apk/test/child_dashboard_sheet_test.dart`, `nursery_apk/test/log_modal_options_test.dart`, `tests/Unit/LogModalOptionsTest.php`: regressions and source comparisons.
- `docs/api/API_V1.md`: updated API form contract.
- `design-qa.md`: this audit.

## Deployment and remaining acceptance

Deploy the Laravel PHP changes with the rebuilt app. The existing app configuration points to `http://192.168.100.10:8000/api/v1`; the test device must be able to reach that server. This task did not change that configuration or the pre-existing generated-plugin changes.

The rebuilt APK is installed on the target phone. Live save/upload operations and every keyboard/date-picker state remain outside the read-only device checks; automated payload tests cover Bath, Sleep stop, and computed tooth labels. Native font rasterisation, device chrome and every live-data state have not been certified pixel-identical to desktop.

Options audit: passed.
Physical-device modal opening/cancellation: passed for all 34 actions.
final result: passed for options parity, regression tests, and modal open/cancel checks. A universal 100% pixel-identical or full-app functional claim is not made.
