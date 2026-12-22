{{-- Konfirmasi logout (UC-AU-02): pop-up "Apakah ingin keluar sekarang?" --}}
<div class="modal" id="logoutModal" role="dialog" aria-modal="true" aria-labelledby="logoutTitle">
    <div class="box">
        <h3 id="logoutTitle">Konfirmasi Keluar</h3>
        <p class="muted">Apakah ingin keluar sekarang dari Dejavu Milkshake?</p>
        <form method="POST" action="{{ route('logout') }}" class="gap mt">
            @csrf
            <button class="btn" type="submit">Logout</button>
            <button class="btn ghost" type="button" onclick="document.getElementById('logoutModal').classList.remove('open')">Batal</button>
        </form>
    </div>
</div>
<script>
    function confirmLogout(){document.getElementById('logoutModal').classList.add('open')}
    document.addEventListener('keydown',function(e){if(e.key==='Escape')document.getElementById('logoutModal').classList.remove('open')});
</script>
