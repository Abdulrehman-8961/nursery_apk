# NurseryFlow Mobile API v1

## Mobile parity additions

All paths below are relative to `/api/v1` and require an authenticated nursery/staff account.

- `GET /children/form?id={child}` describes the complete native enrolment form. Omit `id` to create a child. Save through the existing `POST /children` or `PUT /children/{child}` endpoints. Nested medical, consent, booking and document fields use the website's field names. Multipart updates preserve explicit clears as well as nested files.
- `GET /reports/{report}` returns the website's filter options, displayed table cells and pagination (`filters`, `tables`, `page`, `last_page`). Supported mobile reports are attendance, child-logs, staff-activity, incidents, medical-events, sleep, meals-intake, risk-compliance and parent-communication. Send `from`, `to`, `page`, and the filter keys returned by the endpoint. Export queries use the same filters; attendance and summary exports also accept `from`/`to` aliases for `date_from`/`date_to`.
- `GET/POST /staff/{staff}/documents` lists/uploads documents; `DELETE /staff-documents/{document}` removes one. Owners manage documents; staff can read their own permitted categories. Download using `GET /exports/staff-document/{document}`.
- Weekly categories: `GET/POST /schedule/weekly/categories`, `PUT/DELETE /schedule/weekly/categories/{category}`, and `POST /schedule/weekly/categories/reorder`. Supply `weekly_plan_id` when listing/creating/reordering; reorder uses `ids`. `GET /schedule/weekly` includes learning-area, activity and staff options. `POST /schedule/weekly/{plan}/share` returns the public read-only share URL.
- Curriculum: `POST /lesson-plans/{plan}/courses`, `PUT/DELETE /lesson-plans/{plan}/courses/{course}`, `POST /lesson-plans/reorder`, `POST /lesson-plans/{plan}/courses/reorder`, and `GET /lesson-plans/{plan}/attachments/{index}`. Reordering uses `ordered_ids`; attachment indices are zero-based.
- `POST /stock/low-stock/items/reorder` reorders the current user's draft using `ordered_ids`.
- `/compliance/risk-items` supports owner-only checklist-item management; `/compliance/risk-assessments` supports creating a draft and then completing its generated checklist. Both use the existing compliance list/form/write routes. Checklist entries are keyed by their stored item IDs.
- Evacuation-map lists include current and previous versions. Current versions support review/detail edits; new uploads create a version. Download a PDF via `/exports/evacuation-map.pdf/{map}` or the original via `/exports/evacuation-map-file/{map}`.
- Owner-only `GET /finance/invoices/{payment}` returns invoice number, nursery, payment and transaction details.
- Owner-only `GET /nursery/form` and `PUT /nursery` support nursery details, logo, timezone and opening hours.
- Owner-only `POST /home/logs/clear` uses `scope: today|all` and optional `child_ids`, with the existing website cleanup rules.
- Staff-only `POST /auth/switch-staff/{target}` requires the target staff password and the same nursery. It returns a new session/token and revokes the current token. Refresh the app session and clear cached lookups after switching.

These additions require no database schema changes. Subscription checkout continues to use the website; super-admin remains outside the mobile app.

Base URL

| Environment | URL |
|---|---|
| Local (WAMP) | `http://localhost/laravel/nursery/api/v1` |
| Android emulator → local WAMP | `http://10.0.2.2/laravel/nursery/api/v1` |
| Production | `https://nurseryflow.org/api/v1` |

The older `/api/mobile/*` endpoints are unchanged and still serve the existing `nurseryflow.apk`. New app work should use `/api/v1`.

## Conventions

**Headers**: `Accept: application/json`, `Authorization: Bearer {token}` (all endpoints except login/register/forgot-password).

**Response envelope** (every JSON response, success or error):

```json
{ "success": true, "message": "OK", "data": { }, "errors": null }
```

