@if (session('status'))<div class="flash ok">{{ session('status') }}</div>@endif
@if (session('error'))<div class="flash err">{{ session('error') }}</div>@endif
@if (session('payment_error'))<div class="flash err">{{ session('payment_error') }}</div>@endif
@if ($errors->has('cart') || $errors->has('status') || $errors->has('qty'))
    <div class="flash err">{{ $errors->first('cart') ?: ($errors->first('status') ?: $errors->first('qty')) }}</div>
@endif
