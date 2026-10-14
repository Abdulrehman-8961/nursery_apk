import '../core/utils/json.dart';

class Room {
  const Room({
    required this.id,
    required this.name,
    this.isVisible = true,
    this.capacity,
    this.ageGroup,
    this.shortDescription,
    this.notes,
    this.childrenCount,
    this.staffCount,
  });

  final int id;
  final String name;
  final bool isVisible;
  final int? capacity;
  final String? ageGroup;
  final String? shortDescription;
  final String? notes;
  final int? childrenCount;
  final int? staffCount;

  factory Room.fromJson(Map<String, dynamic> json) => Room(
    id: asInt(json['id']) ?? 0,
    name: asString(json['name']) ?? '',
    isVisible: json['is_visible'] == null ? true : asBool(json['is_visible']),
    capacity: asInt(json['capacity']),
    ageGroup: asString(json['age_group']),
    shortDescription: asString(json['short_description']),
    notes: asString(json['notes']),
    childrenCount: asInt(json['children_count']),
    staffCount: asInt(json['staff_count']),
  );

  @override
  bool operator ==(Object other) => other is Room && other.id == id;

  @override
  int get hashCode => id.hashCode;
}
