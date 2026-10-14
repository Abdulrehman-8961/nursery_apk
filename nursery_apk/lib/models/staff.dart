import '../core/utils/json.dart';
import 'room.dart';

class StaffMember {
  const StaffMember({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.profileImageUrl,
    this.rooms = const [],
    this.dbsExpiryDate,
    this.trainingExpiryDate,
    this.details = const {},
  });

  final int id;
  final String name;
  final String email;
  final String role;
  final String? profileImageUrl;
  final List<Room> rooms;
  final String? dbsExpiryDate;
  final String? trainingExpiryDate;
  final Map<String, dynamic> details;

  bool get isOwner => role == 'nursery';

  factory StaffMember.fromJson(Map<String, dynamic> json) => StaffMember(
    id: asInt(json['id']) ?? 0,
    name: asString(json['name']) ?? '',
    email: asString(json['email']) ?? '',
    role: asString(json['role']) ?? '',
    profileImageUrl: asString(json['profile_image_url']),
    rooms: asMapList(json['rooms']).map(Room.fromJson).toList(),
    dbsExpiryDate: asString(json['dbs_expiry_date']),
    trainingExpiryDate: asString(json['training_certificate_expiry_date']),
    details: asMap(json['staff_profile_details']),
  );
}

class StaffInvitation {
  const StaffInvitation({required this.id, required this.email, this.expiresAt});

  final int id;
  final String email;
  final DateTime? expiresAt;

  factory StaffInvitation.fromJson(Map<String, dynamic> json) =>
      StaffInvitation(id: asInt(json['id']) ?? 0, email: asString(json['email']) ?? '', expiresAt: asDate(json['expires_at']));
}

class AttendanceSession {
  const AttendanceSession({
    required this.id,
    required this.staffUserId,
    this.staffName,
    this.roomName,
    this.period,
    this.checkedInAt,
    this.checkedOutAt,
    this.note,
  });

  final int id;
  final int staffUserId;
  final String? staffName;
  final String? roomName;
  final String? period;
  final DateTime? checkedInAt;
  final DateTime? checkedOutAt;
  final String? note;

  bool get isOpen => checkedInAt != null && checkedOutAt == null;

  factory AttendanceSession.fromJson(Map<String, dynamic> json) => AttendanceSession(
    id: asInt(json['id']) ?? 0,
    staffUserId: asInt(json['staff_user_id']) ?? 0,
    staffName: asString(json['staff_name']),
    roomName: asString(asMap(json['room'])['name']),
    period: asString(json['period']),
    checkedInAt: asDate(json['checked_in_at']),
    checkedOutAt: asDate(json['checked_out_at']),
    note: asString(json['note']),
  );
}
