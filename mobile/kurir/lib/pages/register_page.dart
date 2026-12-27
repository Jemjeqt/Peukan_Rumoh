import 'package:material_ui/material_ui.dart';

import '../services/auth_service.dart';

class RegisterPage extends StatefulWidget {
  const RegisterPage({super.key});

  @override
  State<RegisterPage> createState() => _RegisterPageState();
}

class _RegisterPageState extends State<RegisterPage> {
  final _formKey = GlobalKey<FormState>();
  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _addressController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmationController = TextEditingController();

  final AuthService _authService = AuthService();

  bool _isLoading = false;
  bool _obscurePassword = true;
  bool _obscureConfirmation = true;

  static const Color _darkGreen = Color(0xFF153A32);
  static const Color _accentGreen = Color(0xFF168C78);

  bool get _isDark => Theme.of(context).brightness == Brightness.dark;

  Color get _background =>
      _isDark ? const Color(0xFF121A17) : const Color(0xFFF3F5F2);

  Color get _surface => _isDark ? const Color(0xFF202B26) : Colors.white;

  Color get _textColor => _isDark ? const Color(0xFFE8F0EC) : _darkGreen;

  Color get _secondaryText =>
      _isDark ? const Color(0xFFAABAB2) : const Color(0xFF69746F);

  Color get _softGreen =>
      _isDark ? const Color(0xFF293D35) : const Color(0xFFD9E9E4);

  Color get _borderColor =>
      _isDark ? const Color(0xFF3B5148) : const Color(0xFFE1E8E3);

