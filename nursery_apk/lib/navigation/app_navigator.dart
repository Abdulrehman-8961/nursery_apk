import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../providers/lookup_provider.dart';
import '../screens/attendance/attendance_screen.dart';
import '../screens/children/children_list_screen.dart';
import '../screens/compliance/compliance_screen.dart';
import '../screens/compliance/web_form_screen.dart';
import '../screens/finance/finance_screen.dart';
import '../screens/logs/log_list_screen.dart';
import '../screens/logs/log_modules_screen.dart';
import '../screens/meals/meal_menu_screen.dart';
import '../screens/pages/child_records_screen.dart';
import '../screens/pages/info_page_screen.dart';
import '../screens/pages/nursery_setup_screen.dart';
import '../screens/pages/report_screen.dart';
import '../screens/pages/web_page_screen.dart';
import '../screens/photos/photo_pdfs_screen.dart';
import '../screens/planning/calendar_screen.dart';
import '../screens/planning/daily_schedule_screen.dart';
import '../screens/planning/lesson_plans_screen.dart';
import '../screens/planning/risk_assessment_screen.dart';
import '../screens/planning/weekly_plan_screen.dart';
import '../screens/profile/profile_screen.dart';
import '../screens/reports/exports_screen.dart';
import '../screens/rooms/rooms_screen.dart';
import '../screens/settings/settings_screens.dart';
import '../screens/staff/staff_attendance_screen.dart';
import '../screens/staff/staff_list_screen.dart';
import '../screens/staff/staff_records_screen.dart';
import '../screens/stock/low_stock_screen.dart';
import '../screens/tracking/tracking_screen.dart';
import '../widgets/feedback.dart';
import 'menu_catalog.dart';

/// Opens the screen for a menu entry or for a backend link (`target_type` + `target`).
class AppNavigator {
  AppNavigator._();

  static Future<void> push(BuildContext context, Widget screen) =>
      Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => screen));

  static Future<void> openEntry(BuildContext context, MenuEntry entry) => open(context, entry.type, entry.target, title: entry.title);

  static Future<void> open(BuildContext context, TargetType type, String target, {String? title}) async {
    switch (type) {
      case TargetType.native:
        final screen = _native(target);
        if (screen != null) return push(context, screen);
        return push(context, InfoPageScreen(page: target, label: title));
      case TargetType.logs:
        final module = await context.read<LookupProvider>().module(target);
        if (!context.mounted) return;
        if (target == 'attendance') return push(context, const AttendanceScreen());
        if (module == null) {
          showMessage(context, '${title ?? target} is not available for this account.');
          return;
        }
        return push(context, LogListScreen(module: module));
      case TargetType.info:
        // Website pages the app now has as real screens open those instead of the summary page.
        final screen = _native(target);
        if (screen != null) return push(context, screen);
        return push(context, InfoPageScreen(page: target, label: title));
      case TargetType.childRecords:
        return push(context, ChildRecordsScreen(section: target));
      case TargetType.compliance:
        return push(context, ComplianceListScreen(resource: target, title: title ?? target, icon: Icons.verified_user_outlined));
      case TargetType.report:
        return push(context, ReportScreen(reportKey: target, title: title));
    }
  }

  /// Backend link (`target_type` / `target` from /pages/{page} items and section links).
  static Future<void> openLink(BuildContext context, String? targetType, String? target, {String? title}) {
    if (targetType == null || target == null) return Future.value();
    final type = switch (targetType) {
      'native' || 'tab' => TargetType.native,
      'logs' => TargetType.logs,
      'child_records' => TargetType.childRecords,
      _ => TargetType.info,
    };
    return open(context, type, target, title: title);
  }

  static Widget? _native(String target) => switch (target) {
    'children' => const ChildrenListScreen(),
    'attendance' => const AttendanceScreen(),
    'log_modules' || 'child-logs' => const LogModulesScreen(),
    'staff' => const StaffListScreen(),
    'staff_attendance' => const StaffAttendanceScreen(),
    'daily_schedule' => const DailyScheduleScreen(),
    'weekly_plan' => const WeeklyPlanScreen(),
    'lesson_plans' => const LessonPlansScreen(),
    'calendar' => const CalendarScreen(),
    'risk_assessment' => const RiskAssessmentScreen(),
    'low_stock' => const LowStockScreen(),
    'low_stock_sent' => const LowStockScreen(initialTab: 1),
    'low_stock_catalog' => const LowStockScreen(initialTab: 2),
    'finance' => const FinanceScreen(),
    'invoices' => const FinanceScreen(invoices: true),
    'rooms' => const RoomsScreen(),
    'nursery' => const NurserySetupScreen(),
    'profile' => const ProfileScreen(),
    'exports' => const ExportsScreen(),
    'meal_menu' || 'meals-intake' || 'meal-menu' => const MealMenuScreen(),
    'fire-plan' => const WebFormScreen(resource: 'fire-plan', title: 'Fire Plan'),
    'inspection-readiness-dashboard' ||
    'missing-documents' ||
    'policy-review-dates' ||
    'evidence-folder' ||
    'ofsted-parent-feedback' ||
    'action-list' ||
    'checklist' ||
    'safer-sleep-checklist' ||
    'expiring-certificates' ||
    'ofsted-policies' ||
    'ofsted-fire-drills' ||
    'ofsted-fire-plan' ||
    'outing-register' ||
    'outing-cards' ||
    'outing-risk-assessments' ||
    'outing-checklist' => WebPageScreen(page: target),
    'customize-home' => const CustomizeHomeScreen(),
    'customize-labels' => const CustomizeLabelsScreen(),
    'print-templates' => const PrintPackScreen(),
    'billing' => const BillingScreen(),
    'photo-pdfs' || 'photo_pdfs' => const PhotoPdfsScreen(),
    'termly-tracking' || 'termly-reminders' || '27-month-check' || 'learning-evidence' => TrackingScreen(page: target),
    'dbs-records' || 'training-certificates' || 'staff-references' || 'staff-contracts' || 'staff-key-children' || 'key-children' =>
      StaffRecordsScreen(section: const {'staff-references': 'references', 'staff-contracts': 'contracts', 'staff-key-children': 'key-children'}[target] ?? target),
    _ => null,
  };
}
