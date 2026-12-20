class PesanChat {
  final int id;
  final String body;
  final bool mine;
  final bool isRead;
  final DateTime? createdAt;

  const PesanChat({
    required this.id,
    required this.body,
    required this.mine,
    required this.isRead,
    this.createdAt,
  });

  factory PesanChat.fromJson(Map<String, dynamic> json) => PesanChat(
    id: json['id'] as int,
    body: (json['body'] as String?) ?? '',
    mine: json['mine'] == true,
    isRead: json['is_read'] == true,
    createdAt: DateTime.tryParse('${json['created_at']}'),
  );
}

class Percakapan {
  final int partnerId;
  final String partnerName;
  final PesanChat terakhir;
  final int unreadCount;

  const Percakapan({
    required this.partnerId,
    required this.partnerName,
    required this.terakhir,
    required this.unreadCount,
  });

  String get inisial {
    final kata = partnerName.trim().split(RegExp(r'\s+'));
    final huruf = kata.take(2).map((k) => k.isEmpty ? '' : k[0]).join();
    return huruf.toUpperCase();
  }

  factory Percakapan.fromJson(Map<String, dynamic> json) {
    final partner = json['partner'] as Map<String, dynamic>;
    return Percakapan(
      partnerId: partner['id'] as int,
      partnerName: (partner['name'] as String?) ?? '',
      terakhir: PesanChat.fromJson(
        json['last_message'] as Map<String, dynamic>,
      ),
      unreadCount: (json['unread_count'] as num).toInt(),
    );
  }
}

class DaftarPercakapan {
  final int unreadCount;
  final List<Percakapan> items;

  const DaftarPercakapan({required this.unreadCount, required this.items});

  factory DaftarPercakapan.fromJson(Map<String, dynamic> body) =>
      DaftarPercakapan(
        unreadCount: (body['unread_count'] as num).toInt(),
        items: [
          for (final p in body['data'] as List)
            Percakapan.fromJson(p as Map<String, dynamic>),
        ],
      );
}

class KonteksPesanan {
  final int id;
  final String status;
  final int itemCount;

  const KonteksPesanan({
    required this.id,
    required this.status,
    required this.itemCount,
  });
}

class RiwayatChat {
  final String partnerName;
  final KonteksPesanan? pesanan;
  final List<PesanChat> pesan;

  const RiwayatChat({
    required this.partnerName,
    required this.pesanan,
    required this.pesan,
  });

  factory RiwayatChat.fromJson(Map<String, dynamic> body) {
    final order = body['order'];
    return RiwayatChat(
      partnerName: (body['partner'] as Map<String, dynamic>)['name'] as String,
      pesanan: order is Map
          ? KonteksPesanan(
              id: order['id'] as int,
              status: order['status'] as String,
              itemCount: (order['item_count'] as num).toInt(),
            )
          : null,
      pesan: [
        for (final p in body['data'] as List)
          PesanChat.fromJson(p as Map<String, dynamic>),
      ],
    );
  }
}
