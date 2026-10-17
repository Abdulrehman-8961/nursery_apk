import 'package:flutter/material.dart';

import '../core/theme/app_theme.dart';
import '../core/utils/formatters.dart';
import '../models/planning.dart';
import 'ref_widgets.dart';

/// Colour of a calendar item's priority, as on the website (high red, medium amber, low blue).
Color calendarPriorityColor(String priority) => switch (priority) {
  'high' => const Color(0xFFDC2626),
  'low' => const Color(0xFF3180E2),
  _ => const Color(0xFFE59828),
};

/// Month grid (Mon–Sun) like the website's dashboard calendar: each day shows a dot
/// per item (up to three), today is outlined and the selected day is filled.
class MonthCalendar extends StatelessWidget {
  const MonthCalendar({
    super.key,
    required this.month,
    required this.events,
    required this.selected,
    required this.onSelect,
    required this.onMonthChanged,
  });

  final DateTime month;
  final List<CalendarEvent> events;
  final DateTime? selected;
  final ValueChanged<DateTime> onSelect;
  final ValueChanged<DateTime> onMonthChanged;

  Future<void> _pickMonth(BuildContext context) async {
    final picked = await showDatePicker(
      context: context,
      initialDate: month,
      firstDate: DateTime(2020),
      lastDate: DateTime(DateTime.now().year + 3, 12, 31),
      initialDatePickerMode: DatePickerMode.year,
      helpText: 'Choose month',
    );
    if (picked != null) onMonthChanged(DateTime(picked.year, picked.month));
  }

  @override
  Widget build(BuildContext context) {
    final first = DateTime(month.year, month.month);
    final gridStart = first.subtract(Duration(days: first.weekday - 1));
    final last = DateTime(month.year, month.month + 1, 0);
    final gridEnd = last.add(Duration(days: 7 - last.weekday));
    final days = gridEnd.difference(gridStart).inDays + 1;
    final today = DateUtils.dateOnly(DateTime.now());

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            IconButton(
              tooltip: 'Previous month',
              visualDensity: VisualDensity.compact,
              onPressed: () => onMonthChanged(DateTime(month.year, month.month - 1)),
              icon: const Icon(Icons.chevron_left),
            ),
            Expanded(
              child: InkWell(
                borderRadius: BorderRadius.circular(8),
                onTap: () => _pickMonth(context),
                child: Padding(
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      const Icon(Icons.calendar_month_outlined, size: 18, color: AppColors.primary),
                      const SizedBox(width: 6),
                      Text(Fmt.month(month), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15)),
                      const Icon(Icons.arrow_drop_down, color: AppColors.muted),
                    ],
                  ),
                ),
              ),
            ),
            IconButton(
              tooltip: 'Next month',
              visualDensity: VisualDensity.compact,
              onPressed: () => onMonthChanged(DateTime(month.year, month.month + 1)),
              icon: const Icon(Icons.chevron_right),
            ),
          ],
        ),
        const SizedBox(height: 4),
        Row(
          children: [
            for (final d in const ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
              Expanded(
                child: Text(
                  d,
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: AppColors.muted, fontSize: 11.5, fontWeight: FontWeight.w700),
                ),
              ),
          ],
        ),
        const SizedBox(height: 4),
        for (var week = 0; week < days ~/ 7; week++)
          Row(
            children: [
              for (var i = 0; i < 7; i++)
                Expanded(
                  child: _Day(
                    date: gridStart.add(Duration(days: week * 7 + i)),
                    inMonth: gridStart.add(Duration(days: week * 7 + i)).month == month.month,
                    isToday: gridStart.add(Duration(days: week * 7 + i)) == today,
                    isSelected: selected != null && DateUtils.isSameDay(selected, gridStart.add(Duration(days: week * 7 + i))),
                    events: events.where((e) => e.coversDay(gridStart.add(Duration(days: week * 7 + i)))).toList(),
                    onTap: onSelect,
                  ),
                ),
            ],
          ),
      ],
    );
  }
}

class _Day extends StatelessWidget {
  const _Day({
    required this.date,
    required this.inMonth,
    required this.isToday,
    required this.isSelected,
    required this.events,
    required this.onTap,
  });

  final DateTime date;
  final bool inMonth;
  final bool isToday;
  final bool isSelected;
  final List<CalendarEvent> events;
  final ValueChanged<DateTime> onTap;

  @override
  Widget build(BuildContext context) {
    final textColor = isSelected ? Colors.white : (inMonth ? AppColors.ink : AppColors.muted.withValues(alpha: 0.5));
    return Padding(
      padding: const EdgeInsets.all(2),
      child: InkWell(
        borderRadius: BorderRadius.circular(10),
        onTap: () => onTap(date),
        child: Container(
          height: 44,
          decoration: BoxDecoration(
            color: isSelected ? AppColors.primary : (events.isNotEmpty && inMonth ? Tone.teal.bg : null),
            borderRadius: BorderRadius.circular(10),
            border: isToday && !isSelected ? Border.all(color: AppColors.primary, width: 1.5) : null,
          ),
          // The number stays dead centre in the box; the dots sit along the bottom edge.
          child: Stack(
            children: [
              Center(
                child: Text(
                  '${date.day}',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: textColor,
                    fontWeight: isToday || isSelected ? FontWeight.w800 : FontWeight.w600,
                    fontSize: 13,
                    height: 1,
                  ),
                ),
              ),
              Positioned(
                left: 0,
                right: 0,
                bottom: 5,
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    for (final e in events.take(3))
                      Container(
                        width: 5,
                        height: 5,
                        margin: const EdgeInsets.symmetric(horizontal: 1),
                        decoration: BoxDecoration(
                          color: isSelected ? Colors.white : calendarPriorityColor(e.priority),
                          shape: BoxShape.circle,
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// One calendar item in a list: priority bar, title, date and category, and an
/// "Automatic" pill for items the website creates by itself.
class CalendarEventTile extends StatelessWidget {
  const CalendarEventTile({super.key, required this.event, this.onTap, this.onToggle, this.onLongPress});

  final CalendarEvent event;
  final VoidCallback? onTap;
  final VoidCallback? onToggle;
  final VoidCallback? onLongPress;

  @override
  Widget build(BuildContext context) {
    final e = event;
    final dates = [Fmt.date(e.startsOn), if (e.endsOn != null && !DateUtils.isSameDay(e.endsOn, e.startsOn)) Fmt.date(e.endsOn)].join(' → ');
    return InkWell(
      onTap: onTap,
      onLongPress: onLongPress,
      borderRadius: BorderRadius.circular(10),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 8),
        child: Row(
          children: [
            Container(
              width: 4,
              height: 40,
              decoration: BoxDecoration(color: calendarPriorityColor(e.priority), borderRadius: BorderRadius.circular(2)),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    e.title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontWeight: FontWeight.w800,
                      decoration: e.completed ? TextDecoration.lineThrough : null,
                      color: e.completed ? AppColors.muted : AppColors.ink,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '$dates · ${Fmt.humanize(e.category)} · ${Fmt.humanize(e.priority)}',
                    style: const TextStyle(color: AppColors.muted, fontSize: 12),
                  ),
                  if ((e.description ?? '').isNotEmpty)
                    Text(e.description!, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12)),
                ],
              ),
            ),
            const SizedBox(width: 6),
            if (e.isAutomatic)
              const StatusPill('Automatic', tone: Tone.blue)
            else if (onToggle != null)
              Checkbox(value: e.completed, onChanged: (_) => onToggle!()),
          ],
        ),
      ),
    );
  }
}
