import '../core/utils/json.dart';

class AppUser {
  const AppUser({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.nurseryId,
    this.emailVerified = true,
    this.profileImageUrl,
  });

  final int id;
  final String name;
  final String email;
  final String role;
  final int? nurseryId;
  final bool emailVerified;
  final String? profileImageUrl;

  bool get isOwner => role == 'nursery';
  bool get isStaff => role == 'staff';
  String get roleLabel => isOwner ? 'Nursery owner' : (isStaff ? 'Staff' : role);

  factory AppUser.fromJson(Map<String, dynamic> json) => AppUser(
    id: asInt(json['id']) ?? 0,
    name: asString(json['name']) ?? '',
    email: asString(json['email']) ?? '',
    role: asString(json['role']) ?? '',
    nurseryId: asInt(json['nursery_id']),
    emailVerified: json['email_verified'] == null ? true : asBool(json['email_verified']),
    profileImageUrl: asString(json['profile_image_url']),
  );
}

class Nursery {
  const Nursery({required this.id, required this.name, this.city, this.country, this.phone, this.address, this.timezone, this.logoUrl});

  final int id;
  final String name;
  final String? city;
  final String? country;
  final String? phone;
  final String? address;
  final String? timezone;
  final String? logoUrl;

  factory Nursery.fromJson(Map<String, dynamic> json) => Nursery(
    id: asInt(json['id']) ?? 0,
    name: asString(json['name']) ?? '',
    city: asString(json['city']),
    country: asString(json['country']),
    phone: asString(json['phone']),
    address: asString(json['address']),
    timezone: asString(json['timezone']),
    logoUrl: asString(json['logo_url']),
  );
}

/// What the logged-in role may do (mirrors the website rules, from /auth/me).
class Permissions {
  const Permissions(this._values);

  final Map<String, dynamic> _values;

  bool _can(String key) => asBool(_values[key]);

  bool get manageStaff => _can('manage_staff');
  bool get viewFinance => _can('view_finance');
  bool get manageBilling => _can('manage_billing');
  bool get manageLessonPlans => _can('manage_lesson_plans');
  bool get manageRooms => _can('manage_rooms');
  bool get manageChildren => _can('manage_children');
  bool get recordLogs => _can('record_logs');
}
