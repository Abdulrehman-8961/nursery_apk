import 'package:flutter/foundation.dart';

import '../models/child.dart';
import '../models/log_module.dart';
import '../models/room.dart';
import '../models/staff.dart';
import '../services/nursery_service.dart';
import '../services/staff_service.dart';

/// Reference data shared by many screens (rooms, children, staff, log module
/// definitions). Loaded lazily and cached until [invalidate] is called.
class LookupProvider extends ChangeNotifier {
  LookupProvider(this._nursery, this._staff);

  final NurseryService _nursery;
  final StaffService _staff;

  List<Room>? _rooms;
  List<ChildSummary>? _children;
  List<StaffMember>? _staffList;
  List<LogModule>? _modules;

  List<LogModule> get modulesOrEmpty => _modules ?? const [];

  Future<List<Room>> rooms({bool refresh = false}) async {
    if (refresh || _rooms == null) {
      _rooms = await _nursery.rooms();
      notifyListeners();
    }
    return _rooms!;
  }

  Future<List<ChildSummary>> children({bool refresh = false}) async {
    if (refresh || _children == null) {
      _children = await _nursery.allChildren();
      notifyListeners();
    }
    return _children!;
  }

  Future<List<StaffMember>> staff({bool refresh = false}) async {
    if (refresh || _staffList == null) {
      _staffList = await _staff.allStaff();
      notifyListeners();
    }
    return _staffList!;
  }

  Future<List<LogModule>> modules({bool refresh = false}) async {
    if (refresh || _modules == null) {
      _modules = await _nursery.logModules();
      notifyListeners();
    }
    return _modules!;
  }

  Future<LogModule?> module(String key) async {
    for (final m in await modules()) {
      if (m.key == key) return m;
    }
    return null;
  }

  void invalidate({bool rooms = false, bool children = false, bool staff = false}) {
    if (rooms) _rooms = null;
    if (children) _children = null;
    if (staff) _staffList = null;
  }

  void clear() {
    _rooms = null;
    _children = null;
    _staffList = null;
    _modules = null;
  }
}
