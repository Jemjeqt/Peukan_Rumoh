import 'package:material_ui/material_ui.dart';

class AppTextField extends StatefulWidget {
  final TextEditingController controller;
  final String label;
  final bool obscure;
  final int maxLines;
  final int? maxLength;
  final TextInputType? keyboardType;
  final String? Function(String?)? validator;

  const AppTextField({
    super.key,
    required this.controller,
    required this.label,
    this.obscure = false,
    this.maxLines = 1,
    this.maxLength,
    this.keyboardType,
    this.validator,
  });

  @override
  State<AppTextField> createState() => _AppTextFieldState();
}

class _AppTextFieldState extends State<AppTextField> {
  bool _tersembunyi = true;

  @override
  Widget build(BuildContext context) {
    final muted = Theme.of(context).colorScheme.onSurfaceVariant;
    final controller = widget.controller;
    final label = widget.label;
    final obscure = widget.obscure;
    final tanpaKoreksi =
        obscure || widget.keyboardType == TextInputType.emailAddress;
    return Padding(
      padding: const EdgeInsets.only(bottom: 14),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.only(left: 8, bottom: 6),
            child: Text(
              label,
              style: TextStyle(
                color: muted,
                fontSize: 12.5,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          TextFormField(
            controller: controller,
            obscureText: obscure && _tersembunyi,
            maxLines: obscure ? 1 : widget.maxLines,
            maxLength: widget.maxLength,
            keyboardType: widget.keyboardType,
            validator: widget.validator,
            textCapitalization: TextCapitalization.none,
            autocorrect: !tanpaKoreksi,
            enableSuggestions: !tanpaKoreksi,
            decoration: InputDecoration(
              suffixIcon: obscure
                  ? IconButton(
                      tooltip: _tersembunyi
                          ? 'Tampilkan password'
                          : 'Sembunyikan password',
                      icon: Icon(
                        _tersembunyi
                            ? Icons.visibility_outlined
                            : Icons.visibility_off_outlined,
                      ),
                      onPressed: () =>
                          setState(() => _tersembunyi = !_tersembunyi),
                    )
                  : null,
            ),
            buildCounter: (
              _, {
              required currentLength,
              required isFocused,
              maxLength,
            }) => null,
          ),
        ],
      ),
    );
  }
}
