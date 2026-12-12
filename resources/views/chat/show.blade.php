@extends(auth()->user()->isPembeli() ? 'layouts.app' : 'layouts.dashboard')

@section('title', 'Chat dengan ' . $partner->name)
@section('page_title', 'Pesan')

@section('content')
    @if (auth()->user()->isPembeli())
        <h1 class="h1">Pesan</h1>
    @endif
    <div class="gap"></div>
    <div class="talk">
        @include('chat.partials.daftar')
        <div class="room">
            <div class="head-row">
                <div><b>{{ $partner->name }}</b><div class="sub">{{ $partner->role }}</div></div>
                <a href="{{ route('chat.index') }}" class="btn btn-ghost btn-sm">Semua pesan</a>
            </div>
            <div class="gap"></div>

            @if (isset($relatedOrder) && $relatedOrder)
                @php
                    $tujuan = match (true) {
                        $relatedOrder->user_id === auth()->id() => route('pembeli.orders.show', $relatedOrder),
                        auth()->user()->isPedagang() && $relatedOrder->wasPaid() => route('pedagang.orders.show', $relatedOrder),
                        default => null,
                    };
                @endphp
                <div class="chip-card">
                    <span><b>Pesanan #{{ $relatedOrder->id }}</b>, {{ $relatedOrder->status_label }}, <x-rupiah :nilai="$relatedOrder->total" /></span>
                    @if ($tujuan)
                        <a href="{{ $tujuan }}">Lihat</a>
                    @endif
                    <a href="{{ route('chat.show', $partner) }}?clear_ctx=1" aria-label="Tutup konteks">×</a>
                </div>
            @elseif (isset($product) && $product)
                <div class="chip-card">
                    <x-foto :produk="$product" class="thumb" />
                    <span><b>{{ $product->name }}</b>, <x-rupiah :nilai="$product->price" /></span>
                    @if (auth()->user()->isPembeli() && $product->isSellable())
                        <a href="{{ route('shop.show', $product) }}">Lihat</a>
                    @endif
                    <a href="{{ route('chat.show', $partner) }}?clear_ctx=1" aria-label="Tutup konteks">×</a>
                </div>
            @endif

            <div class="msgs" id="chat-messages" aria-live="polite">
                @php($tanggalTerakhir = null)
                @foreach ($messages as $msg)
                    @if ($msg->created_at->toDateString() !== $tanggalTerakhir)
                        <div class="sub day">{{ $msg->created_at->isSameDay(now()) ? 'Hari ini' : $msg->created_at->translatedFormat('d M Y') }}</div>
                        @php($tanggalTerakhir = $msg->created_at->toDateString())
                    @endif
                    <div @class(['bubble', 'me' => $msg->sender_id === auth()->id()]) data-id="{{ $msg->id }}">{{ $msg->body }}<small>{{ $msg->created_at->format('H:i') }}</small></div>
                @endforeach
            </div>

            <form class="send" id="chat-form">
                @csrf
                <label for="message-input" class="sr">Tulis pesan</label>
                <textarea class="input" id="message-input" placeholder="Tulis pesan" rows="1" maxlength="2000" required></textarea>
                <button type="submit" class="btn" id="btn-send">Kirim</button>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
    {{-- Laravel Echo + Pusher-js (used as Reverb transport) --}}
    <script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
    <script>
        (function() {
            const ME = {{ auth()->id() }};
            const PARTNER_ID = {{ $partner->id }};
            const SEND_URL = '{{ route('chat.send', $partner) }}';
            const POLL_URL = '{{ route('chat.messages', $partner) }}';
            const PRODUCT_ID = {{ isset($product) && $product ? $product->id : 'null' }};
            const TOKEN = document.querySelector('meta[name="csrf-token"]').content;

            // Track last seen message ID for polling deduplication
            let lastMessageId = {{ $messages->isNotEmpty() ? $messages->last()->id : 0 }};
            let pollingTimer = null;

            // --- DOM refs ---
            const messagesEl = document.getElementById('chat-messages');
            const formEl = document.getElementById('chat-form');
            const inputEl = document.getElementById('message-input');
            const btnSend = document.getElementById('btn-send');

            // --- Helpers ---
            function scrollBottom() {
                messagesEl.scrollTop = messagesEl.scrollHeight;
            }

            function formatTime(iso) {
                return new Date(iso).toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }

            /** Append a bubble only if not already in DOM (dedup by id). */
            function appendBubble(id, body, mine, createdAt) {
                if (id && messagesEl.querySelector('[data-id="' + id + '"]')) return;
                const bubble = document.createElement('div');
                bubble.className = 'bubble' + (mine ? ' me' : '');
                if (id) bubble.dataset.id = id;
                bubble.textContent = body;
                const time = document.createElement('small');
                time.textContent = formatTime(createdAt);
                bubble.appendChild(time);
                messagesEl.appendChild(bubble);
            }

            /** Update navbar unread badge without page reload. */
            function updateBadge() {
                fetch('/chat/unread', {
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': TOKEN
                        }
                    })
                    .then(r => r.json())
                    .then(data => {
                        const badge = document.getElementById('chat-badge');
                        if (!badge) return;
                        badge.textContent = data.count;
                        badge.style.display = data.count > 0 ? '' : 'none';
                    })
                    .catch(() => {});
            }

            // --- Polling fallback (used when WebSocket is unavailable) ---
            function startPolling() {
                if (pollingTimer) return;
                pollingTimer = setInterval(function() {
                    fetch(POLL_URL + '?after=' + lastMessageId, {
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': TOKEN
                            }
                        })
                        .then(r => r.json())
                        .then(data => {
                            (data.messages || []).forEach(function(msg) {
                                appendBubble(msg.id, msg.body, msg.mine, msg.created_at);
                                if (msg.id > lastMessageId) lastMessageId = msg.id;
                                if (!msg.mine) updateBadge();
                            });
                            if (data.messages && data.messages.length > 0) scrollBottom();
                        })
                        .catch(() => {});
                }, 5000);
            }

            function stopPolling() {
                if (pollingTimer) {
                    clearInterval(pollingTimer);
                    pollingTimer = null;
                }
            }

            // --- WebSocket via Reverb (Pusher transport) ---
            const reverbKey = @json(config('broadcasting.connections.reverb.key'));
            const pusher = reverbKey && window.Pusher ? new Pusher(reverbKey, {
                wsHost: '{{ config('broadcasting.connections.reverb.options.host') ?? 'localhost' }}',
                wsPort: {{ config('broadcasting.connections.reverb.options.port') }},
                forceTLS: false,
                enabledTransports: ['ws'],
                cluster: 'mt1',
                channelAuthorization: {
                    endpoint: '/broadcasting/auth',
                    headers: {
                        'X-CSRF-TOKEN': TOKEN
                    },
                },
            }) : null;

            if (!pusher) {
                startPolling();
            } else {
                // Fallback to polling when WebSocket is unavailable
                pusher.connection.bind('state_change', function(states) {
                    if (states.current === 'failed' || states.current === 'unavailable') {
                        startPolling();
                    } else if (states.current === 'connected') {
                        stopPolling();
                    }
                });

                const channel = pusher.subscribe('private-chat.' + ME);

                channel.bind('message.sent', function(data) {
                    // Only handle messages from partner (sender broadcasts to own channel too, but
                    // those are handled optimistically on submit; just handle partner's messages here)
                    if (parseInt(data.sender_id) !== PARTNER_ID) return;
                    appendBubble(data.id, data.body, false, data.created_at);
                    if (data.id > lastMessageId) lastMessageId = data.id;
                    scrollBottom();
                    updateBadge();
                });
            }

            // --- Scroll to bottom on load ---
            scrollBottom();

            // --- Auto-resize textarea ---
            inputEl.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 80) + 'px';
            });

            // --- Send on Enter (Shift+Enter = newline) ---
            inputEl.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    formEl.dispatchEvent(new Event('submit'));
                }
            });

            // --- Submit ---
            formEl.addEventListener('submit', function(e) {
                e.preventDefault();
                const body = inputEl.value.trim();
                if (!body) return;

                btnSend.disabled = true;
                const socketId = pusher?.connection.socket_id || '';

                fetch(SEND_URL, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': TOKEN,
                            'Accept': 'application/json',
                            'X-Socket-ID': socketId,
                        },
                        body: JSON.stringify({
                            body,
                            product_id: PRODUCT_ID
                        }),
                    })
                    .then(r => {
                        if (!r.ok) throw new Error();
                        return r.json();
                    })
                    .then(msg => {
                        appendBubble(msg.id, msg.body, true, msg.created_at);
                        if (msg.id > lastMessageId) lastMessageId = msg.id;
                        inputEl.value = '';
                        inputEl.style.height = 'auto';
                        scrollBottom();
                    })
                    .catch(() => alert('Gagal mengirim pesan. Coba lagi.'))
                    .finally(() => {
                        btnSend.disabled = false;
                    });
            });
        })();
    </script>
@endsection