- Lists: `data.items` (+ `data.pagination` = `current_page`, `last_page`, `per_page`, `total` when paginated). Query `page`, `per_page` (max 100).
- Validation errors: HTTP 422, `errors` = `{ "field": ["message"] }` using the API field names.
- Files (exports, document downloads) are returned as the file itself, not JSON.

**Status codes**

| Code | Meaning | `data.code` |
|---|---|---|
| 200 / 201 | OK / created | |
| 401 | Missing, invalid or expired token | |
| 402 | Owner's subscription required / payment overdue | `subscription_required`, `subscription_locked` |
| 403 | Not allowed | `role_not_allowed`, `email_unverified`, `nursery_missing`, `nursery_disabled`, `forbidden` |
| 404 | Not found (also for records belonging to another nursery) | |
| 422 | Validation failed | |
| 429 | Too many requests (60/min per user; login 10/min per IP) | |
| 500 | Server error (`errors.exception` only when `APP_DEBUG=true`) | |

**Roles** (same rules as the website)

- `nursery` (owner): everything.
- `staff`: everything except staff management (create/edit/remove/invite), finance and billing. Lesson plans and custom labels are limited to the staff member's rooms by the website logic. Staff sign only themselves in/out.
- `super_admin` and parents cannot log in to the app.
- Before the email is verified, only `auth/*` and `devices` work (others return 403 `email_unverified`).

**Uploads**: use `multipart/form-data`. PHP does not parse multipart bodies on `PUT`, so for updates with files send **`POST` with `_method=PUT`**. Max 10 MB per file. Image fields accept jpg/png/gif/webp/heic.

**Dates/times**: dates `Y-m-d`, times `H:i` (24h). Timestamps in responses are ISO-8601.

**How writes work**: create/update/delete calls run through the same controller code as the website. So validation rules, file storage, parent sign-out notifications, sleep rules and the staff activity log behave exactly as they do on the website.

## Daily logs

`/logs/{module}` handles all daily records. Call `GET /logs/modules` to get each module's fields (`key`, `type`, `options`) and build forms from that.

Modules expose `form_title` for the Laravel dialog title. Fields also expose `label`, `input`, `default`, and `placeholder` when applicable. `input` distinguishes Laravel's radio choices, checkboxes, reaction buttons, generated summaries, measurements, and hidden values. For modules with `label_action` and `label_field`, load the current room's choices using `GET /labels/{label_action}?room_id=...`; display each label's original title and use its lowercase underscore-separated value, exactly as the dashboard does. Do not substitute hardcoded mobile choice lists. Health's multiple selections retain the existing comma-separated `type` API value; `items` and `topics` use arrays. Measurement modules expose per-unit component maxima in `measurements` and minima in `measurement_minimums`; their `value` is a string such as `2 ft 3.5 in`. Solid `quantity_amount` is also a string (`little`, `some`, `most`, `all`, or an entered amount). Returned duration fields split the stored total into hours and remaining minutes.

Modules: `attendance`, `bottles`, `diapers`, `sleeps`, `activities`, `solids`, `cups`, `potties`, `healths`, `temperatures`, `medicines`, `medicine-reminders`, `vaccines`, `doctor-visits`, `heights`, `weights`, `head-sizes`, `teethings`, `moods`, `milestones`, `observations`, `lessons`, `behaviors`, `diaries`, `messages`, `photos`, `documents`, `incident-reports`, `needs`, `name-to-faces`, `nursings`, `pumpings`, `baths`.

Common fields: `child_ids[]` (required, except medicine reminders), `room_id`, `date`, `time` (or `start_time`/`end_time` for sleeps, activities, solids, cups, potties), `note`, `extra_note`, `images[]` and `remove_images[]` (image paths from `data.images[].path`), `file` (documents, lessons). Field types: `boolean`, `number`, `date`, `time`, `string`, `string[]`, `image[]`, `file`.

`PUT /logs/{module}/{id}` replaces the record like the website edit form: send `child_ids` and all fields to keep. `GET /logs/{module}/{id}` returns `data.values` in exactly that shape.

## Endpoints

