import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

class Fmt {
  Fmt._();

  static final _date = DateFormat('d MMM yyyy');
  static final _dateTime = DateFormat('d MMM yyyy, HH:mm');
  static final _time = DateFormat('HH:mm');
  static final _api = DateFormat('yyyy-MM-dd');
  static final _month = DateFormat('MMMM yyyy');

  static String date(DateTime? d) => d == null ? '-' : _date.format(d);
  static String dateTime(DateTime? d) => d == null ? '-' : _dateTime.format(d);
  static String time(DateTime? d) => d == null ? '-' : _time.format(d);
  static String month(DateTime d) => _month.format(d);

  /// yyyy-MM-dd as the API expects.
  static String apiDate(DateTime d) => _api.format(d);

  /// HH:mm as the API expects.
  static String apiTime(TimeOfDay t) => '${t.hour.toString().padLeft(2, '0')}:${t.minute.toString().padLeft(2, '0')}';

  static TimeOfDay? parseTime(String? value) {
    if (value == null || !RegExp(r'^\d{1,2}:\d{2}').hasMatch(value)) return null;
    final parts = value.split(':');
    return TimeOfDay(hour: int.parse(parts[0]), minute: int.parse(parts[1]));
  }

  static DateTime? parseDate(String? value) => value == null || value.isEmpty ? null : DateTime.tryParse(value);

  /// "head_size" / "head-sizes" -> "Head size"
  static String humanize(String key) {
    final text = key.replaceAll(RegExp(r'[_-]+'), ' ').trim();
    return text.isEmpty ? key : text[0].toUpperCase() + text.substring(1);
  }

  static String initials(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((p) => p.isNotEmpty).toList();
    if (parts.isEmpty) return '?';
    return parts.take(2).map((p) => p[0].toUpperCase()).join();
  }

  static String money(dynamic amount, String? currency) {
    final value = double.tryParse(amount?.toString() ?? '') ?? 0;
    return NumberFormat.simpleCurrency(name: (currency ?? 'GBP').toUpperCase()).format(value);
  }
}