  Future<void> _register() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    try {
      final response = await _authService.register(
        name: _nameController.text.trim(),
        email: _emailController.text.trim(),
        phone: _phoneController.text.trim(),
        address: _addressController.text.trim(),
        password: _passwordController.text,
        passwordConfirmation: _confirmationController.text,
      );

      if (!mounted) return;

      await showDialog<void>(
        context: context,
        barrierDismissible: false,
        builder: (dialogContext) => AlertDialog(
          backgroundColor: _surface,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(24),
          ),
          icon: const Icon(
            Icons.check_circle_outline,
            color: _accentGreen,
            size: 60,
          ),
          title: Text(
            'Registrasi Berhasil!',
            textAlign: TextAlign.center,
            style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
          ),
          content: Text(
            response['message']?.toString() ?? 'Akun berhasil dibuat. Silakan verifikasi email dan tunggu persetujuan admin.',
            textAlign: TextAlign.center,
            style: TextStyle(color: _secondaryText, height: 1.5),
          ),
          actions: [
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () => Navigator.pop(dialogContext),
                style: ElevatedButton.styleFrom(
                  backgroundColor: _accentGreen,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(30),
                  ),
                  padding: const EdgeInsets.symmetric(vertical: 15),
                ),
                child: const Text('Kembali ke Login'),
              ),
            ),
          ],
        ),
      );

      if (!mounted) return;

      Navigator.pop(context);
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString().replaceFirst('Exception: ', '')),
          backgroundColor: Colors.red.shade700,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Widget _buildInput({
    required String label,
    required TextEditingController controller,
    TextInputType keyboardType = TextInputType.text,
    bool password = false,
    bool confirmation = false,
    String? Function(String?)? validator,
    int maxLines = 1,
  }) {
    final obscure = password
        ? _obscurePassword
        : confirmation
        ? _obscureConfirmation
        : false;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(left: 14, bottom: 10),
          child: Text(
            label,
            style: TextStyle(fontSize: 16, color: _secondaryText),
          ),
        ),
        TextFormField(
          controller: controller,
          keyboardType: keyboardType,
          obscureText: obscure,
          maxLines: password || confirmation ? 1 : maxLines,
          style: TextStyle(fontSize: 16, color: _textColor),
          decoration: InputDecoration(
            filled: true,
            fillColor: _surface,
            contentPadding: const EdgeInsets.symmetric(
              horizontal: 24,
              vertical: 20,
            ),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(30),
              borderSide: BorderSide.none,
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(30),
              borderSide: BorderSide.none,
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(30),
              borderSide: const BorderSide(color: _accentGreen, width: 1.5),
            ),
            errorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(30),
              borderSide: const BorderSide(color: Colors.red),
            ),
            focusedErrorBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(30),
              borderSide: const BorderSide(color: Colors.red, width: 1.5),
            ),
            suffixIcon: password || confirmation
                ? IconButton(
                    onPressed: () {
                      setState(() {
                        if (password) {
                          _obscurePassword = !_obscurePassword;
                        } else {
                          _obscureConfirmation = !_obscureConfirmation;
                        }
                      });
                    },
                    icon: Icon(
                      obscure
                          ? Icons.visibility_outlined
                          : Icons.visibility_off_outlined,
                      color: _secondaryText,
                    ),
                  )
                : null,
          ),
          validator:
              validator ??
              (value) {
                if (value == null || value.trim().isEmpty) {
                  return '$label wajib diisi.';
                }
                return null;
              },
        ),
      ],
    );
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _addressController.dispose();
    _passwordController.dispose();
    _confirmationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _background,
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(22, 35, 22, 35),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                IconButton(
                  onPressed: () => Navigator.pop(context),
                  alignment: Alignment.centerLeft,
                  padding: EdgeInsets.zero,
                  icon: Icon(Icons.arrow_back, color: _textColor, size: 28),
                ),

                const SizedBox(height: 20),

                RichText(
                  text: TextSpan(
                    style: TextStyle(
                      fontSize: 40,
                      height: 1.08,
                      fontWeight: FontWeight.w800,
                      color: _textColor,
                    ),
                    children: const [
                      TextSpan(text: 'Gabung jadi\n'),
                      TextSpan(
                        text: 'mitra kurir',
                        style: TextStyle(color: _accentGreen),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 18),

                Text(
                  'Lengkapi data diri untuk membuat akun Kurir Peukan Rumoh.',
                  style: TextStyle(
                    fontSize: 15,
                    color: _secondaryText,
                    height: 1.5,
                  ),
                ),

                const SizedBox(height: 30),

                Container(
                  height: 58,
                  padding: const EdgeInsets.all(5),
                  decoration: BoxDecoration(
                    color: _softGreen,
                    borderRadius: BorderRadius.circular(40),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: InkWell(
                          onTap: () => Navigator.pop(context),
                          borderRadius: BorderRadius.circular(35),
                          child: Center(
                            child: Text(
                              'Masuk',
                              style: TextStyle(
                                color: _secondaryText,
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                        ),
                      ),
                      Expanded(
                        child: Container(
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: _surface,
                            borderRadius: BorderRadius.circular(35),
                            border: Border.all(
                              color: _isDark
                                  ? _borderColor
                                  : Colors.transparent,
                            ),
                          ),
                          child: Text(
                            'Daftar',
                            style: TextStyle(
                              color: _textColor,
                              fontSize: 16,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 30),

                _buildInput(label: 'Nama Lengkap', controller: _nameController),

                const SizedBox(height: 20),

                _buildInput(
                  label: 'Email',
                  controller: _emailController,
                  keyboardType: TextInputType.emailAddress,
                  validator: (value) {
                    if (value == null || value.trim().isEmpty) {
                      return 'Email wajib diisi.';
                    }
                    if (!RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$')
                        .hasMatch(value.trim())) {
                      return 'Format email tidak valid.';
                    }
                    return null;
                  },
                ),

                const SizedBox(height: 20),

                _buildInput(
                  label: 'Nomor HP',
                  controller: _phoneController,
                  keyboardType: TextInputType.phone,
                ),

                const SizedBox(height: 20),

                _buildInput(
                  label: 'Alamat',
                  controller: _addressController,
                  maxLines: 2,
                ),

                const SizedBox(height: 20),

                _buildInput(
                  label: 'Password',
                  controller: _passwordController,
                  password: true,
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Password wajib diisi.';
                    }
                    if (value.length < 8) {
                      return 'Password minimal 8 karakter.';
                    }
                    return null;
                  },
                ),

                const SizedBox(height: 20),

                _buildInput(
                  label: 'Konfirmasi Password',
                  controller: _confirmationController,
                  confirmation: true,
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Konfirmasi password wajib diisi.';
                    }
                    if (value != _passwordController.text) {
                      return 'Konfirmasi password tidak cocok.';
                    }
                    return null;
                  },
                ),

                const SizedBox(height: 30),

                SizedBox(
                  height: 66,
                  child: ElevatedButton(
                    onPressed: _isLoading ? null : _register,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: _accentGreen,
                      foregroundColor: Colors.white,
                      disabledBackgroundColor: _accentGreen.withValues(
                        alpha: 0.6,
                      ),
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(40),
                      ),
                    ),
                    child: _isLoading
                        ? const SizedBox(
                            height: 24,
                            width: 24,
                            child: CircularProgressIndicator(
                              color: Colors.white,
                              strokeWidth: 2.5,
                            ),
                          )
                        : const Text(
                            'Daftar Sekarang',
                            style: TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                  ),
                ),

                const SizedBox(height: 20),

                Text(
                  'Dengan mendaftar, akun Kurir akan menunggu proses verifikasi dan persetujuan admin.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: _secondaryText,
                    fontSize: 12,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
