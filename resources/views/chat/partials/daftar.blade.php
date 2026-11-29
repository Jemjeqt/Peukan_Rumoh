<div class="people">
    @forelse ($conversations as $conv)
        <a href="{{ route('chat.show', $conv->partner) }}" @class(['on' => isset($partner) && $partner->id === $conv->partner->id])>
            <span class="avatar">{{ mb_strtoupper(mb_substr($conv->partner->name, 0, 2)) }}</span>
            <div>
                <b>{{ $conv->partner->name }} · {{ $conv->partner->role }}</b>
                <span>
                    @if ($conv->lastMessage)
                        {{ $conv->lastMessage->sender_id === auth()->id() ? 'Kamu: ' : '' }}{{ Str::limit($conv->lastMessage->body, 40) }}
                    @endif
                </span>
            </div>
            @if ($conv->unreadCount > 0)
                <span class="count">{{ $conv->unreadCount }}</span>
            @endif
        </a>
    @empty
        <p class="sub">Belum ada percakapan.</p>
    @endforelse
</div>
