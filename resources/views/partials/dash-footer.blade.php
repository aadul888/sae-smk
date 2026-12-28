<footer class="dash-footer">
    <div class="dash-footer-brand">
        <span class="dash-footer-logo" aria-hidden="true"><i class="fas fa-graduation-cap"></i></span>
        <span class="dash-footer-title">SAE <span class="dash-footer-sep">·</span> Sistem Aplikasi Edukasi</span>
    </div>
    <div class="dash-footer-meta">
        <span class="dash-footer-chip"><i class="fas fa-code-branch"></i> v{{ $appVersion ?? '1.0.1' }}</span>
        <span class="dash-footer-chip dash-footer-chip--ok"><i class="fas fa-circle-dot"></i> Layanan Aktif</span>
        <span class="dash-footer-copy">&copy; {{ date('Y') }}</span>
    </div>
    {!! $sysSign ?? \App\Support\SystemSignature::badge() !!}
</footer>

