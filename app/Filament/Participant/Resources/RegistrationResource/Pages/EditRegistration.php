<?php

namespace App\Filament\Participant\Resources\RegistrationResource\Pages;

use App\Actions\Registrations\SaveRegistrationIdentity;
use App\Actions\Registrations\SubmitRegistration;
use App\Filament\Participant\Resources\RegistrationResource;
use App\Models\Registration;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EditRegistration extends EditRecord
{
    protected static string $resource = RegistrationResource::class;

    public function getRelationManagers(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('saveIncompleteDraft')->label('Simpan draf')->action(function (): void {
            $user = auth()->user();
            abort_unless($user instanceof User, 403);
            app(SaveRegistrationIdentity::class)->handle($user, $this->registration(), $this->data ?? [], allowIncomplete: true);
            Notification::make()->title('Draf disimpan')->success()->send();
        })];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $registration = $this->registration();
        $leader = $registration->members()->where('member_role', 'leader')->first();

        return [
            'teamName' => $registration->team_name,
            'contactPhone' => $registration->contact_phone,
            'schoolName' => $registration->school_name,
            'province' => $registration->province,
            'regencyCity' => $registration->regency_city,
            'provinceCode' => $registration->province_code,
            'regencyCode' => $registration->regency_code,
            'schoolAddress' => $registration->school_address,
            'auditionDriveUrl' => $registration->audition_drive_url,
            'leader' => [
                'fullName' => $leader?->full_name,
                'nisn' => $leader?->nisn,
                'schoolName' => $leader?->school_name,
                'schoolLevel' => $leader?->school_level?->value,
                'gameId' => $leader?->game_id,
                'gameServerId' => $leader?->game_server_id,
                'gameNickname' => $leader?->game_nickname,
                'instrumentRoles' => $leader->instrument_roles ?? [],
            ],
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless($record instanceof Registration, 404);
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return app(SaveRegistrationIdentity::class)->handle($user, $record, $data);
    }

    public function persistIdentityDraft(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        app(SaveRegistrationIdentity::class)->handle($user, $this->registration(), $this->data ?? []);
    }

    /** @param array<string, mixed> $data */
    public function submitWizard(array $data): void
    {
        $registration = $this->registration();
        Gate::authorize('submit', $registration);
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        try {
            app(SaveRegistrationIdentity::class)->handle($user, $registration, $this->data ?? []);
            app(SubmitRegistration::class)->handle($registration, ($data['competitionAgreement'] ?? false) === true);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();
            Notification::make()->title('Pendaftaran belum dapat dikirim')
                ->body(is_string($message) ? $message : 'Periksa kembali data dan dokumen pendaftaran.')
                ->danger()->send();

            return;
        }
        Notification::make()->title('Pendaftaran dikirim untuk verifikasi')->success()->send();
        $this->redirect(RegistrationResource::getUrl('view', ['record' => $registration]));
    }

    protected function getRedirectUrl(): ?string
    {
        return RegistrationResource::getUrl('view', ['record' => $this->registration()]);
    }

    private function registration(): Registration
    {
        $record = $this->getRecord();
        abort_unless($record instanceof Registration, 404);

        return $record;
    }
}
