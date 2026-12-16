@php
    $registration = $registration ?? $this->registration();
    $availability = app(\App\Services\RegistrationAvailability::class)->forCompetition($registration->competition);
    $editable = auth()->user()?->can('update', $registration) && $availability['available'];
    $requirements = $registration->competition->requirements->where('type', \App\Enums\RequirementType::Document)->sortBy('sort_order');
@endphp

@vite('resources/js/filament/document-upload.ts')

    <x-filament::section heading="Unggah dokumen aman" description="Berkas tersimpan privat dan diperiksa sebelum dapat digunakan panitia.">
        <div class="collectiva-section-content">
        <p>Nomor pendaftaran: <strong>{{ $registration->registration_code }}</strong></p>
        <p>Pilih pemilik yang sesuai untuk setiap dokumen peserta. Berkas hanya dapat dipratinjau setelah lolos pemeriksaan keamanan; hasil ini berbeda dari peninjauan panitia.</p>
        @if (! $editable)
            <p role="status">{{ $availability['available'] ? 'Perubahan dokumen tidak tersedia pada status pendaftaran ini.' : 'Unggah belum tersedia saat ini. Periksa kembali halaman ini untuk pembaruan dari panitia.' }}</p>
        @endif
        @if (! ($inWizard ?? false))<a class="font-semibold text-primary-600 underline" href="{{ \App\Filament\Participant\Resources\RegistrationResource::getUrl('view', ['record' => $registration]) }}">Kembali ke detail pendaftaran</a>@endif
        </div>
    </x-filament::section>

    @forelse ($requirements as $requirement)
        @php
            $allowedRoles = match ($requirement->applies_to) {
                \App\Enums\RequirementScope::Member, \App\Enums\RequirementScope::Participant => [\App\Enums\MemberRole::Leader, \App\Enums\MemberRole::Member],
                \App\Enums\RequirementScope::Advisor => [\App\Enums\MemberRole::Advisor],
                \App\Enums\RequirementScope::Substitute => [\App\Enums\MemberRole::Substitute],
                default => [],
            };
            $eligibleMembers = $registration->members->filter(fn ($member) => in_array($member->member_role, $allowedRoles, true));
            $existingDocuments = $registration->documents->filter(fn ($document) => $document->competition_requirement_id === $requirement->id && $document->upload_status !== 'removed');
        @endphp
        <x-filament::section :heading="$requirement->name">
            @if ($requirement->description)
                <p>{{ $requirement->description }}</p>
            @endif
            <p class="text-sm">{{ $requirement->is_required ? 'Wajib' : 'Opsional' }} · {{ implode(', ', $requirement->allowed_mime_types ?? []) ?: 'Format sesuai ketentuan' }}@if ($requirement->maximum_file_size_kb) · Maksimum {{ number_format($requirement->maximum_file_size_kb / 1024, 1, ',', '.') }} MiB @endif</p>
            @if ($requirement->group_key)
                <p class="text-sm">Opsi {{ $requirement->group_option }}@if ($requirement->group_part) · {{ $requirement->group_part }} @endif</p>
            @endif
            @if ($requirement->applies_to !== \App\Enums\RequirementScope::Registration)
                @if ($eligibleMembers->isEmpty())
                    <p class="text-sm">Belum ada peserta yang memerlukan dokumen ini.</p>
                @else
                    <ul class="list-disc pl-5" aria-label="Kelengkapan {{ $requirement->name }}">
                        @foreach ($eligibleMembers as $member)
                            @php
                                $complete = $existingDocuments->contains(fn ($document) => $document->registration_member_id === $member->id && $document->upload_status === 'uploaded' && $document->security_status === 'clean');
                            @endphp
                            <li>{{ $member->full_name }} — {{ $complete ? 'Lengkap' : 'Belum lengkap' }}</li>
                        @endforeach
                    </ul>
                @endif
            @endif

            @foreach ($existingDocuments as $document)
                <div class="collectiva-document-row">
                    <span>{{ $document->member?->full_name ?? 'Tim' }} · {{ $document->original_filename }}</span>
                    <span>Unggahan: {{ $document->upload_status === 'uploaded' ? 'Terunggah' : 'Belum tersedia' }}</span>
                    <span>Keamanan: {{ \App\Support\DocumentStatusLabel::security($document->security_status) }}</span>
                    <span>Peninjauan: {{ \App\Support\DocumentStatusLabel::review($document->review_status) }}</span>
                    @if ($document->security_status === 'clean' && $document->upload_status === 'uploaded')
                        <a class="font-semibold text-primary-600 underline" href="{{ route('participant.registrations.documents.preview', [$registration, $document]) }}" target="_blank" rel="noopener">Pratinjau privat</a>
                        <a class="font-semibold text-primary-600 underline" href="{{ route('participant.registrations.documents.download', [$registration, $document]) }}">Unduh privat</a>
                    @endif
                    @if ($editable)
                        <button type="button" data-document-delete="{{ route('participant.registrations.documents.destroy', [$registration, $document]) }}" class="font-semibold text-danger-600 underline">Hapus</button>
                    @endif
                </div>
            @endforeach

            @if ($editable && ($requirement->applies_to === \App\Enums\RequirementScope::Registration || $eligibleMembers->isNotEmpty()))
                <div wire:ignore class="mt-4 grid gap-3" data-collectiva-upload data-registration-id="{{ $registration->id }}" data-requirement-id="{{ $requirement->id }}" data-max-bytes="{{ (int) $requirement->maximum_file_size_kb * 1024 }}">
                    @if ($requirement->applies_to !== \App\Enums\RequirementScope::Registration)
                        <label class="grid gap-1">Untuk peserta
                            <select name="memberId" required class="w-full rounded-lg border p-2">
                                <option value="">Pilih peserta</option>
                                @foreach ($eligibleMembers as $member)
                                <option value="{{ $member->id }}">{{ $member->full_name }} — {{ match ($member->member_role) { \App\Enums\MemberRole::Leader => 'Ketua tim', \App\Enums\MemberRole::Member => 'Anggota', \App\Enums\MemberRole::Substitute => 'Cadangan', \App\Enums\MemberRole::Advisor => 'Guru pendamping' } }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endif
                    <label class="grid gap-1">Pilih berkas
                        <input name="file" type="file" required accept="{{ implode(',', $requirement->allowed_mime_types ?? []) }}" class="w-full rounded-lg border p-2">
                    </label>
                    <progress class="hidden w-full" max="100" value="0" aria-label="Kemajuan unggah {{ $requirement->name }}"></progress>
                    <p data-upload-message role="status" aria-live="polite"></p>
                    <div class="collectiva-document-actions">
                        <button type="button" data-upload-submit class="rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white">Unggah dokumen</button>
                        <button type="button" data-upload-cancel class="hidden font-semibold text-danger-600 underline">Batalkan</button>
                    </div>
                </div>
            @endif
        </x-filament::section>
    @empty
        <x-filament::section heading="Persyaratan dokumen">Belum ada persyaratan dokumen untuk kompetisi ini.</x-filament::section>
    @endforelse