### Auth

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `POST` | `/api/v1/auth/login` | - | `email`*, `password`*, `device_name` | Returns `data.token`. Only nursery owners and staff can log in. Throttled (10/min per IP). |
| `POST` | `/api/v1/auth/register` | - | `name`*, `email`*, `password`*, `password_confirmation`*, `nursery_name`*, `phone`, `city`, `country`, `timezone`, `device_name` | Sends the verification email. Until verified, protected endpoints return 403 `email_unverified`. |
| `POST` | `/api/v1/auth/forgot-password` | - | `email`* | Always answers the same message; the reset itself happens on the website link. |
| `GET` | `/api/v1/auth/me` | Bearer | - | User, nursery and role permissions. Works before email verification. |
| `POST` | `/api/v1/auth/email/resend` | Bearer | - | Throttled 6/min. |
| `POST` | `/api/v1/auth/logout` | Bearer | `device_token` | Revokes the current token (and the push token if sent). |
| `POST` | `/api/v1/auth/logout-all` | Bearer | - |  |
| `POST` | `/api/v1/devices` | Bearer | `token`*, `platform` (android\|ios\|web), `device_name` |  |
| `DELETE` | `/api/v1/devices` | Bearer | `token`* |  |

### Profile

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/profile` | Bearer | - |  |
| `POST` | `/api/v1/profile` | Bearer | `name`, `email`, `password` + `password_confirmation` + `current_password`, `profile_image` (file) | Send as POST with `_method=PUT` when uploading a file. Plain JSON `PUT /profile` also works. |

### Dashboard

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/bootstrap` | Bearer | - | nursery + home + sections + log module definitions in one call. |
| `GET` | `/api/v1/home` | Bearer | query: `date` (Y-m-d), `room_id` | Counts, rooms, room stats, children with signed-in/sleeping status, feed, reminders, quick actions. |
| `GET` | `/api/v1/nursery` | Bearer | - | Owners also receive `billing`. |
| `GET` | `/api/v1/operations` | Bearer | - |  |
| `GET` | `/api/v1/sections` | Bearer | - |  |
| `GET` | `/api/v1/sections/{section}` | Bearer | path: `section` = children\|staff\|curriculum\|tracking\|compliance\|ofsted-ready\|outings\|stock\|finance\|reports\|settings |  |
| `GET` | `/api/v1/pages/{page}` | Bearer | path: `page` (e.g. safeguarding, fire-plan, medical-events) |  |
| `GET` | `/api/v1/child-records/{section}` | Bearer | path: `section` = all-about-me\|contracts\|consent-permissions\|medical\|documents\|required-id\|funding-codes\|learning-journey |  |

### Rooms

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/rooms` | Bearer | query: `include_hidden` (1 to include hidden rooms) |  |
| `GET` | `/api/v1/rooms/{room}` | Bearer | - |  |
| `POST` | `/api/v1/rooms` | Bearer | `name`*, `is_visible`, `capacity`, `age_group`, `short_description`, `notes`, `ratio_type` (by_time\|without_time), `ratio_teachers`, `ratio_children`, `ratio_time_from`, `ratio_time_to`, `ratio_time_teachers`, `ratio_time_children` |  |
| `PUT` | `/api/v1/rooms/{room}` | Bearer | any create field; omitted fields are kept | No delete endpoint (the website has none): hide a room with `is_visible=false`. |

### Children

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/children` | Bearer | query: `search`, `room_id`, `page`, `per_page` (max 100) |  |
| `GET` | `/api/v1/children/{child}` | Bearer | - | `data.profile` uses the same field names as create/update. |
| `POST` | `/api/v1/children` | Bearer | `room_id`*, `name`*, plus any website child-form field: `date_of_birth`, `gender`, parent/emergency contact fields, `collection_*`, `child_*`, `doctors[]`, medical fields (`allergies[]`, `medical_conditions[]`, `medications[]`, `dietary_requirements`, `medical_alerts`, `immunisation_dates[]`), `consent_permissions`, `about_child_details`, `getting_to_know`, `booking_*`. Files (multipart): `photo`, `collection_photo`, `immunisation_record_upload`, `required_primary[]`, `required_items[n][name]` + `required_items[n][files][]` |  |
| `PUT` | `/api/v1/children/{child}` | Bearer | any create field; omitted fields keep their stored value | For file uploads use multipart POST with `_method=PUT`. |
| `POST` | `/api/v1/children/{child}` | Bearer | `photo` (image) |  |
| `DELETE` | `/api/v1/children/{child}` | Bearer | - |  |
| `GET` | `/api/v1/children/required-files/{file}/download` | Bearer | path: `file` (id from `required_items[].files[].id`) | Returns the file, not JSON. |

