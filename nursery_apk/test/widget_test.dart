import 'package:flutter_test/flutter_test.dart';
import 'package:nursery_apk/core/api/api_exception.dart';
import 'package:nursery_apk/core/api/paginated.dart';
import 'package:nursery_apk/core/utils/formatters.dart';
import 'package:nursery_apk/models/log_module.dart';
import 'package:nursery_apk/models/log_record.dart';

void main() {
  test('Paginated parses data.items and data.pagination', () {
    final page = Paginated.fromData({
      'items': [
        {'id': 1},
        {'id': 2},
      ],
      'pagination': {'current_page': 1, 'last_page': 3, 'per_page': 2, 'total': 6},
    }, (m) => m['id'] as int);

    expect(page.items, [1, 2]);
    expect(page.hasMore, isTrue);
    expect(page.total, 6);
  });

  test('LogModule maps API field types', () {
    final module = LogModule.fromJson({
      'key': 'bottles',
      'label': 'Bottles',
      'group': 'Meals',
      'supports_images': true,
      'fields': [
        {'key': 'room_id', 'type': 'integer'},
        {'key': 'time', 'type': 'time'},
        {'key': 'images', 'type': 'image[]'},
        {
          'key': 'type',
          'type': 'string',
          'options': ['sign_in', 'sign_out'],
        },
      ],
    });

    expect(module.formFields.map((f) => f.key), ['time', 'images', 'type']);
    expect(module.fields[2].type, LogFieldType.images);
    expect(module.fields[3].options, ['sign_in', 'sign_out']);
  });

  test('LogRecord exposes form values and child names', () {
    final record = LogRecord.fromJson({
      'id': 17,
      'module': 'bottles',
      'module_label': 'Bottles',
      'title': 'Ada · Bottles',
      'time': '2026-10-13T10:30:00+01:00',
      'children': [
        {'id': 1, 'name': 'Ada'},
        {'id': 2, 'name': 'Grace'},
      ],
      'values': {
        'type': 'formula',
        'child_ids': [1, 2],
      },
      'images': [
        {'path': 'uploads/a.jpg', 'url': 'http://x/public/uploads/a.jpg'},
      ],
    });

    expect(record.childNames, 'Ada, Grace');
    expect(record.values['type'], 'formula');
    expect(record.images.single.path, 'uploads/a.jpg');
  });

  test('ApiException helpers', () {
    final e = ApiException(
      'Invalid',
      statusCode: 422,
      code: 'email_unverified',
      errors: {
        'child_ids': ['Choose a child'],
      },
    );
    expect(e.isValidation, isTrue);
    expect(e.isAccessBlocked, isTrue);
    expect(e.fieldError('child_ids'), 'Choose a child');
  });

  test('Formatters', () {
    expect(Fmt.humanize('head-sizes'), 'Head sizes');
    expect(Fmt.initials('Ada Lovelace'), 'AL');
    expect(Fmt.apiDate(DateTime(2026, 1, 5)), '2026-01-05');
  });
}
