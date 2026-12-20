import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/auth_cubit.dart';
import '../cubits/theme_cubit.dart';
import 'ubah_password_page.dart';

/// Lembar pengaturan dari bawah: tampilan, keamanan, dan keluar. Keluar
/// menutup halaman Profil lebih dulu supaya layar login tidak tertimpa.
Future<void> showPengaturan(BuildContext context) {
  final navigator = Navigator.of(context);
  final auth = context.read<AuthCubit>();

  return showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    builder: (sheetContext) => SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(24, 0, 24, 16),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Pengaturan',
              style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            BlocBuilder<ThemeCubit, ThemeMode>(
              builder: (context, mode) => SwitchListTile(
                contentPadding: EdgeInsets.zero,
                secondary: const Icon(Icons.dark_mode_outlined),
                title: const Text(
                  'Mode gelap',
                  style: TextStyle(fontWeight: FontWeight.w700),
                ),
                value: mode == ThemeMode.dark,
                onChanged: (_) => context.read<ThemeCubit>().toggleTheme(),
              ),
            ),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.lock_outline),
              title: const Text(
                'Ubah password',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
              trailing: const Icon(Icons.chevron_right),
              onTap: () {
                Navigator.of(sheetContext).pop();
                navigator.push(
                  MaterialPageRoute(builder: (_) => const UbahPasswordPage()),
                );
              },
            ),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: Icon(
                Icons.logout,
                color: Theme.of(sheetContext).colorScheme.error,
              ),
              title: Text(
                'Keluar',
                style: TextStyle(
                  fontWeight: FontWeight.w700,
                  color: Theme.of(sheetContext).colorScheme.error,
                ),
              ),
              onTap: () async {
                final ya = await showDialog<bool>(
                  context: sheetContext,
                  builder: (dialogContext) => AlertDialog(
                    title: const Text('Keluar dari akun?'),
                    content: const Text(
                      'Anda perlu masuk lagi untuk memakai aplikasi.',
                    ),
                    actions: [
                      TextButton(
                        onPressed: () => Navigator.of(dialogContext).pop(false),
                        child: const Text('Batal'),
                      ),
                      TextButton(
                        onPressed: () => Navigator.of(dialogContext).pop(true),
                        child: const Text('Keluar'),
                      ),
                    ],
                  ),
                );
                if (ya != true) return;
                if (sheetContext.mounted) Navigator.of(sheetContext).pop();
                navigator.pop();
                auth.logout();
              },
            ),
          ],
        ),
      ),
    ),
  );
}