### Daily logs

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/logs/modules` | Bearer | - | Field keys/types per module. Drive the log forms from this. |
| `GET` | `/api/v1/logs/{module}` | Bearer | path: `module`; query: `date` or `from`/`to`, `room_id`, `child_id`, `page`, `per_page` |  |
| `GET` | `/api/v1/logs/{module}/{id}` | Bearer | - | `data.values` is ready to prefill the edit form. |
| `POST` | `/api/v1/logs/attendance` | Bearer | `child_ids`*, `type` (sign_in\|sign_out), `date`, `time`, `note`, `extra_note`, `room_id` | sign_out sends the parent email/SMS notification exactly like the website. |
| `POST` | `/api/v1/logs/bottles` | Bearer | `child_ids`*, `date`, `time`, `type`, `quantity`, `unit`, `reaction`, `duration_hours`, `duration_minutes`, `note`, `extra_note`, `images[]` |  |
| `POST` | `/api/v1/logs/diapers` | Bearer | see /logs/modules |  |
| `POST` | `/api/v1/logs/sleeps` | Bearer | `child_ids`*, `date`, `start_time`, `end_time`, `duration_hours`, `duration_minutes`, `note` |  |
| `POST` | `/api/v1/logs/sleeps/stop` | Bearer | `child_ids`*, `date` (today only), `end_time`, `note`, `room_id` |  |
| `POST` | `/api/v1/logs/photos` | Bearer | `child_ids[]`*, `title`, `portfolio`, `date`, `time`, `images[]` (max 10 MB each, jpg/png/heic...) |  |
| `POST` | `/api/v1/logs/documents` | Bearer | `child_ids[]`*, `title`, `notes`, `date`, `time`, `file` |  |
| `POST` | `/api/v1/logs/messages` | Bearer | `child_ids`*, `body`*, `staff_only`, `date`, `time`, `images[]` |  |
| `POST` | `/api/v1/logs/incident-reports` | Bearer | see /logs/modules |  |
| `POST` | `/api/v1/logs/incident-reports/{id}/close` | Bearer | - |  |
| `PUT` | `/api/v1/logs/{module}/{id}` | Bearer | same fields as create (send `child_ids`); `remove_images[]` = image paths to delete | Full replacement like the website edit form. Multipart: POST with `_method=PUT`. |
| `DELETE` | `/api/v1/logs/{module}/{id}` | Bearer | - |  |
| `GET` | `/api/v1/labels` | Bearer | - |  |
| `GET` | `/api/v1/labels/{type}` | Bearer | path: `type` = bottle\|activity\|solid\|mood\|milestone\|health\|cup\|bath\|need\|behavior; query: `room_id` |  |

### Staff

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/staff` | Bearer | query: `search`, `room_id`, `page`, `per_page` | HR details are only included for the owner or the staff member themselves. |
| `GET` | `/api/v1/staff/{staff}` | Bearer | - |  |
| `POST` | `/api/v1/staff` | Bearer | `name`*, `email`*, `password`*, `password_confirmation`*, `rooms[]`, `staff_profile_details{phone,job_title,start_date}` |  |
| `PUT` | `/api/v1/staff/{staff}` | Bearer | `name`, `dbs_expiry_date`, `training_certificate_expiry_date`, `rooms[]`, `staff_profile_details{...}` (merged) |  |
| `DELETE` | `/api/v1/staff/{staff}` | Bearer | - |  |
| `GET` | `/api/v1/staff/invitations` | Bearer | - |  |
| `POST` | `/api/v1/staff/invitations` | Bearer | `email`*, `rooms[]`* | Emails the invitation link. |
| `DELETE` | `/api/v1/staff/invitations/{invitation}` | Bearer | - |  |
| `GET` | `/api/v1/staff-attendance` | Bearer | query: `date`, `staff_user_id` (owner only) | Staff only see their own sessions. |
| `POST` | `/api/v1/staff-attendance` | Bearer | `room_id`*, `period`* (am\|pm), `action`* (check_in\|check_out), `staff_user_id` (owner; staff default to themselves), `note` |  |

