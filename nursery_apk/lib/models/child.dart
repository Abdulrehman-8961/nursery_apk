import '../core/utils/json.dart';

class ChildSummary {
  const ChildSummary({
    required this.id,
    required this.name,
    this.roomId,
    this.roomName,
    this.photoUrl,
    this.dateOfBirth,
    this.gender,
    this.parentName,
    this.parentEmail,
    this.parentPhone,
    this.emergencyContactName,
    this.emergencyContactPhone,
    this.medicalAlerts = const [],
  });

  final int id;
  final String name;
  final int? roomId;
  final String? roomName;
  final String? photoUrl;
  final DateTime? dateOfBirth;
  final String? gender;
  final String? parentName;
  final String? parentEmail;
  final String? parentPhone;
  final String? emergencyContactName;
  final String? emergencyContactPhone;
  final List<String> medicalAlerts;

  factory ChildSummary.fromJson(Map<String, dynamic> json) {
    final room = asMap(json['room']);
    return ChildSummary(
      id: asInt(json['id']) ?? 0,
      name: asString(json['name']) ?? '',
      roomId: asInt(json['room_id']),
      roomName: asString(room['name']),
      photoUrl: asString(json['photo_url']),
      dateOfBirth: DateTime.tryParse(asString(json['date_of_birth']) ?? ''),
      gender: asString(json['gender']),
      parentName: asString(json['parent_name']),
      parentEmail: asString(json['parent_email']),
      parentPhone: asString(json['parent_phone']),
      emergencyContactName: asString(json['emergency_contact_name']),
      emergencyContactPhone: asString(json['emergency_contact_phone']),
      medicalAlerts: _alerts(json['medical_alerts']),
    );
  }

  static List<String> _alerts(dynamic value) {
    if (value is! List) return const [];
    return value
        .map((a) {
          if (a is Map) {
            return asString(a['label']) ??
                asString(a['name']) ??
                asString(a['text']) ??
                a.values.join(' ');
          }
          return a.toString();
        })
        .whereType<String>()
        .where((s) => s.trim().isNotEmpty)
        .toList();
  }
}

class RequiredFile {
  const RequiredFile({this.id, required this.name, this.url, this.downloadUrl});

  final int? id;
  final String name;
  final String? url;
  final String? downloadUrl;

  factory RequiredFile.fromJson(Map<String, dynamic> json) => RequiredFile(
    id: asInt(json['id']),
    name: asString(json['name']) ?? 'File',
    url: asString(json['url']),
    downloadUrl: asString(json['download_url']),
  );
}

class RequiredItem {
  const RequiredItem({
    required this.id,
    required this.name,
    this.isPrimary = false,
    this.files = const [],
  });

  final int id;
  final String name;
  final bool isPrimary;
  final List<RequiredFile> files;

  factory RequiredItem.fromJson(Map<String, dynamic> json) => RequiredItem(
    id: asInt(json['id']) ?? 0,
    name: asString(json['name']) ?? '',
    isPrimary: asBool(json['is_primary']),
    files: asMapList(json['files']).map(RequiredFile.fromJson).toList(),
  );
}

/// Full child profile. [profile] keeps the raw API fields (same names the update endpoint accepts).
class ChildDetail {
  const ChildDetail({
    required this.summary,
    required this.profile,
    this.doctors = const [],
    this.requiredItems = const [],
    this.parentFormUrl,
  });

  final ChildSummary summary;
  final Map<String, dynamic> profile;
  final List<Map<String, dynamic>> doctors;
  final List<RequiredItem> requiredItems;
  final String? parentFormUrl;

  int get id => summary.id;

  factory ChildDetail.fromJson(Map<String, dynamic> json) => ChildDetail(
    summary: ChildSummary.fromJson(json),
    profile: asMap(json['profile']),
    doctors: asMapList(json['doctors']),
    requiredItems: asMapList(
      json['required_items'],
    ).map(RequiredItem.fromJson).toList(),
    parentFormUrl: asString(json['parent_form_url']),
  );
}
