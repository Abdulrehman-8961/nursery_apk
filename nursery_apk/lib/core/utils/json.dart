/// Small helpers for reading loosely-typed JSON maps safely.
Map<String, dynamic> asMap(dynamic value) => value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};

List<Map<String, dynamic>> asMapList(dynamic value) =>
    value is List ? value.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : <Map<String, dynamic>>[];

int? asInt(dynamic value) {
  if (value is int) return value;
  if (value is num) return value.toInt();
  if (value is String) return int.tryParse(value);
  return null;
}

String? asString(dynamic value) {
  if (value == null) return null;
  final s = value.toString();
  return s.isEmpty ? null : s;
}

bool asBool(dynamic value) {
  if (value is bool) return value;
  if (value is num) return value != 0;
  if (value is String) return const {'1', 'true', 'yes', 'on'}.contains(value.toLowerCase());
  return false;
}

DateTime? asDate(dynamic value) => value is String && value.isNotEmpty ? DateTime.tryParse(value)?.toLocal() : null;

List<int> asIntList(dynamic value) => value is List ? value.map(asInt).whereType<int>().toList() : <int>[];