### Planning

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/schedule/daily` | Bearer | query: `date` |  |
| `POST` | `/api/v1/schedule/daily/slots` | Bearer | `date`*, `start_time`*, `end_time`*, `title`*, `notes`, `staff_ids[]` |  |
| `PUT` | `/api/v1/schedule/daily/slots/{slot}` | Bearer | `start_time`*, `end_time`*, `title`*, `notes`, `sort_order`, `staff_ids[]` |  |
| `DELETE` | `/api/v1/schedule/daily/slots/{slot}` | Bearer | - |  |
| `GET` | `/api/v1/schedule/weekly` | Bearer | query: `week_start` (any date in the week) |  |
| `PUT` | `/api/v1/schedule/weekly` | Bearer | `weekly_plan_id`*, `cells[day 1-7][category_id]{content, learning_areas[], activity, custom_activity, responsible_user_id}`* |  |
| `GET` | `/api/v1/lesson-plans` | Bearer | - |  |
| `GET` | `/api/v1/lesson-plans/{lessonPlan}` | Bearer | - |  |
| `POST` | `/api/v1/lesson-plans` | Bearer | `name`*, `description`, `learning_framework`, `learning_areas[]`, `room_ids[]`, `curriculum_files[]` |  |
| `PUT` | `/api/v1/lesson-plans/{lessonPlan}` | Bearer | same as create; new files are appended |  |
| `DELETE` | `/api/v1/lesson-plans/{lessonPlan}` | Bearer | - |  |
| `GET` | `/api/v1/calendar` | Bearer | query: `month` (Y-m) |  |
| `GET` | `/api/v1/calendar/{event}` | Bearer | - |  |
| `POST` | `/api/v1/calendar` | Bearer | `title`*, `starts_on`*, `priority`* (high\|medium\|low), `category`* (general\|compliance\|funding\|child_review\|fire_safety\|outing), `ends_on`, `description`, `link_url`, `reminder_days_before` |  |
| `PUT` | `/api/v1/calendar/{event}` | Bearer | same as create |  |
| `PATCH` | `/api/v1/calendar/{event}/complete` | Bearer | - |  |
| `DELETE` | `/api/v1/calendar/{event}` | Bearer | - |  |

### Compliance

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/risk-assessment` | Bearer | query: `date` |  |
| `POST` | `/api/v1/risk-assessment/weekly` | Bearer | `item_id`*, `week_start_date`*, `day`* (mon-fri), `checked`*, `action_taken` |  |
| `POST` | `/api/v1/risk-assessment/daily` | Bearer | `item_id`*, `ticked`*, `assessed_on`, `room_id`, `note` |  |
| `GET` | `/api/v1/compliance/{resource}` | Bearer | path: `resource` = policies\|risk-assessments\|safeguarding-concerns\|fire-drills\|fire-risk-assessments\|outings; query: `page`, `per_page`, `child_id` (safeguarding) |  |
| `GET` | `/api/v1/compliance/{resource}/{id}` | Bearer | - |  |

