# Nursery Dashboard — Center Content Requirements

## 1. Purpose

Keep the dashboard as the nursery manager's main daily working screen while simplifying the information that remains permanently visible. The dashboard must give a quick daily view of attendance, staffing, rooms, alerts, activity, upcoming events and compliance without showing every child action at all times.

The values visible in the image are sample data only. Production values must be loaded from the application database and must change according to the selected nursery, date and user permissions.

## 2. Scope

### Included

- Main dashboard header and search area.
- Daily summary/KPI cards.
- Children Today section.
- Needs Attention section.
- Rooms Overview section.
- Recent Activity section.
- Coming Up section.
- Today's Compliance section.
- Filtering, navigation links, status indicators and responsive behavior for the center content.
- A right-side child action slide-out panel opened from a child card.
- The child action workflow: sign in/out, select a child, record an action, close the panel and return to a clean dashboard.

### Explicitly excluded

- Left navigation/sidebar, including Dashboard, Calendar, Children, Staff, Curriculum, Tracking, Compliance, Ofsted Ready, Outings, Stock, Finance, Reports and Settings.
- User profile menu and logout behavior.

The excluded areas must not be implemented as part of this dashboard-center requirement unless specified in a separate requirement.

## 3. Annotated image: separate dashboard parts

Each visible box/area in the annotated reference must be treated as an independent dashboard component or Blade partial. Components must have their own markup, data inputs and empty/loading/error states so that one section can be changed without restructuring the others.

### Part A — Dashboard header

- Search children, staff or records.
- Selected date and date navigation.
- Notification/context controls that belong to the existing page shell.
- This part sits above the summary row.

### Part B — Attendance and summary strip

- Always-visible `Sign Child In` and `Sign Child Out` buttons.
- Compact summary items: `All Rooms`, `Children`, `Present`, `Staff`, `Rooms`, `Ratio`, `Alerts` and `Date`.
- This must be one compact horizontal strip, not multiple repeated large statistic panels.

### Part C — Children Today

- Main central working area.
- Section heading, child search and room/attendance filters.
- Clean child cards with only photo, name, age, Present/Absent and last update.
- Child card tap opens Part I, the contextual child panel.

### Part D — Needs Attention

- Right-column alert list.
- Each alert remains an independent row with severity, message and destination.

### Part E — Rooms Overview

- Bottom compact room rows.
- Each row shows room, child count, present count, staff count and ratio state.

### Part F — Recent Activity

- Bottom compact activity rows.
- Each row shows time, activity, related child/record and actor.

### Part G — Coming Up

- Right-column upcoming-event rows.
- Each row shows date and event title, with a calendar destination.

### Part H — Today's Compliance

- Right-column compliance rows.
- Each row shows compliance area, status icon/text and outstanding count where applicable.

### Part I — Selected-child slide-out panel

- Contextual right-side panel opened from a child card; it is not permanently visible.
- Contains the selected child's header, `Actions`, `Today` and `Details` tabs.
- Contains all child actions defined in Section 7.
- Must overlay/slide over the dashboard without navigating away.

### Part J — Existing navigation shell

- The dark green application sidebar remains owned by the existing layout.
- It is outside the central dashboard implementation and must not be duplicated inside these parts.

### Component boundaries

Recommended independent partial/component names:

- `dashboard-header`
- `dashboard-summary-strip`
- `dashboard-children-today`
- `dashboard-needs-attention`
- `dashboard-rooms-overview`
- `dashboard-recent-activity`
- `dashboard-coming-up`
- `dashboard-compliance`
- `dashboard-child-slideout`

The parent dashboard should only control layout, selected date/filter state and shared refresh events. Each part should render its own content and expose clear targets for links, buttons and accessibility labels.

## 4. Page layout

- Keep the existing dark green Nursery Flow visual identity and sidebar.
- Use a calm, spacious main area with a light background and white content surfaces.
- Use fewer borders and less visual decoration; reserve strong color for status and primary actions.
- Keep the center content visually separated into a top header, compact summary row and dashboard panels.
- Use a two-column layout below the KPI row:
  - Larger center column: Children Today.
  - Smaller right column: Needs Attention, Coming Up and Today's Compliance.
- Keep Rooms Overview and Recent Activity at the bottom as compact rows, not many separate large boxes.
- Preserve clear spacing between cards and prevent content overlap.
- On smaller screens, collapse the two columns into one vertical flow.
- All cards must remain readable when names, room names or alert text are longer than the sample values.
- When the child slide-out is open, keep the dashboard visible underneath and add an accessible overlay/focus treatment.

