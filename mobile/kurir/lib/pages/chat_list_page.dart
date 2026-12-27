import 'package:material_ui/material_ui.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';
import 'chat_detail_page.dart';

class ChatListPage extends StatefulWidget {
  const ChatListPage({super.key});

  @override
  State<ChatListPage> createState() => _ChatListPageState();
}

class _ChatListPageState extends State<ChatListPage> {
  final ApiService _api = ApiService();

  List<dynamic> _chats = [];
  bool _isLoading = true;
  String? _error;

  bool get _isDark => Theme.of(context).brightness == Brightness.dark;

  Color get _background => Theme.of(context).scaffoldBackgroundColor;

  Color get _textColor => Theme.of(context).colorScheme.onSurface;

  Color get _secondaryText => Theme.of(context).colorScheme.onSurfaceVariant;

  Color get _primary => Theme.of(context).colorScheme.primary;

  Color get _border => Theme.of(context).dividerColor;

  Color get _paleGreen =>
      _isDark ? const Color(0xFF24443D) : const Color(0xFFE3F1EC);

  @override
  void initState() {
    super.initState();
    _loadChats();
  }

  Future<void> _loadChats() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final response = await _api.request(ApiConfig.chats);

      if (!mounted) return;

      setState(() {
        _chats = response['data'] ?? [];
        _isLoading = false;
      });
    } catch (e) {
      if (!mounted) return;

      setState(() {
        _error = e.toString();
        _isLoading = false;
      });
    }
  }

  String _formatTime(dynamic value) {
    if (value == null) return '';

    final date = DateTime.tryParse(value.toString())?.toLocal();
    if (date == null) return '';

    final now = DateTime.now();

    if (date.year == now.year &&
        date.month == now.month &&
        date.day == now.day) {
      return '${date.hour.toString().padLeft(2, '0')}:'
          '${date.minute.toString().padLeft(2, '0')}';
    }

    return '${date.day}/${date.month}/${date.year}';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _background,
      appBar: AppBar(
        title: Text(
          'Pesan',
          style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
        ),
        backgroundColor: _background,
        elevation: 0,
        foregroundColor: _textColor,
        actions: [
          IconButton(
            onPressed: _loadChats,
            icon: const Icon(Icons.refresh),
            tooltip: 'Muat ulang pesan',
          ),
        ],
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return Center(child: CircularProgressIndicator(color: _primary));
    }

    if (_error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                Icons.error_outline,
                size: 48,
                color: Colors.redAccent,
              ),
              const SizedBox(height: 12),
              Text(
                'Gagal memuat pesan',
                style: TextStyle(
                  color: _textColor,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                _error!,
                textAlign: TextAlign.center,
                style: TextStyle(color: _secondaryText),
              ),
              const SizedBox(height: 16),
              ElevatedButton(
                onPressed: _loadChats,
                child: const Text('Coba Lagi'),
              ),
            ],
          ),
        ),
      );
    }

    if (_chats.isEmpty) {
      return RefreshIndicator(
        onRefresh: _loadChats,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          children: [
            const SizedBox(height: 150),
            Icon(Icons.chat_bubble_outline, size: 64, color: _secondaryText),
            const SizedBox(height: 16),
            Center(
              child: Text(
                'Belum ada percakapan',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w600,
                  color: _textColor,
                ),
              ),
            ),
            const SizedBox(height: 8),
            Center(
              child: Text(
                'Percakapan akan muncul di sini.',
                style: TextStyle(color: _secondaryText),
              ),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _loadChats,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        itemCount: _chats.length,
        separatorBuilder: (_, _) =>
            Divider(height: 1, indent: 76, color: _border),
        itemBuilder: (context, index) {
          final chat = _chats[index];
          final partner = chat['partner'] ?? {};
          final message = chat['last_message'] ?? {};
          final unread = chat['unread_count'] ?? 0;

          final partnerId = partner['id'];
          final partnerName = partner['name']?.toString() ?? 'Pengguna';

          return ListTile(
            contentPadding: const EdgeInsets.symmetric(
              horizontal: 20,
              vertical: 8,
            ),
            leading: CircleAvatar(
              radius: 25,
              backgroundColor: _paleGreen,
              child: Text(
                partnerName.isNotEmpty ? partnerName[0].toUpperCase() : '?',
                style: TextStyle(color: _primary, fontWeight: FontWeight.bold),
              ),
            ),
            title: Text(
              partnerName,
              style: TextStyle(fontWeight: FontWeight.w600, color: _textColor),
            ),
            subtitle: Text(
              message['body']?.toString() ?? 'Mulai percakapan',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: unread > 0 ? _textColor : _secondaryText,
                fontWeight: unread > 0 ? FontWeight.w600 : FontWeight.normal,
              ),
            ),
            trailing: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  _formatTime(message['created_at']),
                  style: TextStyle(fontSize: 11, color: _secondaryText),
                ),
                const SizedBox(height: 6),
                if (unread > 0)
                  CircleAvatar(
                    radius: 10,
                    backgroundColor: _primary,
                    child: Text(
                      '$unread',
                      style: const TextStyle(fontSize: 10, color: Colors.white),
                    ),
                  ),
              ],
            ),
            onTap: () async {
              if (partnerId == null) return;

              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => ChatDetailPage(
                    partnerId: partnerId,
                    partnerName: partnerName,
                  ),
                ),
              );

              if (!mounted) return;
              _loadChats();
            },
          );
        },
      ),
    );
  }
}
