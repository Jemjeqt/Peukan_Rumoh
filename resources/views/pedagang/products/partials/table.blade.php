<table class="table">
    <thead>
        <tr><th>Produk</th><th>Harga</th><th>Stok</th><th>Status</th><th><span class="sr">Aksi</span></th></tr>
    </thead>
    <tbody>
        @foreach ($products as $product)
            <tr>
                <td>
                    <div class="cell">
                        <x-foto :produk="$product" class="thumb" />
                        <div>
                            <b>{{ $product->name }}</b>
                            <span>{{ $product->category }}</span>
                            @if ($product->rejection_reason)
                                <span class="hint err">Ditahan sistem: {{ $product->rejection_reason }}</span>
                            @endif
                        </div>
                    </div>
                </td>
                <td><b><x-rupiah :nilai="$product->price" /></b></td>
                <td>{{ $product->stock }}</td>
                <td>
                    @if (!$product->is_active)
                        <span class="chip {{ $product->rejection_reason ? 'bad' : '' }}">{{ $product->rejection_reason ? 'Ditahan' : 'Nonaktif' }}</span>
                    @elseif ($product->stock <= 0)
                        <span class="chip bad">Habis</span>
                    @elseif ($product->stock <= 5)
                        <span class="chip warn">Stok menipis</span>
                    @else
                        <span class="chip ok">Aktif</span>
                    @endif
                </td>
                <td>
                    <div class="actions">
                        <a href="{{ route('pedagang.products.show', $product) }}" class="btn btn-ghost btn-sm">Detail</a>
                        <a href="{{ route('pedagang.products.edit', $product) }}" class="btn btn-ghost btn-sm">Ubah</a>
                        <form action="{{ route('pedagang.products.destroy', $product) }}" method="POST" class="inline"
                            onsubmit="return confirm({{ Js::from('Hapus produk ' . $product->name . '? Tindakan ini tidak bisa dibatalkan.') }})">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
