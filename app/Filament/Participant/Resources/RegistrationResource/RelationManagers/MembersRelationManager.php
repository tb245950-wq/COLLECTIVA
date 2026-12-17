<?php

namespace App\Filament\Participant\Resources\RegistrationResource\RelationManagers;

use App\Actions\Registrations\ManageRegistrationMember;
use App\Enums\MemberRole;
use App\Enums\RegistrationType;
use App\Models\Registration;
use App\Models\RegistrationMember;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MembersRelationManager extends RelationManager
{
    public string $scope = 'all';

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
            ->modifyQueryUsing(fn (Builder $query): Builder => match ($this->scope) {
                'participants' => $query->whereIn('member_role', [MemberRole::Member->value, MemberRole::Substitute->value]),
                'advisor' => $query->where('member_role', MemberRole::Advisor->value),
                default => $query,
            })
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
                Action::make('addMultipleMembers')
                    ->label('Tambah beberapa anggota')
                    ->schema([
                        Repeater::make('members')->label('Anggota tim')->schema($this->fields(true, MemberRole::Member))
                            ->defaultItems(1)->minItems(1)
                            ->maxItems(fn (): int => max(0, (int) $this->registration()->competition->maximum_members
                                - $this->registration()->members()->whereIn('member_role', [MemberRole::Leader->value, MemberRole::Member->value])->count()))
                            ->addActionLabel('Tambah anggota'),
                    ])
                    ->authorize(fn (): bool => $this->canManage())
                    ->visible(fn (): bool => $this->scope === 'participants' && $this->canManage()
                        && $this->registration()->competition->maximum_members !== null
                        && $this->registration()->members()->whereIn('member_role', [MemberRole::Leader->value, MemberRole::Member->value])->count()
                            < $this->registration()->competition->maximum_members)
                    ->action(function (array $data): void {
                        DB::transaction(function () use ($data): void {
                            foreach ($data['members'] as $member) {
                                $member['memberRole'] = MemberRole::Member->value;
                                app(ManageRegistrationMember::class)->create(auth()->user(), $this->registration(), $member);
                            }
                        });
                        Notification::make()->title('Anggota tersimpan')->success()->send();
                    }),
                Action::make('addCoreMember')
                    ->label(fn (): string => $this->registration()->competition->slug === 'plai-clash' ? 'Tambah pemain inti' : 'Tambah anggota')
                    ->schema($this->fields(true, MemberRole::Member))
                    ->authorize(fn (): bool => $this->canManage())
                    ->visible(fn (): bool => $this->scope === 'participants' && $this->canManage()
                        && $this->registration()->competition->maximum_members !== null
                        && $this->registration()->members()->whereIn('member_role', [MemberRole::Leader->value, MemberRole::Member->value])->count()
                            < $this->registration()->competition->maximum_members)
                    ->action(function (array $data): void {
                        app(ManageRegistrationMember::class)->create(auth()->user(), $this->registration(), $data);
                        Notification::make()->title('Anggota tersimpan')->success()->send();
                    }),
                Action::make('addSubstitute')
                    ->label('Tambah pemain cadangan (opsional)')
                    ->schema($this->fields(true, MemberRole::Substitute))
                    ->authorize(fn (): bool => $this->canManage())
                    ->visible(fn (): bool => $this->scope === 'participants' && $this->canManage()
                        && $this->registration()->competition->slug === 'plai-clash'
                        && $this->registration()->members()->where('member_role', MemberRole::Substitute->value)->count()
                            < (int) $this->registration()->competition->substitute_limit)
                    ->action(function (array $data): void {
                        app(ManageRegistrationMember::class)->create(auth()->user(), $this->registration(), $data);
                        Notification::make()->title('Pemain cadangan tersimpan')->success()->send();
                    }),
                Action::make('addMember')
                    ->label(fn (): string => match ($this->scope) {
                        'participants' => 'Tambah anggota atau cadangan',
                        'advisor' => 'Tambah guru pendamping',
                        default => 'Tambah anggota atau guru',
                    })
                    ->schema($this->fields(true))
                    ->authorize(fn (): bool => $this->canManage())
                    ->visible(fn (): bool => $this->scope !== 'participants' && $this->registration()->competition->registration_type === RegistrationType::Team && $this->canManage()
                        && ($this->scope !== 'advisor' || ! $this->registration()->members()->where('member_role', MemberRole::Advisor->value)->exists()))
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
                        'gameNickname' => $record->game_nickname,
                        'advisorSchoolStatus' => $record->advisor_school_status,
                        'advisorPhone' => $record->advisor_phone,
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
    private function fields(bool $creating, ?MemberRole $forcedRole = null): array
    {
        $fields = [
            TextInput::make('fullName')->label('Nama lengkap')->required()->maxLength(160),
            TextInput::make('nisn')->label('NISN peserta')->helperText('Diisi untuk ketua, anggota, atau cadangan.')->maxLength(64),
            TextInput::make('nip')->label('NIP atau nomor identitas pegawai guru')->helperText('Diisi untuk guru pendamping sesuai prosedur sekolah.')->maxLength(64),
            TextInput::make('schoolName')->label('Sekolah')->maxLength(255),
            Select::make('schoolLevel')->label('Jenjang sekolah')
                ->options(fn (): array => $this->schoolLevelOptions()),
            TextInput::make('gameId')->label('User ID game')->maxLength(100),
            TextInput::make('gameServerId')->label('Zone ID game')->maxLength(100),
            TextInput::make('gameNickname')->label('Nickname Mobile Legends')->maxLength(100)
                ->visible(fn (): bool => $this->registration()->competition->slug === 'plai-clash'),
            Select::make('advisorSchoolStatus')->label('Status sekolah guru')->options(['negeri' => 'Negeri', 'swasta' => 'Swasta'])
                ->visible(fn (): bool => $this->scope !== 'participants'),
            TextInput::make('advisorPhone')->label('WhatsApp guru')->maxLength(32)
                ->visible(fn (): bool => $this->scope !== 'participants'),
            TagsInput::make('instrumentRoles')->label('Instrumen atau peran'),
        ];
        if ($creating) {
            if ($this->scope === 'advisor' || $forcedRole !== null) {
                array_unshift($fields, Hidden::make('memberRole')->default(($forcedRole ?? MemberRole::Advisor)->value));
            } else {
                $roles = [
                    MemberRole::Member->value => 'Anggota',
                    MemberRole::Substitute->value => 'Cadangan',
                ];
                if ($this->scope === 'all') {
                    $roles[MemberRole::Advisor->value] = 'Guru pendamping';
                }
                array_unshift($fields, Select::make('memberRole')->label('Peran')->options($roles)
                    ->helperText('Pilih peran sesuai susunan tim. Ketua diisi pada langkah identitas.')->required());
            }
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

        return collect($levels)
            ->filter(fn (string $level): bool => $this->registration()->competition->event?->slug !== 'plai-collectiva-2027' || in_array($level, ['sma', 'smk', 'ma'], true))
            ->mapWithKeys(fn (string $level): array => [$level => strtoupper($level)])->all();
    }
}
