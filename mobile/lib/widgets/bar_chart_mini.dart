import 'package:material_ui/material_ui.dart';

/// Kapsul tipis tanpa library grafik: lintasan redup, isi setinggi nilainya.
/// Kapsul terakhir disorot.
class BarChartMini extends StatelessWidget {
  static const _tinggiKapsul = 110.0;
  static const _lebarKapsul = 16.0;

  final List<double> values;
  final List<String> labels;
  final Color barColor;
  final Color highlightColor;
  final Color labelColor;

  const BarChartMini({
    super.key,
    required this.values,
    required this.labels,
    required this.barColor,
    required this.highlightColor,
    required this.labelColor,
  });

  @override
  Widget build(BuildContext context) {
    final max = values.fold<double>(0, (a, b) => b > a ? b : a);
    final lintasan = highlightColor.withValues(alpha: 0.12);
    const bulat = BorderRadius.all(Radius.circular(_lebarKapsul / 2));

    return SizedBox(
      height: _tinggiKapsul + 30,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          for (var i = 0; i < values.length; i++)
            Expanded(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  Container(
                    width: _lebarKapsul,
                    height: _tinggiKapsul,
                    alignment: Alignment.bottomCenter,
                    decoration: BoxDecoration(
                      color: lintasan,
                      borderRadius: bulat,
                    ),
                    child: Container(
                      height: max == 0 ? 0 : _tinggiKapsul * (values[i] / max),
                      decoration: BoxDecoration(
                        color: i == values.length - 1
                            ? highlightColor
                            : barColor,
                        borderRadius: bulat,
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    labels[i],
                    maxLines: 1,
                    overflow: TextOverflow.clip,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w700,
                      color: labelColor,
                    ),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }
}
