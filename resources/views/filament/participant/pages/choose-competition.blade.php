<x-filament-panels::page>
    <p class="collectiva-intro">Temukan kompetisi yang cocok untuk timmu. Status pendaftaran mengikuti kesiapan edisi dan periode yang berlaku.</p>
    <div class="collectiva-participant-banner" role="note">
        <div><strong>Satu Akun, Satu Tim, Satu Kompetisi</strong><p>Setiap akun dapat mengelola satu tim pada satu kompetisi di edisi aktif.</p></div>
        @if ($event)
            <div class="collectiva-banner-edition"><span>Edisi</span><strong>{{ $event->name }}</strong>@if ($event->start_at && $event->end_at)<p>Pelaksanaan: {{ $event->start_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }} – {{ $event->end_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}</p>@endif</div>
        @endif
    </div>
    @if (! $registration)
        <x-filament::section heading="Persetujuan melalui sekolah">
            <p class="mb-3">Sebelum memasukkan data anggota tim, pastikan sekolah telah memfasilitasi persetujuan orang tua atau wali yang sah bagi peserta di bawah 18 tahun. Peserta dewasa menyetujui pemrosesan datanya sendiri.</p>
            <label class="flex items-start gap-2 text-sm"><input type="checkbox" wire:model="schoolConsentConfirmed" class="mt-1" /><span>Saya mengonfirmasi persetujuan yang berlaku telah dipenuhi melalui sekolah.</span></label>
            @error('schoolConsentConfirmed') <p class="text-sm text-red-700" role="alert">{{ $message }}</p> @enderror
        </x-filament::section>
    @endif
    <div class="collectiva-competition-layout">
    <div class="collectiva-competition-grid">
        @forelse ($competitions as $competition)
            @php
                $availability = $availabilityResolver->forCompetition($competition);
                $art = match ($competition->slug) {
                    'plai-flaghunt' => 'ctf-hero.png', 'plaithon' => 'hackathon-hero.png',
                    'plai-clash' => 'mlbb-hero.png', 'plai-sonic' => 'band-hero.png', default => null,
                };
                $teamSize = ($competition->minimum_members && $competition->maximum_members
                    ? ($competition->minimum_members === $competition->maximum_members ? (string) $competition->minimum_members : $competition->minimum_members.'–'.$competition->maximum_members).' peserta'
                    : ($competition->maximum_members ? 'Maks. '.$competition->maximum_members.' peserta' : 'Menyusul'));
                if ($competition->substitute_limit) {
                    $teamSize = str_replace(' peserta', ' pemain inti', $teamSize);
                    $teamSize .= ' + '.($competition->substitute_limit === 1 ? '' : 'maks. ').$competition->substitute_limit.' cadangan'.($competition->substitutes_required ? '' : ' opsional');
                }
            @endphp
            <x-filament::section @class(['collectiva-competition-card', 'collectiva-competition-selected' => $registration && $registration->competition_id === $competition->id])>
                @if ($art)
                    <img class="collectiva-competition-art" src="{{ asset('images/collectiva/competitions/'.$art) }}" alt="" loading="lazy" />
                @endif
                <div class="collectiva-card-body">
                    <div class="collectiva-card-heading"><h2>{{ $competition->name }}</h2></div>
                    <x-filament::badge :color="$availability['available'] ? 'success' : 'gray'">{{ $availability['status'] }}</x-filament::badge>
                    <p>{{ $competition->short_description ?: 'Informasi kompetisi akan diumumkan oleh panitia.' }}</p>
                    <dl class="collectiva-card-facts">
                        <div><dt>Ukuran tim</dt><dd>{{ $teamSize }}</dd></div>
                        <div><dt>Biaya</dt><dd>{{ $competition->registration_fee_idr === 0 ? 'Gratis' : 'Rp'.number_format($competition->registration_fee_idr, 0, ',', '.') }}</dd></div>
                    </dl>
                    <a class="collectiva-information-link" href="{{ \App\Filament\Participant\Pages\CompetitionDetail::getUrl(['competition' => $competition->slug]) }}">Lihat informasi kompetisi →</a>
                    @if ($registration)
                        <p class="collectiva-unavailable">{{ $registration->competition_id === $competition->id ? 'Kompetisi pilihanmu · '.$registration->status->getLabel() : 'Kamu sudah memilih kompetisi lain pada edisi ini.' }}</p>
                        @if ($registration->competition_id === $competition->id)
                            <x-filament::button tag="a" :href="\App\Filament\Participant\Resources\RegistrationResource::getUrl(auth()->user()->can('update', $registration) ? 'edit' : 'view', ['record' => $registration])" class="collectiva-card-action">{{ auth()->user()->can('update', $registration) ? 'Lanjutkan Pendaftaran' : 'Lihat Pendaftaran' }}</x-filament::button>
                        @endif
                    @elseif ($availability['available'])
                        <x-filament::button type="button" wire:click="startRegistration({{ $competition->id }})" wire:loading.attr="disabled" wire:target="startRegistration" class="collectiva-card-action">Daftar Sekarang</x-filament::button>
                    @else
                        <p class="collectiva-unavailable" role="status">Pendaftaran belum tersedia untuk kompetisi ini. Periksa kembali halaman ini untuk pembaruan dari panitia.</p>
                    @endif
                </div>
            </x-filament::section>
        @empty
            <x-filament::section heading="Kompetisi belum tersedia">Belum ada kompetisi yang dipublikasikan untuk edisi aktif. Silakan periksa kembali nanti.</x-filament::section>
        @endforelse
    </div>
    </div>
</x-filament-panels::page>
