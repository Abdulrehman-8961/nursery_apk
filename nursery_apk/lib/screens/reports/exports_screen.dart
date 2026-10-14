import 'package:flutter/material.dart';
import 'package:open_filex/open_filex.dart';
import 'package:provider/provider.dart';

import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../services/operations_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';

/// CSV / PDF reports from the website, downloaded with the app's token and opened on the phone.
class ExportsScreen extends StatefulWidget {
  const ExportsScreen({super.key});

  @override
  State<ExportsScreen> createState() => _ExportsScreenState();
}

class _ExportsScreenState extends State<ExportsScreen> {
  late DateTime _from = DateTime.now().subtract(const Duration(days: 7));
  DateTime _to = DateTime.now();

  static String _label(String key) =>
      Fmt.humanize(key.replaceAll(RegExp(r'\.(csv|pdf)$'), '').replaceAll('reports.', '').replaceAll('.', ' '));

  Future<void> _download(String key) async {
    final ops = context.read<OperationsService>();
    final path = await runWithProgress(
      context,
      () => ops.downloadExport(
        key,
        query: {'from': Fmt.apiDate(_from), 'to': Fmt.apiDate(_to), 'date': Fmt.apiDate(_to), 'week_start': Fmt.apiDate(_to)},
      ),
    );
    if (path == null) return;
    final result = await OpenFilex.open(path);
    if (result.type != ResultType.done && mounted) showMessage(context, 'Saved to $path');
  }

  @override
  Widget build(BuildContext context) {
    final ops = context.read<OperationsService>();
    return Scaffold(
      appBar: AppBar(title: const Text('Reports & exports')),
      body: AsyncView<List<Map<String, dynamic>>>(
        load: ops.exports,
        builder: (context, exports, _) {
          // Record-specific exports (child profile etc.) need an id and are offered on their own screens.
          final general = exports.where((e) => !asBool(e['requires_id'])).toList();
          final reports = general.where((e) => (asString(e['key']) ?? '').startsWith('reports.')).toList();
          final other = general.where((e) => !(asString(e['key']) ?? '').startsWith('reports.')).toList();

          Widget tile(Map<String, dynamic> e) {
            final key = asString(e['key']) ?? '';
            final isPdf = e['format'] == 'pdf';
            return Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: ListTile(
                leading: Icon(
                  isPdf ? Icons.picture_as_pdf_outlined : Icons.table_chart_outlined,
                  color: isPdf ? Colors.red.shade400 : Colors.green.shade700,
                ),
                title: Text(_label(key)),
                subtitle: Text((asString(e['format']) ?? '').toUpperCase()),
                trailing: const Icon(Icons.download_outlined),
                onTap: () => _download(key),
              ),
            );
          }

          return ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.all(16),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          icon: const Icon(Icons.date_range),
                          label: Text('${Fmt.date(_from)} – ${Fmt.date(_to)}'),
                          onPressed: () async {
                            final range = await showDateRangePicker(
                              context: context,
                              firstDate: DateTime(2020),
                              lastDate: DateTime.now().add(const Duration(days: 365)),
                              initialDateRange: DateTimeRange(start: _from, end: _to),
                            );
                            if (range != null) setState(() => (_from = range.start, _to = range.end));
                          },
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SectionHeader('Reports'),
              ...reports.map(tile),
              const SectionHeader('Lists & plans'),
              ...other.map(tile),
            ],
          );
        },
      ),
    );
  }
}
