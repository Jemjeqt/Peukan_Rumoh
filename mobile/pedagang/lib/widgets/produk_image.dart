import 'package:material_ui/material_ui.dart';

import '../utils/helpers.dart';

class ProdukImage extends StatelessWidget {
  final String? url;
  final double size;

  const ProdukImage({super.key, required this.url, this.size = 56});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final fixed = urlGambar(url);
    final placeholder = Container(
      width: size,
      height: size,
      color: scheme.onSurface.withValues(alpha: 0.08),
      child: Icon(Icons.image_outlined, color: scheme.onSurfaceVariant),
    );

    return ClipRRect(
      borderRadius: BorderRadius.circular(size / 4),
      child: fixed == null
          ? placeholder
          : Image.network(
              fixed,
              width: size,
              height: size,
              fit: BoxFit.cover,
              frameBuilder: (_, child, frame, sync) =>
                  sync || frame != null ? child : placeholder,
              errorBuilder: (_, _, _) => placeholder,
            ),
    );
  }
}
