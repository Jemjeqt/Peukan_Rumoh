@php
    $ubah = isset($product);
    $minimal = config('pemantauan.deskripsi_minimal');
@endphp
@if ($ubah && $product->rejection_reason)
    <div class="gap"></div>
    <div class="flash bad">Produk ditahan: {{ $product->rejection_reason }}. Perbaiki lalu simpan.</div>
@endif
<form method="POST" action="{{ $ubah ? route('pedagang.products.update', $product) : route('pedagang.products.store') }}" enctype="multipart/form-data" class="duo flip">
    @csrf
    @if ($ubah)
        @method('PUT')
        <input type="hidden" name="stock_awal" value="{{ $product->stock }}">
    @endif
    <div>
        <img id="pratinjau" class="arch" alt="Pratinjau foto produk" src="{{ $ubah ? $product->image_url : '' }}" @style(['display:none' => !($ubah && $product->image_url)])>
        <div class="field">
            <label for="image">Foto produk</label>
            <div class="drop">
                <span>JPG, PNG, atau GIF, maksimal 10 MB</span>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif">
            </div>
            @error('image') <div class="hint err">{{ $message }}</div> @enderror
        </div>
        <h2 class="h2">Syarat tampil di katalog</h2>
        <ul class="sub">
            <li>Ada foto</li>
            <li>Harga lebih dari 0</li>
            <li>Deskripsi minimal {{ $minimal }} karakter</li>
            <li>Tanpa kata terlarang</li>
        </ul>
    </div>
    <div>
        <div class="field">
            <label for="name">Nama produk</label>
            <input @class(['input', 'err' => $errors->has('name')]) id="name" name="name" value="{{ old('name', $product->name ?? '') }}" required>
            @error('name') <div class="hint err">{{ $message }}</div> @enderror
        </div>
        <div class="field">
            <label for="description">Deskripsi</label>
            <textarea @class(['input', 'err' => $errors->has('description')]) id="description" name="description" required>{{ old('description', $product->description ?? '') }}</textarea>
            <div class="hint">Minimal {{ $minimal }} karakter. Kurang dari itu, produk ditahan otomatis.</div>
            @error('description') <div class="hint err">{{ $message }}</div> @enderror
        </div>
        <div class="row3">
            <div class="field">
                <label for="price">Harga (Rp)</label>
                <input @class(['input', 'err' => $errors->has('price')]) type="number" id="price" name="price" min="0" step="any" value="{{ old('price', $ubah ? (float) $product->price : '') }}" required>
                @error('price') <div class="hint err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="stock">Stok</label>
                <input @class(['input', 'err' => $errors->has('stock')]) type="number" id="stock" name="stock" min="0" value="{{ old('stock', $product->stock ?? '') }}" required>
                @error('stock') <div class="hint err">{{ $message }}</div> @enderror
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <select @class(['input', 'err' => $errors->has('category')]) id="category" name="category" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected(old('category', $product->category ?? '') === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                @error('category') <div class="hint err">{{ $message }}</div> @enderror
            </div>
        </div>
        <input type="hidden" name="is_active" value="0">
        <label class="check">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $ubah ? ($product->rejection_reason ? true : $product->is_active) : true))>
            Tampilkan di katalog
        </label>
        <div class="btns">
            <button type="submit" class="btn">{{ $ubah ? 'Simpan perubahan' : 'Simpan produk' }}</button>
            <a href="{{ route('pedagang.products.index') }}" class="btn btn-ghost">Batal</a>
        </div>
    </div>
</form>
<script>
    document.getElementById('image').addEventListener('change', function () {
        const gambar = document.getElementById('pratinjau');
        if (this.files[0]) {
            gambar.src = URL.createObjectURL(this.files[0]);
            gambar.style.display = '';
        }
    });
</script>
