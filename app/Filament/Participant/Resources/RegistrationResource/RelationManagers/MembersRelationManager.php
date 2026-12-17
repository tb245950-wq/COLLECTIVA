<?php

namespace App\Filament\Participant\Resources\RegistrationResource\RelationManagers;

use App\Actions\Registrations\ManageRegistrationMember;
use App\Enums\MemberRole;
use App\Enums\RegistrationType;
use App\Models\Registration;
use App\Models\RegistrationMember;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static ?string $title = 'Anggota dan guru pendamping';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('view', $this->ownerRecord), 403);
        parent::mount();
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Registration && auth()->user()?->can('view', $ownerRecord) === true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([
                TextColumn::make('full_name')->label('Nama'),
                TextColumn::make('member_role')->label('Peran')->badge()->formatStateUsing(fn (MemberRole $state): string => match ($state) {
                    MemberRole::Leader => 'Ketua Tim', MemberRole::Member => 'Anggota',
                    MemberRole::Substitute => 'Cadangan', MemberRole::Advisor => 'Guru Pendamping',
                }),
                TextColumn::make('school_name')->label('Sekolah'),
                TextColumn::make('game_id')->label('User ID game')->visible(fn (): bool => $this->registration()->competition->slug === 'plai-clash'),
                TextColumn::make('game_server_id')->label('Zone ID game')->visible(fn (): bool => $this->registration()->competition->slug === 'plai-clash'),
            ])
            ->headerActions([
                Action::make('addMember')
                    ->label('Tambah anggota atau guru')
                    ->schema($this->fields(true))
                    ->authorize(fn (): bool => $this->canManage())
                    ->visible(fn (): bool => $this->registration()->competition->registration_type === RegistrationType::Team && $this->canManage())
                    ->action(function (array $data): void {
                        app(ManageRegistrationMember::class)->create(auth()->user(), $this->registration(), $data);
                        Notification::make()->title('Anggota tersimpan')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('editMember')
                    ->label('Ubah')
                    ->schema($this->fields(false))
                    ->fillForm(fn (RegistrationMember $record): array => [
                        'fullName' => $record->full_name,
                        'nisn' => $record->nisn,
                        'nip' => $record->nip,
                        'schoolName' => $record->school_name,
                        'schoolLevel' => $record->school_level?->value,
                        'gameId' => $record->game_id,
                        'gameServerId' => $record->game_server_id,
                        'instrumentRoles' => $record->instrument_roles ?? [],
                    ])
                    ->authorize(fn (RegistrationMember $record): bool => $this->canManage() && auth()->user()->can('update', $record))
                    ->action(function (RegistrationMember $record, array $data): void {
                        app(ManageRegistrationMember::class)->update(auth()->user(), $this->registration(), $record, $data);
                        Notification::make()->title('Data anggota diperbarui')->success()->send();
                    }),
                Action::make('deleteMember')
                    ->label('Hapus')
                    ->requiresConfirmation()
                    ->authorize(fn (RegistrationMember $record): bool => $this->canManage() && auth()->user()->can('delete', $record))
                    ->action(function (RegistrationMember $record): void {
                        app(ManageRegistrationMember::class)->delete(auth()->user(), $this->registration(), $record);
                        Notification::make()->title('Anggota dihapus')->success()->send();
                    }),
            ]);
    }

    /** @return array<int, mixed> */
    private function fields(bool $creating): array
    {
        $fields = [
            TextInput::make('fullName')->label('Nama lengkap')->required()->maxLength(160),
            TextInput::make('nisn')->label('NISN peserta')->helperText('Diisi untuk ketua, anggota, atau cadangan.')->maxLength(64),
            TextInput::make('nip')->label('NIP guru')->helperText('Diisi untuk guru pendamping.')->maxLength(64),
            TextInput::make('schoolName')->label('Sekolah')->maxLength(255),
            Select::make('schoolLevel')->label('Jenjang sekolah')
                ->options(fn (): array => $this->schoolLevelOptions()),
            TextInput::make('gameId')->label('User ID game')->maxLength(100),
            TextInput::make('gameServerId')->label('Zone ID game')->maxLength(100),
            TagsInput::make('instrumentRoles')->label('Instrumen atau peran'),
        ];
        if ($creating) {
            array_unshift($fields, Select::make('memberRole')->label('Peran')->options([
                MemberRole::Member->value => 'Anggota',
                MemberRole::Substitute->value => 'Cadangan',
                MemberRole::Advisor->value => 'Guru pendamping',
            ])->helperText('Pilih peran sesuai susunan tim. Ketua diisi pada langkah identitas.')->required());
        }

        return $fields;
    }

    private function registration(): Registration
    {
        abort_unless($this->ownerRecord instanceof Registration, 404);

        return $this->ownerRecord;
    }

    private function canManage(): bool
    {
        return auth()->user()?->can('update', $this->registration()) === true;
    }

    /** @return array<string, string> */
    private function schoolLevelOptions(): array
    {
        $levels = $this->registration()->competition->getAttribute('eligible_school_levels');
        if (! is_array($levels)) {
            return [];
        }

        return collect($levels)->mapWithKeys(fn (string $level): array => [$level => strtoupper($level)])->all();
    }
}