## 5. Header requirements

### 5.1 Search

- Provide a search input with search icon.
- Placeholder text: `Search children, staff or records...`
- Search must support at least:
  - Children.
  - Staff.
  - Records/activity entries.
- Show a clear empty-result state when no matching record is found.
- Search must be keyboard accessible and should not require exact casing.

### 5.2 Date context

- Display the currently selected dashboard date with a calendar icon.
- Reference display: `Monday, 07 September 2026`.
- The date must be generated from the selected date, not hardcoded.
- All daily sections must use the same selected date.

### 5.3 Attendance actions

- Keep two large attendance buttons near the top of the dashboard:
  - `Sign Child In`.
  - `Sign Child Out`.
- The buttons must remain permanently visible near the top because children who are not signed in may not appear in the active child list.
- The wording must contain `Child` so the buttons cannot be confused with application login actions.
- Use green for sign-in and red for sign-out, with text and icons that make the action clear.
- Each action must open the appropriate sign-in/sign-out workflow or modal.
- Actions must respect user permissions and show validation errors where required.

## 6. Compact daily summary row

Show one compact summary row near the top of the center content. Keep all summary items in one row on desktop and allow horizontal wrapping or a compact scroll pattern on smaller screens.

| Summary item | Reference value | Required meaning |
|---|---:|---|
| All Rooms | — | Current scope/filter for the dashboard |
| Children | 4 | Number of children scheduled/registered for the selected day |
| Present | 1 | Number of children currently signed in/present |
| Staff | 0 | Number of staff currently on site/available |
| Rooms | 2 | Number of active rooms for the selected day |
| Ratio | `No staff` | Current staffing-ratio condition |
| Alerts | 1 | Number of active items requiring attention |
| Date | 07 Sep 2026 | Currently selected dashboard date |

Requirements:

- Each item must include a concise label and value; use only a small icon where it improves recognition.
- Use clear visual status colors, but do not rely on color alone; include text labels.
- KPI values must update after attendance, staff, room or alert data changes.
- Ratio must support at least `OK`, `Warning` and `No staff/Critical` states.
- Alerts count must link to or scroll to the Needs Attention section.
- Date must use the same selected date used by all daily sections.
- Do not render duplicate large statistic cards elsewhere on the dashboard when they repeat these values.

## 7. Children Today section

### 9.1 Section header

- Title: `Children Today (4)` in the reference state.
- The count must be dynamic.
- Provide filter tabs/chips:
  - `All (4)`.
  - `Room 1 (2)`.
  - `Room 2 (2)`.
- The active filter must have a prominent selected state.
- Filter counts must reflect the selected date and current attendance/room assignments.

### 7.2 Child cards

Display one card per child. Each card must support:

- Profile image, fallback avatar or initials.
- Child full name.
- Age or age display string.
- Current attendance status: `Present`, `Absent` or an equivalent configured status.
- Last update label and timestamp.
- No permanent action-button grid on the card. Meal, Sleep, Nappy, Medication, Observation and other actions must be hidden until the child panel is opened.
- Status styling:
  - Present: green.
  - Absent: red/orange.
  - Unknown/not updated: neutral warning state.
- The whole card must be tappable/clickable and open the right-side child slide-out panel without leaving the dashboard.
- Provide a visible focus state and an accessible label such as `Open actions for [child name]`.

Reference sample data:

| Child | Age | Status | Last update |
|---|---|---|---|
| Eliezer Marelus | 3 months | Present | 7:25 PM |
| moishi marelus | 2 months | Absent | No update |
| yanki chreiber | 1 year | Absent | No update |
| yossi khane | 3 months | Absent | No update |

### 7.3 Empty and loading states

- Show a loading skeleton while child data is loading.
- If there are no children for the selected date, show a clear empty state and do not show a blank card grid.
- If a filter has no children, show `No children in this room` or equivalent.

## 8. Child action slide-out panel

The child action panel is contextual and must only appear after a child card is tapped. It must not consume permanent dashboard space when closed.

### 8.1 Panel behavior

- Open from the right side of the dashboard without navigating away from the dashboard.
- Keep the selected child's name, photo/avatar and basic identity visible in the panel header.
- Provide a clear close button and support closing with the Escape key.
- On desktop, use a right-side slide-out panel. On small screens, use a full-width or near-full-width drawer.
- Keep the dashboard state and selected filters intact after the panel closes.
- After saving an action, update the child's `Last update`, activity feed and any affected compliance/alert counts.
- Prevent duplicate saves and show success or validation feedback.

