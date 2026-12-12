import 'package:material_ui/material_ui.dart';

/// Batang sederhana tanpa library grafik. Batang terakhir disorot.
class BarChartMini extends StatelessWidget {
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

    return SizedBox(
      height: 150,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          for (var i = 0; i < values.length; i++)
            Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 5),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    Container(
                      height: max == 0 ? 10 : 10 + 84 * (values[i] / max),
                      decoration: BoxDecoration(
                        color: i == values.length - 1
                            ? highlightColor
                            : barColor,
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      labels[i],
                      maxLines: 1,
                      overflow: TextOverflow.clip,
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w700,
                        color: labelColor,
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