### Stock

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/stock/low-stock` | Bearer | - |  |
| `POST` | `/api/v1/stock/low-stock/items` | Bearer | `item`* or `catalog_item_id`*, `quantity` |  |
| `DELETE` | `/api/v1/stock/low-stock/items/{item}` | Bearer | - |  |
| `PUT` | `/api/v1/stock/low-stock/message` | Bearer | `message` |  |
| `POST` | `/api/v1/stock/low-stock/send` | Bearer | - | Emails the configured stock recipients. |
| `POST` | `/api/v1/stock/low-stock/history/{list}/resend` | Bearer | - |  |
| `GET` | `/api/v1/stock/catalog` | Bearer | - |  |
| `POST` | `/api/v1/stock/catalog` | Bearer | `name`*, `category`, `supplier` |  |
| `PUT` | `/api/v1/stock/catalog/{catalogItem}` | Bearer | `name`*, `category`, `supplier` |  |
| `DELETE` | `/api/v1/stock/catalog/{catalogItem}` | Bearer | - |  |

### Finance

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/finance/summary` | Bearer | - |  |
| `GET` | `/api/v1/finance/payments` | Bearer | query: `page`, `per_page` |  |

### Exports

| Method | URL | Auth | Parameters (* required) | Notes |
|---|---|---|---|---|
| `GET` | `/api/v1/exports` | Bearer | - |  |
| `GET` | `/api/v1/exports/{key}` | Bearer | path: `key` e.g. children.pdf, reports.child-logs.pdf, reports.attendance.csv, schedule.pdf, weekly-plan.pdf; query: same filters as the website report | Returns the CSV/PDF file. |
| `GET` | `/api/v1/exports/{key}/{id}` | Bearer | path: `key` e.g. child-profile.pdf, staff-profile.pdf, low-stock.pdf, policy.pdf, outing-register.pdf; `id` record id |  |

## Sample responses

These were captured from the API running against a test database.

### `POST /auth/login` (200)

```json
{
  "success": true,
  "message": "Logged in.",
  "data": {
    "token": "23|gVSMtJxXWmnzUCTG8M6IKaNOiCZsJmtN3IOoHgP2b82c5e97",
    "token_type": "Bearer",
    "user": {
      "id": 361, "name": "Jane Owner", "email": "jane@example.com", "role": "nursery",
      "nursery_id": 303, "email_verified": true, "profile_image_url": null,
      "created_at": "2026-10-13T10:57:29+05:00"
    },
    "nursery": {
      "id": 303, "name": "Sunny Days", "operation": null, "address": null, "city": "London",
      "state": null, "postal_code": null, "country": "United Kingdom", "phone": null,
      "timezone": "Europe/London", "logo_url": null, "opening_days": [], "opening_times": [],
      "billing": { "enabled": false, "active": true, "locked": false, "monthly_amount": null, "currency": null, "current_period_end": null }
    },
    "permissions": {
      "manage_staff": true, "view_finance": true, "manage_billing": true, "manage_lesson_plans": true,
      "customize_labels": true, "manage_rooms": true, "manage_children": true, "record_logs": true
    }
  },
  "errors": null
}
```

### `GET /children?per_page=1` (200)

```json
{
  "success": true,
  "message": "OK",
  "data": {
    "items": [
      {
        "id": 257, "name": "Ada Lovelace", "room_id": 258, "room": { "id": 258, "name": "Rainbow Room" },
        "photo_url": null, "date_of_birth": "2023-05-01", "age": null, "gender": null,
        "parent_name": "Parent One", "parent_email": "parent@example.com", "parent_phone": null,
        "emergency_contact_name": null, "emergency_contact_phone": null, "medical_alerts": []
      }
    ],
    "pagination": { "current_page": 1, "last_page": 1, "per_page": 1, "total": 1 }
  },
  "errors": null
}
```

### `POST /logs/bottles` (201)