### 8.2 Panel tabs

Provide simple tabs:

- `Actions` — action shortcuts for the selected child.
- `Today` — today's records and timeline for the selected child.
- `Details` — child profile and relevant details permitted for the current user.

The `Actions` tab should be selected by default.

### 8.3 Action shortcuts

The Actions tab must provide shortcuts for:

- Meal.
- Sleep.
- Nappy / Toileting.
- Observation.
- Medication.
- Incident.
- Behaviour.
- Nursing / Pumping.
- Bath.
- Lesson.
- Document.
- Need.
- More.

Each shortcut must open the appropriate record form or action flow for the selected child. The shortcut list may use compact icons and labels inside the panel; it must not be duplicated on every child card.

### 8.4 Today and Details tabs

- `Today` must show the selected child's records for the selected date, including time, record type, summary and recording staff member where available.
- `Details` must show the child's permitted profile information and room assignment.
- Empty states must be provided when no records exist.
- Respect role-based permissions for medication, incident, safeguarding-related or other sensitive information.

## 9. Needs Attention section

### 7.1 Section header

- Title: `Needs Attention`.
- Provide a `View all` link/button.
- The link must open the complete alert/task list or relevant filtered page.

### 9.2 Alert rows

Each alert row must include an alert-type icon, title, supporting detail and navigation affordance/chevron.

Reference alerts:

1. `Termly tracking reminder` — `Review and update for 4 children`.
2. `Ratio issue` — `No staff on site`.
3. `3 registers outstanding` — `Daily registers incomplete`.
4. `Medication reminder` — `Check 1 child medication`.

Requirements:

- Alerts must be sorted by severity and/or urgency.
- Severity must be represented by text and an accessible icon/label.
- Clicking an alert must open the relevant task, record or filtered page.
- The list must support zero alerts with a positive empty state such as `No outstanding items`.

## 10. Rooms Overview section

### 10.1 Compact room rows

Show an overview row for every active room at the bottom of the dashboard. Keep it compact and avoid rendering a large separate box for each room.

Each room card must display:

- Room name.
- Children count.
- Present children count.
- Staff count currently assigned/on site.
- Staffing-ratio status.
- Navigation target for room details.

Reference sample data:

- `Room 1 – Babies`: `2 children | 0 present | 0 staff`; status `Ratio issue – no staff`.
- `Room 2 – Toddlers`: `2 children | 0 present | 0 staff`; status `Ratio issue – no staff`.

### 10.2 Ratio behavior

- Calculate ratio using the nursery's configured room age groups and staffing rules.
- Display a warning/critical message when a room has children but no available staff.
- Do not hardcode the phrase or counts; derive them from room and staffing data.
- If a room has no children, show an appropriate neutral state instead of a ratio error.

## 11. Recent Activity section

### 11.1 Section header

- Title: `Recent Activity`.
- Provide a `View all activity` link/button.

### 11.2 Compact activity rows

Each compact activity row must display:

- Activity icon/type.
- Time.
- Event title.
- Related child or record, where applicable.
- Staff/user who performed the action, where applicable.
- Navigation affordance/chevron.

Reference sample entries:

1. `7:25 PM` — `Eliezer Marelus signed in` — by `Josh`.
2. `6:50 PM` — `Meal recorded` — for `moishi marelus` — by `Sarah`.
3. `6:15 PM` — `Sleep recorded` — for `yossi khane` — by `Sarah`.
4. `5:42 PM` — `Observation added` — for `yanki chreiber`.

Requirements:

- Sort entries newest first.
- Make each row open the related record/activity details.
- Support pagination or a `View all activity` destination.
- Show an empty state when no activity exists for the selected date.

## 12. Coming Up section

### 12.1 Section header

- Title: `Coming Up`.
- Provide a `View calendar` link/button.

### 12.2 Upcoming items

Each item must display a calendar icon, date and event title.

Reference sample entries:

- `08 Sep` — `Joshi`.
- `10 Sep` — `Parent meeting`.
- `12 Sep` — `Staff shift change`.

Requirements:

- Show the next upcoming nursery events after the selected date.
- Sort events chronologically.
- Clicking an item must open its event details.
- If there are no upcoming events, show a clear empty state.

## 13. Today's Compliance section

### 13.1 Section header

- Title: `Today's Compliance`.
- Provide a `View report` link/button.

### 13.2 Compliance rows

Each row must display an icon, compliance area and current status.

Reference rows:

