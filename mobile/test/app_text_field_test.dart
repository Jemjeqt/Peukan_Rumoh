import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:peukan_rumoh/widgets/app_text_field.dart';

Widget _bungkus(Widget child) =>
    MaterialApp(home: Scaffold(body: child));

EditableText _kolom(WidgetTester tester) =>
    tester.widget<EditableText>(find.byType(EditableText));

void main() {
  testWidgets('kolom password bisa ditampilkan lewat ikon mata', (tester) async {
    await tester.pumpWidget(
      _bungkus(
        AppTextField(
          controller: TextEditingController(text: 'peukanrumoh090506'),
          label: 'Password',
          obscure: true,
        ),
      ),
    );

    expect(_kolom(tester).obscureText, isTrue);

    await tester.tap(find.byIcon(Icons.visibility_outlined));
    await tester.pump();
    expect(_kolom(tester).obscureText, isFalse);

    await tester.tap(find.byIcon(Icons.visibility_off_outlined));
    await tester.pump();
    expect(_kolom(tester).obscureText, isTrue);
  });

  testWidgets('kolom password tanpa kapital otomatis dan tanpa saran', (
    tester,
  ) async {
    await tester.pumpWidget(
      _bungkus(
        AppTextField(
          controller: TextEditingController(),
          label: 'Password',
          obscure: true,
        ),
      ),
    );

    final kolom = _kolom(tester);
    expect(kolom.textCapitalization, TextCapitalization.none);
    expect(kolom.autocorrect, isFalse);
    expect(kolom.enableSuggestions, isFalse);
  });

  testWidgets('kolom biasa tidak punya ikon mata', (tester) async {
    await tester.pumpWidget(
      _bungkus(
        AppTextField(controller: TextEditingController(), label: 'Nama toko'),
      ),
    );

    expect(find.byIcon(Icons.visibility_outlined), findsNothing);
    expect(_kolom(tester).autocorrect, isTrue);
  });
}
