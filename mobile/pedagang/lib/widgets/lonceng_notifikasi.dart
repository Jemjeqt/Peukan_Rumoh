import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:material_ui/material_ui.dart';

import '../cubits/notifikasi_cubit.dart';
import '../cubits/notifikasi_state.dart';
import '../pages/notifikasi_page.dart';
import 'page_header.dart';

/// Lonceng di header; titiknya menyala selama ada notifikasi belum dibaca.
class LoncengNotifikasi extends StatelessWidget {
  const LoncengNotifikasi({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<NotifikasiCubit, NotifikasiState>(
      buildWhen: (a, b) => a.unreadCount != b.unreadCount,
      builder: (context, state) => AksiBulat(
        icon: Icons.notifications_none_rounded,
        tooltip: 'Notifikasi',
        showDot: state.unreadCount > 0,
        onPressed: () => Navigator.of(context)
            .push(MaterialPageRoute(builder: (_) => const NotifikasiPage())),
      ),
    );
  }
}
