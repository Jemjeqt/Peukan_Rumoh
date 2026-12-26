import 'package:material_ui/material_ui.dart';

import '../config/api_config.dart';
import '../services/api_service.dart';
import 'delivery_detail_page.dart';
import 'returns_page.dart';

class NotificationsPage extends StatefulWidget {
  const NotificationsPage({super.key});

  @override
  State<NotificationsPage> createState() => _NotificationsPageState();
}

class _NotificationsPageState extends State<NotificationsPage> {
  final ApiService _api = ApiService();

  List<dynamic> _notifications = [];
  bool _isLoading = true;
  String? _error;
  int _unreadCount = 0;

  bool get _isDark => Theme.of(context).brightness == Brightness.dark;

  Color get _background => Theme.of(context).scaffoldBackgroundColor;

  Color get _textColor => Theme.of(context).colorScheme.onSurface;

  Color get _secondaryText => Theme.of(context).colorScheme.onSurfaceVariant;

  Color get _primary => Theme.of(context).colorScheme.primary;

  Color get _border => Theme.of(context).dividerColor;

  Color get _readBackground =>
      _isDark ? const Color(0xFF303936) : const Color(0xFFECEFED);

  Color get _unreadBackground =>
      _isDark ? const Color(0xFF24443D) : const Color(0xFFE3F1EC);

  @override
  void initState() {
    super.initState();
    _loadNotifications();
  }

  Future<void> _loadNotifications() async {
    try {
      final response = await _api.request(ApiConfig.notifications);
      final result = response['data'];

      if (!mounted) return;

      setState(() {
        _notifications = result is Map ? result['data'] ?? [] : result ?? [];
        _unreadCount = response['unread_count'] ?? 0;
        _isLoading = false;
        _error = null;
      });
    } catch (e) {
      if (!mounted) return;

      setState(() {
        _error = e.toString();
        _isLoading = false;
      });
    }
  }

  Future<void> _markAsRead(dynamic id) async {
    try {
      await _api.request('${ApiConfig.notifications}/$id/read', method: 'POST');

      await _loadNotifications();
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal memperbarui notifikasi: $e')),
      );
    }
  }

  Future<void> _markAllAsRead() async {
    try {
      await _api.request(ApiConfig.notificationReadAll, method: 'POST');

      await _loadNotifications();
    } catch (e) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal memperbarui notifikasi: $e')),
      );
    }
  }

  Future<void> _openNotification(dynamic notification) async {
    final id = notification['id'];
    final target = notification['target'];

    if (notification['is_read'] != true) {
      await _markAsRead(id);
    }

    if (!mounted || target is! Map) return;

    final targetId = target['id'];
    if (targetId == null) return;

    if (target['type'] == 'delivery') {
      final parsedId = int.tryParse(targetId.toString());

      if (parsedId == null) return;

      await Navigator.push(
        context,
        MaterialPageRoute(
          builder: (_) => DeliveryDetailPage(orderId: parsedId),
        ),
      );
    } else if (target['type'] == 'return') {
      await Navigator.push(
        context,
        MaterialPageRoute(
          builder: (_) => ReturnDetailPage(returnId: targetId.toString()),
        ),
      );
    }

    if (mounted) {
      _loadNotifications();
    }
  }

  String _formatTime(dynamic value) {
    if (value == null) return '';

    final date = DateTime.tryParse(value.toString())?.toLocal();
    if (date == null) return '';

    return '${date.day}/${date.month}/${date.year} '
        '${date.hour.toString().padLeft(2, '0')}:'
        '${date.minute.toString().padLeft(2, '0')}';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _background,
      appBar: AppBar(
        backgroundColor: _background,
        elevation: 0,
        foregroundColor: _textColor,
        title: const Text(
          'Notifikasi',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        actions: [
          if (_unreadCount > 0)
            TextButton(
              onPressed: _markAllAsRead,
              child: Text(
                'Baca semua',
                style: TextStyle(color: _primary, fontWeight: FontWeight.w600),
              ),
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
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              'Gagal memuat notifikasi',
              style: TextStyle(color: _textColor, fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 12),
            ElevatedButton(
              onPressed: () {
                setState(() => _isLoading = true);
                _loadNotifications();
              },
              child: const Text('Coba Lagi'),
            ),
          ],
        ),
      );
    }

    if (_notifications.isEmpty) {
      return RefreshIndicator(
        onRefresh: _loadNotifications,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          children: [
            const SizedBox(height: 150),
            Icon(Icons.notifications_none, size: 64, color: _secondaryText),
            const SizedBox(height: 16),
            Center(
              child: Text(
                'Belum ada notifikasi',
                style: TextStyle(
                  fontWeight: FontWeight.w600,
                  color: _textColor,
                ),
              ),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _loadNotifications,
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        itemCount: _notifications.length,
        separatorBuilder: (_, _) =>
            Divider(height: 1, indent: 76, color: _border),
        itemBuilder: (context, index) {
          final notification = _notifications[index];
          final isRead = notification['is_read'] == true;

          return ListTile(
            onTap: () => _openNotification(notification),
            contentPadding: const EdgeInsets.symmetric(
              horizontal: 20,
              vertical: 10,
            ),
            leading: CircleAvatar(
              backgroundColor: isRead ? _readBackground : _unreadBackground,
              child: Icon(
                Icons.notifications_active_outlined,
                color: isRead ? _secondaryText : _primary,
              ),
            ),
            title: Text(
              notification['title']?.toString() ?? 'Notifikasi',
              style: TextStyle(
                fontWeight: isRead ? FontWeight.normal : FontWeight.bold,
                color: _textColor,
              ),
            ),
            subtitle: Padding(
              padding: const EdgeInsets.only(top: 5),
              child: Text(
                notification['message']?.toString() ?? '',
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(color: _secondaryText),
              ),
            ),
            trailing: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  _formatTime(notification['created_at']),
                  style: TextStyle(fontSize: 10, color: _secondaryText),
                ),
                if (!isRead)
                  Padding(
                    padding: const EdgeInsets.only(top: 7),
                    child: CircleAvatar(radius: 4, backgroundColor: _primary),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}
