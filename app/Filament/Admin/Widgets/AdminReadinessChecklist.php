<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\Documents\DocumentScanner;
use App\Support\AdminEditionSelection;
use App\Support\RegistrationLaunchGate;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class AdminReadinessChecklist extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.admin.widgets.readiness-checklist';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $eventId = app(AdminEditionSelection::class)->eventId($this->pageFilters);
        $event = $eventId === null ? null : Event::query()->find($eventId);
        $policy = config('collectiva.registration_launch');

        return [
            'event' => $event,
            'checks' => [
                ['label' => 'Publikasi edisi', 'ready' => $event?->status === EventStatus::Published && $event->published_at !== null && ! $event->published_at->isFuture(), 'detail' => 'Edisi harus dipublikasikan.'],
                ['label' => 'Privasi edisi', 'ready' => $event?->registration_privacy_approved === true, 'detail' => 'Flag kesiapan privasi edisi harus dikonfirmasi.'],
                ['label' => 'Kebijakan privasi runtime', 'ready' => ($policy['privacy_policy_approved'] ?? false) === true, 'detail' => 'Periksa dokumen dan persetujuan institusi.'],
                ['label' => 'Persetujuan peserta', 'ready' => ($policy['participant_consent_approved'] ?? false) === true, 'detail' => 'Prosedur persetujuan harus disahkan.'],
                ['label' => 'Prosedur wali', 'ready' => ($policy['guardian_consent_procedure_approved'] ?? false) === true, 'detail' => 'Prosedur persetujuan wali harus siap.'],
                ['label' => 'Retensi data', 'ready' => ($policy['retention_policy_approved'] ?? false) === true, 'detail' => 'Aturan retensi harus disahkan.'],
                ['label' => 'Dokumen ketentuan', 'ready' => app(RegistrationLaunchGate::class)->policyText() !== null && app(RegistrationLaunchGate::class)->termsText() !== null, 'detail' => 'Berkas legal dan checksum harus valid.'],
                ['label' => 'ClamAV', 'ready' => app(DocumentScanner::class)->isAvailable(), 'detail' => 'Dokumen wajib gagal tertutup saat pemindai tidak tersedia.'],
            ],
        ];
    }
}
