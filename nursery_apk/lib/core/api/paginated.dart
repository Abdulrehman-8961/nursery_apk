/// One page of a list endpoint: `data.items` + `data.pagination`.
class Paginated<T> {
  const Paginated({required this.items, this.currentPage = 1, this.lastPage = 1, this.perPage = 0, this.total = 0});

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int perPage;
  final int total;

  bool get hasMore => currentPage < lastPage;

  factory Paginated.fromData(Map<String, dynamic> data, T Function(Map<String, dynamic>) fromJson) {
    final items = (data['items'] as List? ?? const []).whereType<Map>().map((e) => fromJson(Map<String, dynamic>.from(e))).toList();
    final pagination = data['pagination'] as Map?;
    return Paginated(
      items: items,
      currentPage: (pagination?['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (pagination?['last_page'] as num?)?.toInt() ?? 1,
      perPage: (pagination?['per_page'] as num?)?.toInt() ?? items.length,
      total: (pagination?['total'] as num?)?.toInt() ?? items.length,
    );
  }
}
