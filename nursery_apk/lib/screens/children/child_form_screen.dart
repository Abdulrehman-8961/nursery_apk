import 'package:flutter/material.dart';

import '../../models/child.dart';
import '../compliance/web_form_screen.dart';

class ChildFormScreen extends StatelessWidget {
  const ChildFormScreen({super.key, this.child});

  final ChildDetail? child;

  @override
  Widget build(BuildContext context) => WebFormScreen(
    resource: 'children',
    endpoint: '/children',
    id: child?.id,
    title: child == null ? 'Add child' : 'Edit child',
  );
}
