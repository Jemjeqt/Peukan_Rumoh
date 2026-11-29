@props(['order'])
<div class="kv"><span>Subtotal produk</span><b><x-rupiah :nilai="$order->total - $order->shipping_cost" /></b></div>
<div class="kv"><span>Ongkos kirim</span><b><x-rupiah :nilai="$order->shipping_cost" /></b></div>
<div class="kv total"><span>Total</span><x-rupiah :nilai="$order->total" /></div>
