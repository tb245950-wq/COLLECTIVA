<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Models\AdminAudit;
use App\Models\Event;
use App\Models\User;
use App\Support\LocalSyntheticRegistration;
use App\Support\RegistrationLaunchGate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ApproveRegistrationPrivacy
{
    public function __construct(private RegistrationLaunchGate $gate, private LocalSyntheticRegistration $synthetic) {}

    public function handle(User $actor, Event $event): void
    {
        Gate::forUser($actor)->authorize('update', $event);
        abort_if($this->synthetic->enabled() || ! $this->gate->accountCreationAllowed(), 422, 'Persetujuan kebijakan dan pemrosesan data peserta belum lengkap.');

        DB::transaction(function () use ($actor, $event): void {
            $locked = Event::query()->lockForUpdate()->findOrFail($event->id);
            abort_unless($locked->year === 2027 && $locked->status === EventStatus::Published && ! $locked->registration_privacy_approved, 422);
            $locked->registration_privacy_approved = true;
            $locked->save();
            AdminAudit::create([
                'user_id' => $actor->id,
                'action' => 'event.registration_privacy_approved',
                'subject_type' => Event::class,
                'subject_id' => $locked->id,
                'metadata' => ['privacy_policy_version' => $this->gate->policyVersion(), 'terms_version' => $this->gate->termsVersion()],
            ]);
        });
    }
}
