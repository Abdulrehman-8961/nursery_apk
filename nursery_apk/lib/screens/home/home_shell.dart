import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/theme/app_theme.dart';
import '../../providers/auth_provider.dart';
import '../menu/menu_screen.dart';
import '../profile/profile_sheet.dart';
import 'dashboard_screen.dart';

/// App shell: dark-green bottom bar with Home, Menu, Profile (sheet) and Logout.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  void _goHome() => setState(() => _index = 0);

  void _onTap(int i) {
    switch (i) {
      case 0:
      case 1:
        setState(() => _index = i);
      case 2:
        showProfileSheet(context, onHome: _goHome);
      case 3:
        confirmLogout(context);
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: _index == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _goHome();
      },
      child: Scaffold(
        body: IndexedStack(
          index: _index,
          children: [
            const DashboardScreen(),
            MenuScreen(onHome: _goHome),
          ],
        ),
        bottomNavigationBar: _BottomBar(index: _index, onTap: _onTap),
      ),
    );
  }
}

class _BottomBar extends StatelessWidget {
  const _BottomBar({required this.index, required this.onTap});

  final int index;
  final ValueChanged<int> onTap;

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthProvider>().user;
    final initial = (user?.name.isNotEmpty ?? false) ? user!.name[0].toUpperCase() : '?';
    return Container(
      color: AppColors.navBar,
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(6, 6, 6, 6),
          child: Row(
            children: [
              _item(0, const Icon(Icons.home, color: Colors.white), 'Home'),
              _item(1, const Icon(Icons.menu, color: Colors.white), 'Menu'),
              _item(
                2,
                CircleAvatar(
                  radius: 11,
                  backgroundColor: Colors.white,
                  child: Text(
                    initial,
                    style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w900, color: AppColors.navBar),
                  ),
                ),
                'Profile',
              ),
              _item(3, const Icon(Icons.logout, color: Colors.white), 'Logout'),
            ],
          ),
        ),
      ),
    );
  }

  Widget _item(int i, Widget icon, String label) {
    final selected = index == i;
    return Expanded(
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () => onTap(i),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(color: selected ? AppColors.navSelected : Colors.transparent, borderRadius: BorderRadius.circular(12)),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              icon,
              const SizedBox(height: 4),
              Text(
                label,
                style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
