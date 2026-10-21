import 'package:flutter/material.dart';

import '../core/theme/app_theme.dart';

/// Where a menu entry leads. Mirrors the backend's `target_type` values
/// (native / logs / info / child_records) plus app-only screens.
enum TargetType { native, logs, info, childRecords, compliance, report }

class MenuEntry {
  const MenuEntry(this.title, this.icon, this.type, this.target, {this.ownerOnly = false});

  final String title;
  final IconData icon;
  final TargetType type;
  final String target;
  final bool ownerOnly;
}

class MenuSection {
  const MenuSection(this.key, this.title, this.icon, this.tone, this.entries);

  final String key;
  final String title;
  final IconData icon;
  final Tone tone;
  final List<MenuEntry> entries;

  List<MenuEntry> visibleFor({required bool isOwner}) => entries.where((e) => isOwner || !e.ownerOnly).toList();
}

/// The 11 sections / 74 menus of the NurseryFlow app (same grouping as the website sidebar).
const List<MenuSection> menuSections = [
  MenuSection('children', 'Children overview', Icons.child_care_outlined, Tone.green, [
    MenuEntry('Child Profiles', Icons.child_care_outlined, TargetType.native, 'children'),
    MenuEntry('Attendance', Icons.how_to_reg_outlined, TargetType.native, 'attendance'),
    MenuEntry('Children Logs', Icons.article_outlined, TargetType.native, 'log_modules'),
    MenuEntry('Menu (Meals & Intake)', Icons.restaurant_outlined, TargetType.native, 'meal_menu'),
    MenuEntry('Learning Journey', Icons.school_outlined, TargetType.childRecords, 'learning-journey'),
    MenuEntry('All About Me', Icons.folder_shared_outlined, TargetType.childRecords, 'all-about-me'),
    MenuEntry('Contracts', Icons.folder_shared_outlined, TargetType.childRecords, 'contracts'),
    MenuEntry('Consent And Permissions', Icons.folder_shared_outlined, TargetType.childRecords, 'consent-permissions'),
    MenuEntry('Medical', Icons.folder_shared_outlined, TargetType.childRecords, 'medical'),
    MenuEntry('Documents', Icons.folder_shared_outlined, TargetType.childRecords, 'documents'),
    MenuEntry('Required ID', Icons.folder_shared_outlined, TargetType.childRecords, 'required-id'),
    MenuEntry('Funding Codes', Icons.folder_shared_outlined, TargetType.childRecords, 'funding-codes'),
    MenuEntry('Parent Feedback', Icons.rate_review_outlined, TargetType.info, 'ofsted-parent-feedback'),
  ]),
  MenuSection('staff', 'Staff overview', Icons.badge_outlined, Tone.blue, [
    MenuEntry('Staff Profiles', Icons.badge_outlined, TargetType.native, 'staff'),
    MenuEntry('Sign In / Out', Icons.fingerprint, TargetType.native, 'staff_attendance'),
    MenuEntry('Key Children', Icons.diversity_1_outlined, TargetType.native, 'key-children'),
    MenuEntry('DBS Records', Icons.verified_user_outlined, TargetType.native, 'dbs-records'),
    MenuEntry('Training Certificates', Icons.workspace_premium_outlined, TargetType.native, 'training-certificates'),
    MenuEntry('Staff References', Icons.contact_mail_outlined, TargetType.native, 'staff-references', ownerOnly: true),
    MenuEntry('Staff Contracts', Icons.assignment_outlined, TargetType.native, 'staff-contracts', ownerOnly: true),
    MenuEntry('Expiring Certificates', Icons.verified_outlined, TargetType.info, 'expiring-certificates'),
    MenuEntry('Staff Reports', Icons.assessment_outlined, TargetType.report, 'staff-activity'),
  ]),
  MenuSection('curriculum', 'Curriculum overview', Icons.school_outlined, Tone.purple, [
    MenuEntry('Daily Schedule', Icons.view_timeline_outlined, TargetType.native, 'daily_schedule'),
    MenuEntry('Weekly Plan', Icons.calendar_view_week_outlined, TargetType.native, 'weekly_plan'),
    MenuEntry('Weekly Child Photo', Icons.photo_library_outlined, TargetType.logs, 'photos'),
    MenuEntry('Photo PDFs', Icons.picture_as_pdf_outlined, TargetType.native, 'photo-pdfs'),
    MenuEntry('7 Areas of Learning', Icons.extension_outlined, TargetType.info, 'curriculum-areas'),
    MenuEntry('Curriculum Folders', Icons.folder_special_outlined, TargetType.native, 'lesson_plans'),
    MenuEntry('Observations', Icons.visibility_outlined, TargetType.logs, 'observations'),
    MenuEntry('Calendar', Icons.event_outlined, TargetType.native, 'calendar'),
  ]),
  MenuSection('tracking', 'Tracking overview', Icons.trending_up, Tone.pink, [
    MenuEntry('Termly Tracking', Icons.timeline_outlined, TargetType.native, 'termly-tracking'),
    MenuEntry('Termly Reminders', Icons.notifications_active_outlined, TargetType.native, 'termly-reminders'),
    MenuEntry('27 Month Check', Icons.fact_check_outlined, TargetType.native, '27-month-check'),
    MenuEntry('Learning Evidence', Icons.collections_bookmark_outlined, TargetType.native, 'learning-evidence'),
    MenuEntry('Milestones', Icons.emoji_events_outlined, TargetType.logs, 'milestones'),
  ]),
  MenuSection('compliance', 'Compliance overview', Icons.fact_check_outlined, Tone.amber, [
    MenuEntry('Policies', Icons.policy_outlined, TargetType.compliance, 'policies'),
    MenuEntry('Risk Assessments', Icons.checklist_rtl, TargetType.native, 'risk_assessment'),
    MenuEntry('Risk Compliance Report', Icons.assessment_outlined, TargetType.report, 'risk-compliance'),
    MenuEntry('Safeguarding', Icons.shield_outlined, TargetType.compliance, 'safeguarding-concerns'),
    MenuEntry('Health & Safety', Icons.health_and_safety_outlined, TargetType.info, 'health-safety'),
    MenuEntry('Fire Drills', Icons.local_fire_department_outlined, TargetType.compliance, 'fire-drills'),
    MenuEntry('Fire Plan', Icons.map_outlined, TargetType.native, 'fire-plan'),
    MenuEntry('Fire Risk Assessments', Icons.fire_extinguisher_outlined, TargetType.compliance, 'fire-risk-assessments'),
    MenuEntry('Evacuation Maps', Icons.signpost_outlined, TargetType.compliance, 'evacuation-maps'),
    MenuEntry('Accident / Incident Forms', Icons.personal_injury_outlined, TargetType.compliance, 'incident-forms'),
    MenuEntry('Incident Reports', Icons.report_problem_outlined, TargetType.logs, 'incident-reports'),
  ]),
  MenuSection('ofsted', 'Ofsted Ready', Icons.star_outline, Tone.teal, [
    MenuEntry('Inspection Readiness Dashboard', Icons.dashboard_outlined, TargetType.info, 'inspection-readiness-dashboard'),
    MenuEntry('Missing Documents', Icons.find_in_page_outlined, TargetType.info, 'missing-documents'),
    MenuEntry('Policy Review Dates', Icons.event_repeat_outlined, TargetType.info, 'policy-review-dates'),
    MenuEntry('Evidence Folder', Icons.folder_open_outlined, TargetType.info, 'evidence-folder'),
    MenuEntry('Ofsted Parent Feedback', Icons.rate_review_outlined, TargetType.info, 'ofsted-parent-feedback'),
    MenuEntry('Action List', Icons.playlist_add_check, TargetType.info, 'action-list'),
    MenuEntry('Checklist', Icons.checklist, TargetType.info, 'checklist'),
    MenuEntry('Safer Sleep Checklist', Icons.bedtime_outlined, TargetType.info, 'safer-sleep-checklist'),
  ]),
  MenuSection('outings', 'Outings', Icons.directions_walk, Tone.purple, [
    MenuEntry('Outings', Icons.directions_bus_outlined, TargetType.compliance, 'outings'),
    MenuEntry('Outing Register', Icons.how_to_reg_outlined, TargetType.info, 'outing-register'),
    MenuEntry('Outing Cards', Icons.badge_outlined, TargetType.info, 'outing-cards'),
    MenuEntry('Outing Risk Assessments', Icons.warning_amber_outlined, TargetType.info, 'outing-risk-assessments'),
    MenuEntry('Outing Checklist', Icons.checklist, TargetType.info, 'outing-checklist'),
  ]),
  MenuSection('stock', 'Stock overview', Icons.inventory_2_outlined, Tone.green, [
    MenuEntry('Stock List', Icons.list_alt, TargetType.native, 'low_stock'),
    MenuEntry('Inventory', Icons.inventory_outlined, TargetType.native, 'low_stock_catalog'),
    MenuEntry('Low Stock Alerts', Icons.notification_important_outlined, TargetType.native, 'low_stock'),
    MenuEntry('Export Stock Report', Icons.file_download_outlined, TargetType.info, 'export-stock-report'),
    MenuEntry('Orders', Icons.outbox_outlined, TargetType.native, 'low_stock_sent'),
  ]),
  MenuSection('finance', 'Finance overview', Icons.payments_outlined, Tone.orange, [
    MenuEntry('Billing', Icons.credit_card, TargetType.info, 'billing', ownerOnly: true),
    MenuEntry('Parent Payments', Icons.payments_outlined, TargetType.native, 'finance', ownerOnly: true),
    MenuEntry('Invoices', Icons.receipt_long_outlined, TargetType.native, 'invoices', ownerOnly: true),
    MenuEntry('Finance Funding Codes', Icons.qr_code_2, TargetType.childRecords, 'funding-codes'),
  ]),
  MenuSection('reports', 'Reports', Icons.bar_chart, Tone.blue, [
    MenuEntry('Attendance Reports', Icons.how_to_reg_outlined, TargetType.report, 'attendance'),
    MenuEntry('Child Reports', Icons.child_care_outlined, TargetType.report, 'child-logs'),
    MenuEntry('Staff Reports', Icons.badge_outlined, TargetType.report, 'staff-activity'),
    MenuEntry('Incident Reports', Icons.report_problem_outlined, TargetType.report, 'incidents'),
    MenuEntry('Medical Events', Icons.medical_services_outlined, TargetType.report, 'medical-events'),
    MenuEntry('Sleep Reports', Icons.bedtime_outlined, TargetType.report, 'sleep'),
    MenuEntry('Meals & Intake', Icons.restaurant_outlined, TargetType.report, 'meals-intake'),
    MenuEntry('Parent Communication', Icons.forum_outlined, TargetType.report, 'parent-communication'),
  ]),
  MenuSection('settings', 'Settings overview', Icons.settings_outlined, Tone.teal, [
    MenuEntry('Rooms', Icons.meeting_room_outlined, TargetType.native, 'rooms'),
    MenuEntry('Nursery Setup', Icons.home_work_outlined, TargetType.native, 'nursery'),
    MenuEntry('Customize Home', Icons.dashboard_customize_outlined, TargetType.info, 'customize-home'),
    MenuEntry('Customize Labels', Icons.label_outline, TargetType.info, 'customize-labels'),
    MenuEntry('Print Templates', Icons.print_outlined, TargetType.info, 'print-templates'),
    MenuEntry('Reports & Exports', Icons.download_outlined, TargetType.native, 'exports'),
  ]),
];

int get totalMenuCount => menuSections.fold(0, (sum, s) => sum + s.entries.length);
