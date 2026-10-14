import 'package:flutter/foundation.dart';

/// App-wide "something changed on the server" signal.
///
/// [ApiClient] reports every successful write (create, update, delete, sign in,
/// stop sleep...). Screens using [LiveRefresh] listen and reload their data, so a
/// change made anywhere shows up everywhere without a manual pull-to-refresh.
class DataSync extends ChangeNotifier {
  /// API path of the latest write, e.g. `/logs/diapers` or `/children/12`.
  String lastPath = '';

  /// When the latest write finished. Views that started loading after this
  /// already have the new data and skip the extra reload.
  DateTime changedAt = DateTime.fromMillisecondsSinceEpoch(0);

  void changed(String path) {
    lastPath = path;
    changedAt = DateTime.now();
    notifyListeners();
  }
}
