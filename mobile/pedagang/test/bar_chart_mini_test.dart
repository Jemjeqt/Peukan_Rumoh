import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:peukan_rumoh/widgets/bar_chart_mini.dart';

void main() {
  Widget grafik(List<double> nilai) => MaterialApp(
    home: Scaffold(
      body: BarChartMini(
        values: nilai,
        labels: const ['Sen', 'Sel', 'Rab'],
        barColor: Colors.green,
        highlightColor: Colors.black,
        labelColor: Colors.grey,
      ),
    ),
  );

  testWidgets('kapsul tiap hari punya label dan tinggi sebanding nilainya', (
    tester,
  ) async {
    await tester.pumpWidget(grafik([50, 0, 100]));

    expect(find.text('Sen'), findsOneWidget);
    expect(find.text('Sel'), findsOneWidget);
    expect(find.text('Rab'), findsOneWidget);

    final isi = tester
        .widgetList<Container>(find.byType(Container))
        .map((c) => c.constraints?.maxHeight)
        .whereType<double>()
        .where((h) => h < 110)
        .toList();
    expect(isi, [55.0, 0.0]);
  });

  testWidgets('semua nilai nol tidak menimbulkan error', (tester) async {
    await tester.pumpWidget(grafik([0, 0, 0]));

    expect(tester.takeException(), isNull);
    expect(find.text('Rab'), findsOneWidget);
  });
}