```json
{
  "success": true,
  "message": "Bottle saved.",
  "data": {
    "id": 17,
    "module": "bottles",
    "module_label": "Bottles",
    "title": "Ada Lovelace · Bottles",
    "time": "2026-10-13T10:30:00+05:00",
    "room": { "id": 258, "name": "Rainbow Room" },
    "user": { "id": 361, "name": "Jane Owner" },
    "children": [ { "id": 257, "name": "Ada Lovelace", "photo_url": null } ],
    "values": {
      "room_id": 258, "child_ids": [257], "date": "2026-10-13", "time": "10:30",
      "duration_hours": 0, "duration_minutes": 0, "type": "formula", "quantity": "120.00",
      "unit": "ml", "reaction": null, "note": "Finished it all", "extra_note": null
    },
    "attributes": {
      "served_at": "2026-10-13T10:30:00+05:00", "duration_minutes": 0, "type": "formula",
      "quantity": "120.00", "unit": "ml", "reaction": null, "note": "Finished it all", "extra_note": null
    },
    "images": [],
    "file": null,
    "created_at": "2026-10-13T10:57:29+05:00",
    "updated_at": "2026-10-13T10:57:29+05:00"
  },
  "errors": null
}
```

### Validation error (422)

```json
{
  "success": false,
  "message": "The child ids field is required.",
  "data": null,
  "errors": { "child_ids": ["The child ids field is required."] }
}
```

### Access denied (403)

```json
{
  "success": false,
  "message": "Please verify your email address before continuing.",
  "data": { "code": "email_unverified" },
  "errors": { "access": ["email_unverified"] }
}
```

### `GET /logs/modules` (one item)

```json
{
  "key": "bottles", "label": "Bottles", "group": "Meals", "entity_type": "bottle",
  "time_field": "served_at", "requires_children": true, "supports_images": true, "supports_file": false,
  "label_action": "bottle", "label_field": "type",
  "fields": [
    { "key": "room_id", "type": "integer" }, { "key": "date", "type": "date" }, { "key": "time", "type": "time" },
    { "key": "duration_hours", "type": "number" }, { "key": "duration_minutes", "type": "number" },
    { "key": "type", "type": "string", "input": "radio" }, { "key": "quantity", "type": "number", "default": "10" },
    { "key": "unit", "type": "string", "options": ["oz", "ml"], "default": "oz" },
    { "key": "reaction", "type": "string", "input": "reactions", "options": ["happy", "smile", "okay", "sad"] },
    { "key": "note", "type": "string", "input": "summary" },
    { "key": "extra_note", "type": "string" }, { "key": "images", "type": "image[]" }
  ]
}
```

### `POST /staff-attendance` (200)

```json
{
  "success": true,
  "message": "Sam Carer signed in for AM.",
  "data": {
    "id": 16, "staff_user_id": 362, "staff_name": "Sam Carer", "room": { "id": 258, "name": "Rainbow Room" },
    "session_date": "2026-10-13", "period": "am", "sequence": 1,
    "checked_in_at": "2026-10-13T10:57:29+05:00", "checked_out_at": null, "is_open": true, "note": null
  },
  "errors": null
}
```

## Not included in v1 (website only for now)

- Creating or editing compliance documents: policies, risk-assessment forms, incident forms, fire drills, fire plan and evacuation maps, safeguarding concerns, outings. The app can read them through `/compliance/*` and download their PDFs through `/exports/*`.
- Billing checkout (Square), super-admin screens, impersonation, the staff account switcher, photo-PDF builder, meal-menu editing, child progress reviews, label/home customisation editing, staff documents, contracts and references editing.
- Reports as JSON. Reports are available as CSV/PDF downloads through `/exports/reports.*`.

## Setup

```bash
php artisan migrate
```

This adds one table, `device_tokens`. No new Composer packages are needed (Sanctum 3 is already installed).

Optional `.env` values:

```
CORS_ALLOWED_ORIGINS=*            # comma-separated origins for browser clients
SANCTUM_TOKEN_EXPIRATION=         # minutes; empty = tokens last until logout
```

Run the API tests against a separate database (the default PHPUnit config uses your real `nursery` database):

```bash
DB_DATABASE=nursery_api_test php vendor/bin/phpunit tests/Feature/Api/V1
```
