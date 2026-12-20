enum TujuanNotifikasi { order, retur }

class Notifikasi {
  final String id;
  final String title;
  final String message;
  final bool isRead;
  final DateTime? createdAt;
  final TujuanNotifikasi? targetType;
  final int? targetId;

  const Notifikasi({
    required this.id,
    required this.title,
    required this.message,
    required this.isRead,
    this.createdAt,
    this.targetType,
    this.targetId,
  });

  Notifikasi sudahDibaca() => Notifikasi(
    id: id,
    title: title,
    message: message,
    isRead: true,
    createdAt: createdAt,
    targetType: targetType,
    targetId: targetId,
  );

  factory Notifikasi.fromJson(Map<String, dynamic> json) {
    final target = json['target'];
    return Notifikasi(
      id: json['id'] as String,
      title: (json['title'] as String?) ?? '',
      message: (json['message'] as String?) ?? '',
      isRead: json['is_read'] == true,
      createdAt: DateTime.tryParse('${json['created_at']}'),
      targetType: target is Map
          ? (target['type'] == 'order'
                ? TujuanNotifikasi.order
                : TujuanNotifikasi.retur)
          : null,
      targetId: target is Map ? target['id'] as int : null,
    );
  }
}

/// Isi satu respons GET /pedagang/notifications.
class HalamanNotifikasi {
  final int unreadCount;
  final List<Notifikasi> items;
  final int page;
  final int lastPage;

  const HalamanNotifikasi({
    required this.unreadCount,
    required this.items,
    required this.page,
    required this.lastPage,
  });

  factory HalamanNotifikasi.fromJson(Map<String, dynamic> body) {
    final data = body['data'] as Map<String, dynamic>;
    return HalamanNotifikasi(
      unreadCount: (body['unread_count'] as num).toInt(),
      items: [
        for (final n in data['data'] as List)
          Notifikasi.fromJson(n as Map<String, dynamic>),
      ],
      page: data['current_page'] as int,
      lastPage: data['last_page'] as int,
    );
  }
}
