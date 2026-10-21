import 'dart:io';
import '../core/api/api_client.dart';
import '../core/api/paginated.dart';
import '../models/staff.dart';

class StaffService {
  StaffService(this._api);

  final ApiClient _api;

  Future<Map<String, dynamic>> documents(int id) async =>
      (await _api.get('/staff/$id/documents')).map;
  Future<void> uploadDocument(int id, Map<String, dynamic> fields, File file) =>
      _api.multipart(
        '/staff/$id/documents',
        fields: fields,
        files: {
          'document': [file],
        },
      );
  Future<void> deleteDocument(int id) => _api.delete('/staff-documents/$id');

  Future<Paginated<StaffMember>> staff({int page = 1, String? search}) async {
    final result = await _api.get(
      '/staff',
      query: {'page': page, 'per_page': 50, 'search': search},
    );
    return Paginated.fromData(result.map, StaffMember.fromJson);
  }

  Future<List<StaffMember>> allStaff() async {
    final all = <StaffMember>[];
    var page = 1;
    while (true) {
      final batch = await staff(page: page);
      all.addAll(batch.items);
      if (!batch.hasMore) return all;
      page++;
    }
  }

  Future<StaffMember> show(int id) async =>
      StaffMember.fromJson((await _api.get('/staff/$id')).map);

  Future<StaffMember> create(Map<String, dynamic> data) async =>
      StaffMember.fromJson((await _api.post('/staff', data: data)).map);

  Future<StaffMember> update(int id, Map<String, dynamic> data) async =>
      StaffMember.fromJson((await _api.put('/staff/$id', data: data)).map);

  Future<void> remove(int id) => _api.delete('/staff/$id');

  Future<List<StaffInvitation>> invitations() async => (await _api.get(
    '/staff/invitations',
  )).items.map(StaffInvitation.fromJson).toList();

  Future<String> invite(String email, List<int> roomIds) async =>
      (await _api.post(
        '/staff/invitations',
        data: {'email': email.trim(), 'rooms': roomIds},
      )).message;

  Future<void> cancelInvitation(int id) =>
      _api.delete('/staff/invitations/$id');

  Future<({List<AttendanceSession> sessions, List<int> signedIn})> attendance(
    String date,
  ) async {
    final result = await _api.get('/staff-attendance', query: {'date': date});
    return (
      sessions: result.items.map(AttendanceSession.fromJson).toList(),
      signedIn: (result.map['signed_in_now'] as List? ?? const [])
          .map((e) => (e as num).toInt())
          .toList(),
    );
  }

  Future<String> recordAttendance({
    required int roomId,
    required String period,
    required String action,
    int? staffUserId,
    String? note,
  }) async {
    final result = await _api.post(
      '/staff-attendance',
      data: {
        'room_id': roomId,
        'period': period,
        'action': action,
        'staff_user_id': ?staffUserId,
        'note': ?note,
      },
    );
    return result.message;
  }
}
