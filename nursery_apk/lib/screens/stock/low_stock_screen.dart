import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/utils/formatters.dart';
import '../../core/utils/json.dart';
import '../../services/operations_service.dart';
import '../../widgets/async_view.dart';
import '../../widgets/common.dart';
import '../../widgets/feedback.dart';
import '../../widgets/state_views.dart';

/// Low stock: your draft list (add/remove items, message, send), sent history, catalog.
class LowStockScreen extends StatefulWidget {
  const LowStockScreen({super.key, this.initialTab = 0});

  /// 0 = my list, 1 = sent orders, 2 = catalog.
  final int initialTab;

  @override
  State<LowStockScreen> createState() => _LowStockScreenState();
}

class _LowStockScreenState extends State<LowStockScreen> {
  final _view = GlobalKey<AsyncViewState<Map<String, dynamic>>>();
  final _catalogView = GlobalKey<AsyncViewState<List<Map<String, dynamic>>>>();

  OperationsService get _ops => context.read<OperationsService>();

  Future<void> _addItem(List<Map<String, dynamic>> catalog) async {
    final item = TextEditingController();
    final quantity = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Add item'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Autocomplete<String>(
              optionsBuilder: (v) => catalog
                  .map((c) => asString(c['name']) ?? '')
                  .where(
                    (n) =>
                        n.isNotEmpty &&
                        n.toLowerCase().contains(v.text.toLowerCase()),
                  ),
              onSelected: (v) => item.text = v,
              fieldViewBuilder: (context, controller, focus, onSubmit) {
                controller.addListener(() => item.text = controller.text);
                return TextField(
                  controller: controller,
                  focusNode: focus,
                  decoration: const InputDecoration(labelText: 'Item *'),
                );
              },
            ),
            const SizedBox(height: 12),
            TextField(
              controller: quantity,
              decoration: const InputDecoration(
                labelText: 'Quantity (e.g. 2 packs)',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Add'),
          ),
        ],
      ),
    );
    final name = item.text.trim();
    final qty = quantity.text.trim();
    item.dispose();
    quantity.dispose();
    if (ok != true || name.isEmpty || !mounted) return;
    final done = await runWithProgress(
      context,
      () => _ops.addStockItem(name, qty.isEmpty ? null : qty),
    );
    if (done != null) _view.currentState?.reload();
  }

  Future<void> _editMessage(String? current) async {
    final controller = TextEditingController(text: current);
    final message = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Message to supplier'),
        content: TextField(controller: controller, minLines: 3, maxLines: 6),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, controller.text),
            child: const Text('Save'),
          ),
        ],
      ),
    );
    controller.dispose();
    if (message == null || !mounted) return;
    final done = await runWithProgress(
      context,
      () => _ops.saveStockMessage(message),
      success: 'Message saved',
    );
    if (done != null) _view.currentState?.reload();
  }

  Future<void> _send() async {
    final ok = await confirm(
      context,
      title: 'Send low stock list?',
      message: 'It will be emailed to the nursery stock recipients.',
      confirmLabel: 'Send',
      destructive: false,
    );
    if (!ok || !mounted) return;
    final message = await runWithProgress(context, _ops.sendStockList);
    if (message != null && mounted) {
      showMessage(context, message.isEmpty ? 'List sent' : message);
      _view.currentState?.reload();
    }
  }

  Future<void> _editCatalog([Map<String, dynamic>? item]) async {
    final name = TextEditingController(text: asString(item?['name']));
    final category = TextEditingController(text: asString(item?['category']));
    final supplier = TextEditingController(text: asString(item?['supplier']));
    final ok = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(item == null ? 'New catalog item' : 'Edit catalog item'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: name,
              decoration: const InputDecoration(labelText: 'Name *'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: category,
              decoration: const InputDecoration(labelText: 'Category'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: supplier,
              decoration: const InputDecoration(labelText: 'Supplier'),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Save'),
          ),
        ],
      ),
    );
    final data = {
      'name': name.text.trim(),
      'category': category.text.trim(),
      'supplier': supplier.text.trim(),
    };
    for (final c in [name, category, supplier]) {
      c.dispose();
    }
    if (ok != true || data['name']!.isEmpty || !mounted) return;
    final done = await runWithProgress(
      context,
      () =>
          _ops.saveCatalogItem(data, id: asInt(item?['id'])).then((_) => true),
    );
    if (done == true) _catalogView.currentState?.reload();
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 3,
      initialIndex: widget.initialTab,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Low stock'),
          bottom: const TabBar(
            tabs: [
              Tab(text: 'My list'),
              Tab(text: 'Sent'),
              Tab(text: 'Catalog'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            AsyncView<Map<String, dynamic>>(
              key: _view,
              load: _ops.lowStock,
              builder: (context, data, reload) {
                final draft = asMap(data['draft']);
                final items = asMapList(draft['items']);
                final catalog = asMapList(data['catalog']);
                return ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(16),
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: FilledButton.tonalIcon(
                            onPressed: () => _addItem(catalog),
                            icon: const Icon(Icons.add),
                            label: const Text('Add item'),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: FilledButton.icon(
                            onPressed: items.isEmpty ? null : _send,
                            icon: const Icon(Icons.send),
                            label: const Text('Send'),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Card(
                      child: ListTile(
                        leading: const Icon(Icons.message_outlined),
                        title: const Text('Message'),
                        subtitle: Text(
                          asString(draft['message']) ?? 'No message',
                        ),
                        trailing: const Icon(Icons.edit_outlined),
                        onTap: () => _editMessage(asString(draft['message'])),
                      ),
                    ),
                    SectionHeader('Items (${items.length})'),
                    if (items.isEmpty)
                      const Padding(
                        padding: EdgeInsets.all(24),
                        child: Center(child: Text('Your list is empty.')),
                      )
                    else
                      ReorderableListView.builder(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        itemCount: items.length,
                        onReorderItem: (oldIndex, newIndex) async {
                          final ids = items
                              .map((i) => asInt(i['id'])!)
                              .toList();
                          ids.insert(newIndex, ids.removeAt(oldIndex));
                          await runWithProgress(
                            context,
                            () => _ops.reorderStock(ids).then((_) => true),
                          );
                          reload();
                        },
                        itemBuilder: (context, index) {
                          final i = items[index];
                          return Card(
                            key: ValueKey(i['id']),
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              leading: const Icon(Icons.inventory_2_outlined),
                              title: Text(asString(i['item']) ?? ''),
                              subtitle: asString(i['quantity']) == null
                                  ? null
                                  : Text(asString(i['quantity'])!),
                              trailing: IconButton(
                                icon: const Icon(Icons.delete_outline),
                                onPressed: () async {
                                  final done = await runWithProgress(
                                    context,
                                    () => _ops.removeStockItem(asInt(i['id'])!),
                                  );
                                  if (done != null) reload();
                                },
                              ),
                            ),
                          );
                        },
                      ),
                  ],
                );
              },
            ),
            AsyncView<Map<String, dynamic>>(
              load: _ops.lowStock,
              builder: (context, data, _) {
                final history = asMapList(data['history']);
                if (history.isEmpty) {
                  return const EmptyView(
                    message: 'No lists sent yet',
                    icon: Icons.outbox_outlined,
                  );
                }
                return ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(16),
                  children: history.map((list) {
                    final items = asMapList(list['items']);
                    return Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ExpansionTile(
                        title: Text(
                          'Sent ${Fmt.dateTime(asDate(list['sent_at']))}',
                        ),
                        subtitle: Text(
                          '${items.length} items · ${asString(asMap(list['user'])['name']) ?? ''}',
                        ),
                        children: [
                          ...items.map(
                            (i) => ListTile(
                              dense: true,
                              title: Text(asString(i['item']) ?? ''),
                              trailing: Text(asString(i['quantity']) ?? ''),
                            ),
                          ),
                          TextButton.icon(
                            icon: const Icon(Icons.forward_to_inbox),
                            label: const Text('Resend email'),
                            onPressed: () async {
                              final message = await runWithProgress(
                                context,
                                () => _ops.resendStockList(asInt(list['id'])!),
                              );
                              if (message != null && context.mounted) {
                                showMessage(context, message);
                              }
                            },
                          ),
                        ],
                      ),
                    );
                  }).toList(),
                );
              },
            ),
            Scaffold(
              floatingActionButton: FloatingActionButton(
                onPressed: _editCatalog,
                child: const Icon(Icons.add),
              ),
              body: AsyncView<List<Map<String, dynamic>>>(
                key: _catalogView,
                load: _ops.catalog,
                builder: (context, catalog, reload) => catalog.isEmpty
                    ? const EmptyView(
                        message: 'No saved items',
                        icon: Icons.inventory_outlined,
                      )
                    : ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.fromLTRB(16, 16, 16, 96),
                        children: catalog
                            .map(
                              (c) => Card(
                                margin: const EdgeInsets.only(bottom: 8),
                                child: ListTile(
                                  title: Text(asString(c['name']) ?? ''),
                                  subtitle: Text(
                                    [
                                      asString(c['category']),
                                      asString(c['supplier']),
                                    ].whereType<String>().join(' · '),
                                  ),
                                  onTap: () => _editCatalog(c),
                                  trailing: IconButton(
                                    icon: const Icon(Icons.delete_outline),
                                    onPressed: () async {
                                      final ok = await confirm(
                                        context,
                                        title:
                                            'Delete "${asString(c['name'])}"?',
                                      );
                                      if (!ok || !context.mounted) return;
                                      final done = await runWithProgress(
                                        context,
                                        () => _ops
                                            .deleteCatalogItem(asInt(c['id'])!)
                                            .then((_) => true),
                                      );
                                      if (done == true) reload();
                                    },
                                  ),
                                ),
                              ),
                            )
                            .toList(),
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
