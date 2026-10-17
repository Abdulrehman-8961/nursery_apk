import 'dart:convert';
import 'dart:io';

import 'package:integration_test/integration_test_driver.dart';

/// Writes each `watchPerformance` summary to `build/perf/{reportKey}.json` and prints it.
Future<void> main() => integrationDriver(
  responseDataCallback: (data) async {
    if (data == null) return;
    final dir = Directory('build/perf')..createSync(recursive: true);
    for (final entry in data.entries) {
      final summary = entry.value as Map<String, dynamic>;
      File('${dir.path}/${entry.key}.json').writeAsStringSync(const JsonEncoder.withIndent('  ').convert(summary));
      stdout.writeln(
        'PERF ${entry.key}: frames=${summary['frame_count']} '
        'build avg=${summary['average_frame_build_time_millis']}ms p90=${summary['90th_percentile_frame_build_time_millis']}ms '
        'p99=${summary['99th_percentile_frame_build_time_millis']}ms worst=${summary['worst_frame_build_time_millis']}ms | '
        'raster avg=${summary['average_frame_rasterizer_time_millis']}ms p90=${summary['90th_percentile_frame_rasterizer_time_millis']}ms '
        'p99=${summary['99th_percentile_frame_rasterizer_time_millis']}ms worst=${summary['worst_frame_rasterizer_time_millis']}ms | '
        'missed build=${summary['missed_frame_build_budget_count']} missed raster=${summary['missed_frame_rasterizer_budget_count']}',
      );
    }
  },
);