| Area | Reference status |
|---|---|
| Medication Records | Complete |
| Accident / Incident | Complete |
| Sleep Checks | Complete |
| Registers | 3 Away |
| Risk Assessments | Complete |
| Safeguarding | Complete |

Requirements:

- Status must be calculated from the selected day's records.
- `Complete` must use a positive visual state.
- Outstanding/incomplete values such as `3 Away` must use a warning state and link to the missing records.
- The compliance report must provide the detailed breakdown behind each count.
- The same status must be understandable without color through text and icons.

## 14. Visual style and spacing

- Keep the existing dark green Nursery Flow style and sidebar shell.
- Make the main dashboard calmer, more spacious and easier to scan.
- Reduce unnecessary colors, heavy borders and repeated visual containers.
- Use status colors consistently:
  - Green = good or complete.
  - Amber = warning or needs review.
  - Red = urgent, critical or action required.
  - Blue = information.
- Status colors must always be paired with text, icons or another non-color cue.
- Use the strongest color emphasis for the two attendance buttons and urgent alerts only.
- Keep sections visually grouped with spacing and subtle surfaces rather than many outlined boxes.

## 15. Data requirements

The center dashboard needs access to the following data:

- Selected dashboard date.
- Children scheduled for the date.
- Child profile image/avatar, name, date of birth or age, assigned room and attendance status.
- Last child record update and timestamp.
- Active rooms and room age-group configuration.
- Staff on site, room assignments and availability.
- Nursery staffing-ratio rules.
- Active alerts, severity, title, supporting text and destination.
- Recent activity type, timestamp, related child/record and actor.
- Upcoming calendar events.
- Daily compliance categories, completion state and outstanding count.

All displayed timestamps and dates must use the nursery's configured timezone and date format.

## 16. Interaction and accessibility requirements

- All buttons, links, tabs, cards and rows must be keyboard accessible.
- Provide visible focus states.
- Use semantic headings and landmarks for each dashboard section.
- Every icon must have an accessible label or be marked decorative when the adjacent text is sufficient.
- Do not communicate status through color alone.
- Ensure adequate contrast for text, status badges and controls.
- Use confirmation/validation feedback for sign-in and sign-out actions.
- Prevent accidental duplicate submissions for attendance actions.
- Show user-friendly error messages if any dashboard data fails to load.

## 17. Security and permissions

- Only authenticated nursery users may access the dashboard.
- Apply role-based permissions to child records, attendance, medication, safeguarding and compliance data.
- Do not expose private child information in search results to unauthorized users.
- Log attendance and record changes with actor and timestamp.

## 18. Final workflow

The primary daily workflow must be:

`Sign Child In` → child appears on dashboard → tap child → right-side panel opens → record any action → close panel → clean dashboard again.

Requirements:

- A child who is successfully signed in must appear in the active child list without a full page reload where possible.
- Tapping that child must open the contextual panel while keeping the dashboard visible.
- Recording an action must refresh the child's last update and the relevant dashboard sections.
- Closing the panel must return the user to the uncluttered dashboard with the same date and filters.
- `Sign Child Out` must follow the same clear, child-specific workflow and update attendance immediately.

## 19. Acceptance criteria

- The center dashboard keeps `Sign Child In` and `Sign Child Out` prominently visible near the top.
- The compact summary row contains `All Rooms`, `Children`, `Present`, `Staff`, `Rooms`, `Ratio`, `Alerts` and `Date` without duplicate large statistic cards.
- The selected date controls all daily sections consistently.
- Children Today remains the main central section with dynamic child cards and working room filters.
- Each child card shows only photo, name, age, Present/Absent status and last update; no action-button grid is permanently visible.
- Tapping a child opens a right-side slide-out panel without leaving the dashboard.
- The panel provides `Actions`, `Today` and `Details` tabs and all required child actions.
- Present/absent and last-update states are visible and understandable.
- Needs Attention lists active alerts and provides working destinations.
- Rooms Overview shows room counts, staff counts and calculated ratio status.
- Recent Activity is newest-first and links to activity details.
- Coming Up shows upcoming events in chronological order.
- Today's Compliance shows each required compliance area and outstanding counts.
- Loading, empty, error and no-search-result states are implemented.
- Rooms Overview and Recent Activity use compact rows at the bottom of the dashboard.
- The layout works on desktop and collapses cleanly on smaller screens.
- Green, amber, red and blue are used only for their defined status meanings.
- The left sidebar remains part of the existing application shell; the right child panel is contextual and appears only when a child is selected.
