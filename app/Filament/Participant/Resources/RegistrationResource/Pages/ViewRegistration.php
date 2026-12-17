<?php

namespace App\Filament\Participant\Resources\RegistrationResource\Pages;

use App\Actions\Registrations\SubmitRegistration;
use App\Enums\RegistrationStatus;
use App\Filament\Participant\Resources\RegistrationResource;
use App\Models\Registration;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ViewRegistration extends ViewRecord
{
    protected static string $resource = RegistrationResource::class;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.participant.resources.registration-resource.pages.summary-header'),
            $this->getInfolistContentComponent(),
        ]);
    }

    public function getRelationManagers(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit')
                ->label('Tinjau dan kirim')
                ->requiresConfirmation()
                ->authorize(fn (): bool => auth()->user()?->can('submit', $this->getRecord()) === true)
                ->visible(fn (): bool => in_array($this->registration()->status, [RegistrationStatus::Draft, RegistrationStatus::RevisionRequired], true))
                ->action(function (): void {
                    Gate::authorize('submit', $this->registration());
                    try {
                        app(SubmitRegistration::class)->handle($this->registration());
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();
                        Notification::make()->title('Pendaftaran belum dapat dikirim')
                            ->body(is_string($message) ? $message : 'Periksa kembali data dan dokumen pendaftaran.')
                            ->danger()->send();

                        return;
                    }
                    $this->registration()->refresh();
                    Notification::make()->title('Pendaftaran dikirim untuk verifikasi')->success()->send();
                }),
            Action::make('continueRegistration')
                ->label('Ubah tim dan anggota')
                ->url(fn (): string => RegistrationResource::getUrl('edit', ['record' => $this->registration()]))
                ->visible(fn (): bool => auth()->user()?->can('update', $this->getRecord()) === true),
            Action::make('secureDocuments')
                ->label('Unggah dokumen aman')
                ->url(fn (): string => RegistrationResource::getUrl('documents', ['record' => $this->registration()]))
                ->visible(fn (): bool => auth()->user()?->can('update', $this->getRecord()) === true),
        ];
    }

    private function registration(): Registration
    {
        $record = $this->getRecord();
        abort_unless($record instanceof Registration, 404);

        return $record;
    }
}
