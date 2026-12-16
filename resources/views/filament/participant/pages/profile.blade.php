<x-filament-panels::page>
    <div class="collectiva-profile-layout">
        <aside class="collectiva-profile-card">
            <div class="collectiva-profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($this->user()->name, 0, 1)) }}</div>
            <strong>{{ $this->user()->name }}</strong>
            <span>Peserta</span>
            <p>Informasi akun digunakan untuk masuk dan menerima kabar pendaftaran.</p>
        </aside>
        <div class="collectiva-profile-details">{{ $this->profile }}<div class="collectiva-profile-actions">{{ $this->editProfileAction }}</div></div>
    </div>
    <p class="collectiva-footnote">Cukup ketua tim yang menggunakan akun; data anggota diisi saat pendaftaran.</p>
</x-filament-panels::page>
