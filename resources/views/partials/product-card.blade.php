@php($promo = $product->activePromo())
<article class="card product">
    <a href="{{ route('menu.show', $product) }}" class="thumb">
        @if ($product->image_url)<img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        @else<span class="ph">{{ mb_substr($product->name, 0, 1) }}</span>@endif
        @if ($promo)<span class="ribbon">{{ $promo->type === 'bundle' ? $promo->label() : 'DISKON ' . $promo->label() }}</span>@endif
    </a>
    <div class="body">
        @if ($product->category)<div class="cat">{{ $product->category->name }}</div>@endif
        <h3><a href="{{ route('menu.show', $product) }}">{{ $product->name }}</a></h3>
        <div class="between mt" style="margin-top:8px">
            <span class="price">
                @if ($promo && $promo->type === 'percent')<s>@rp($product->price)</s>@rp($product->price * (1 - $promo->value / 100))@else @rp($product->price)@endif
            </span>
            @if ($product->stock < 1)<span class="stock-out">Habis</span>
            @elseif ($product->stock <= 5)<span class="stock-low">Sisa {{ $product->stock }}</span>@endif
        </div>
        @if ($product->stock > 0)
            @auth
                @if (auth()->user()->role === 'customer')
                    <form method="POST" action="{{ route('cart.add', $product) }}" class="mt" style="margin-top:12px">
                        @csrf<input type="hidden" name="quantity" value="1">
                        <button class="btn sm block">Tambah</button>
                    </form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn sm ghost block" style="margin-top:12px">Login untuk memesan</a>
            @endauth
        @endif
    </div>
</article>
