import '../core/utils/json.dart';

class LogImage {
  const LogImage({required this.path, this.url});

  final String path;
  final String? url;

  factory LogImage.fromJson(Map<String, dynamic> json) => LogImage(path: asString(json['path']) ?? '', url: asString(json['url']));
}

class LogRecord {
  const LogRecord({
    required this.id,
    required this.module,
    required this.moduleLabel,
    required this.title,
    this.time,
    this.roomName,
    this.userName,
    this.children = const [],
    this.values = const {},
    this.attributes = const {},
    this.images = const [],
    this.fileUrl,
    this.fileName,
  });

  final int id;
  final String module;
  final String moduleLabel;
  final String title;
  final DateTime? time;
  final String? roomName;
  final String? userName;
  final List<Map<String, dynamic>> children;

  /// Keyed by API input names: ready to prefill the edit form.
  final Map<String, dynamic> values;
  final Map<String, dynamic> attributes;
  final List<LogImage> images;
  final String? fileUrl;
  final String? fileName;

  String get childNames => children.map((c) => c['name']).whereType<String>().join(', ');

  factory LogRecord.fromJson(Map<String, dynamic> json) {
    final file = asMap(json['file']);
    return LogRecord(
      id: asInt(json['id']) ?? 0,
      module: asString(json['module']) ?? '',
      moduleLabel: asString(json['module_label']) ?? '',
      title: asString(json['title']) ?? '',
      time: asDate(json['time']),
      roomName: asString(asMap(json['room'])['name']),
      userName: asString(asMap(json['user'])['name']),
      children: asMapList(json['children']),
      values: asMap(json['values']),
      attributes: asMap(json['attributes']),
      images: asMapList(json['images']).map(LogImage.fromJson).toList(),
      fileUrl: asString(file['url']),
      fileName: asString(file['name']),
    );
  }
}
