import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'app.dart';
import 'core/api/api_client.dart';
import 'core/storage/token_storage.dart';
import 'core/sync/data_sync.dart';
import 'providers/auth_provider.dart';
import 'providers/lookup_provider.dart';
import 'services/auth_service.dart';
import 'services/nursery_service.dart';
import 'services/operations_service.dart';
import 'services/records_service.dart';
import 'services/planning_service.dart';
import 'services/staff_service.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();

  final tokens = TokenStorage();
  final api = ApiClient(tokens);
  final authService = AuthService(api, tokens);
  final nurseryService = NurseryService(api);
  final staffService = StaffService(api);
  final auth = AuthProvider(authService);
  final lookups = LookupProvider(nurseryService, staffService);
  final sync = DataSync();
  api.onMutation = (path) {
    // Pickers must offer a child / room / staff member right after it was added or renamed.
    lookups.invalidate(rooms: path.startsWith('/rooms'), children: path.startsWith('/children'), staff: path.startsWith('/staff'));
    sync.changed(path);
  };

  // Token revoked/expired on the server -> back to login.
  api.onUnauthorized = () {
    if (auth.status == AuthStatus.authenticated || auth.status == AuthStatus.blocked) {
      lookups.clear();
      auth.forceLogout();
    }
  };

  runApp(
    MultiProvider(
      providers: [
        Provider.value(value: authService),
        Provider.value(value: nurseryService),
        Provider.value(value: staffService),
        Provider.value(value: PlanningService(api)),
        Provider.value(value: OperationsService(api)),
        Provider.value(value: RecordsService(api)),
        ChangeNotifierProvider.value(value: auth),
        ChangeNotifierProvider.value(value: lookups),
        ChangeNotifierProvider.value(value: sync),
      ],
      child: const NurseryApp(),
    ),
  );
}
