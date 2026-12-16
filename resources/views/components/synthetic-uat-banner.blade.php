@if (app(\App\Support\LocalSyntheticRegistration::class)->enabled())
    <div role="status" aria-label="Lingkungan uji sintetis" style="position:relative;z-index:50;width:100%;padding:.5rem 1rem;background:#fbb83b;color:#22353b;text-align:center;font:700 .875rem/1.4 'Plus Jakarta Sans',sans-serif;">
        LINGKUNGAN UJI SINTETIS — data contoh, bukan pendaftaran resmi
    </div>
@endif
