import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/sync/live_refresh.dart';
import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../providers/paged_list_controller.dart';
import '../../services/operations_service.dart';
import '../../widgets/common.dart';
import '../../widgets/paged_list_view.dart';
import '../../widgets/async_view.dart';
import '../../widgets/feedback.dart';

/// Nursery owner only: payment summary and history.
class FinanceScreen extends StatefulWidget {
  const FinanceScreen({super.key, this.invoices = false});
  final bool invoices;

  @override
  State<FinanceScreen> createState() => _FinanceScreenState();
}

class _FinanceScreenState extends State<FinanceScreen>
    with LiveRefresh<FinanceScreen> {
  late final OperationsService _ops = context.read<OperationsService>();
  late final PagedListController<Map<String, dynamic>> _list =
      PagedListController<Map<String, dynamic>>(
        (page) => _ops.payments(page: page),
      )..refresh();
  Map<String, dynamic>? _summary;

  @override
  void initState() {
    super.initState();
    _loadSummary();
  }

  @override
  Future<void> liveReload() => _loadSummary();

  Future<void> _loadSummary() async {
    markLoading();
    try {
      final s = await _ops.financeSummary();
      if (mounted) setState(() => _summary = s);
    } catch (_) {
      // The payments list shows the error state.
    }
  }

  @override
  void dispose() {
    _list.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final latest = asMap(_summary?['latest_payment']);
    return Scaffold(
      appBar: AppBar(title: Text(widget.invoices ? 'Invoices' : 'Parent payments')),
      body: PagedListView<Map<String, dynamic>>(
        controller: _list,
        emptyIcon: Icons.payments_outlined,
        emptyMessage: 'No payments recorded',
        header: _summary == null
            ? null
            : Row(
                children: [
                  Expanded(
                    child: StatTile(
                      label: 'Total paid',
                      value: Fmt.money(
                        _summary!['total_paid'],
                        asString(latest['currency']),
                      ),
                      icon: Icons.account_balance_wallet_outlined,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: StatTile(
                      label: 'Payments',
                      value: '${asInt(_summary!['successful_payments']) ?? 0}',
                      icon: Icons.receipt_long_outlined,
                      color: Colors.teal,
                    ),
                  ),
                ],
              ),
        itemBuilder: (context, p) {
          final status = asString(p['status']) ?? '';
          final ok = status == 'completed';
          return Card(
            child: ListTile(
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => InvoiceScreen(paymentId: asInt(p['id'])!),
                ),
              ),
              leading: CircleAvatar(
                backgroundColor: (ok ? Colors.green : Colors.orange).withValues(
                  alpha: 0.15,
                ),
                child: Icon(
                  ok ? Icons.check : Icons.hourglass_bottom,
                  color: ok ? Colors.green.shade700 : Colors.orange.shade800,
                ),
              ),
              title: Text(widget.invoices ? 'INV-${'${p['id']}'.padLeft(6, '0')}' : Fmt.money(p['amount'], asString(p['currency']))),
              subtitle: Text(
                [
                  if (widget.invoices) Fmt.money(p['amount'], asString(p['currency'])),
                  asString(p['description']),
                  Fmt.date(asDate(p['paid_at'])),
                  if (asString(p['card_last4']) != null)
                    '${asString(p['card_brand']) ?? 'Card'} •••• ${p['card_last4']}',
                ].whereType<String>().join(' · '),
              ),
              trailing: Chip(label: Text(Fmt.humanize(status))),
            ),
          );
        },
      ),
    );
  }
}

class InvoiceScreen extends StatelessWidget {
  const InvoiceScreen({super.key, required this.paymentId});
  final int paymentId;
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Invoice')),
    body: AsyncView<Map<String, dynamic>>(
      load: () => context.read<OperationsService>().invoice(paymentId),
      builder: (context, data, _) {
        final payment = asMap(data['payment']);
        final nursery = asMap(data['nursery']);
        return ListView(
          padding: const EdgeInsets.all(16),
          children: [
            SectionHeader('${data['number']}'),
            InfoCard(
              children: [
                InfoRow('Nursery', asString(nursery['name'])),
                InfoRow(
                  'Address',
                  [
                    nursery['address'],
                    nursery['city'],
                    nursery['postal_code'],
                  ].whereType<String>().join(', '),
                ),
                InfoRow(
                  'Amount',
                  Fmt.money(payment['amount'], asString(payment['currency'])),
                ),
                InfoRow('Status', asString(payment['status'])),
                InfoRow('Description', asString(payment['description'])),
                InfoRow('Paid at', Fmt.dateTime(asDate(payment['paid_at']))),
                InfoRow(
                  'Card',
                  [
                    payment['card_brand'],
                    if (payment['card_last4'] != null)
                      '•••• ${payment['card_last4']}',
                  ].whereType<String>().join(' '),
                ),
                InfoRow('Transaction', asString(data['transaction_id'])),
              ],
            ),
            if (asString(payment['receipt_url']) != null)
              FilledButton.icon(
                icon: const Icon(Icons.receipt_long),
                label: const Text('View receipt'),
                onPressed: () async {
                  final uri = Uri.tryParse('${payment['receipt_url']}');
                  if (uri == null || !['http', 'https'].contains(uri.scheme)) {
                    return;
                  }
                  if (!await launchUrl(
                        uri,
                        mode: LaunchMode.externalApplication,
                      ) &&
                      context.mounted) {
                    showMessage(context, 'Could not open receipt.');
                  }
                },
              ),
          ],
        );
      },
    ),
  );
}
