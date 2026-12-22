@php($pwId = $id ?? 'password')
<div class="pw-field">
    <input type="password" id="{{ $pwId }}" name="{{ $name ?? $pwId }}" autocomplete="{{ $autocomplete ?? 'current-password' }}" @if ($required ?? true) required @endif>
    <button type="button" class="pw-toggle" aria-label="Tampilkan password" aria-pressed="false"
        onclick="var i=document.getElementById('{{ $pwId }}');var s=i.type==='password';i.type=s?'text':'password';this.setAttribute('aria-pressed',s?'true':'false');this.setAttribute('aria-label',s?'Sembunyikan password':'Tampilkan password');this.querySelector('.ic-show').style.display=s?'none':'';this.querySelector('.ic-hide').style.display=s?'':'none';">
        <span class="ic-show"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></span>
        <span class="ic-hide" style="display:none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a19.77 19.77 0 0 1 5.06-5.94M9.9 4.24A10.9 10.9 0 0 1 12 4c7 0 11 7 11 7a19.86 19.86 0 0 1-3.17 4.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg></span>
    </button>
</div>
