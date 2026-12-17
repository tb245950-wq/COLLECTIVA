<?php

namespace App\Filament\Participant\Resources\RegistrationResource\Pages;

use App\Actions\Registrations\SaveRegistrationIdentity;
use App\Filament\Participant\Resources\RegistrationResource;
use App\Models\Registration;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRegistration extends EditRecord
{
    protected static string $resource = RegistrationResource::class;

    public function getRelationManagers(): array
    {
        return [];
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
            'leader' => [
                'fullName' => $leader?->full_name,
                'nisn' => $leader?->nisn,
                'schoolName' => $leader?->school_name,
                'schoolLevel' => $leader?->school_level?->value,
                'gameId' => $leader?->game_id,
                'gameServerId' => $leader?->game_server_id,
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
