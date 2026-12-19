<?php

namespace App\Filament\Admin\Pages;

use App\Models\AccountRegistrationSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class AccountRegistration extends Page
{
    protected static ?string $title = 'Registrasi Akun';

    protected static ?string $navigationLabel = 'Registrasi Akun';

    protected static string|UnitEnum|null $navigationGroup = 'SISTEM';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected string $view = 'filament.admin.pages.account-registration';

    public static function canAccess(): bool
    {
        return auth()->user()?->canAccessAdministration() === true;
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('setRegistration')->label('Ubah registrasi akun')
            ->authorize(fn (): bool => self::canAccess())
            ->schema([Toggle::make('is_open')->label('Buka registrasi akun')->required()])
            ->fillForm(fn (): array => ['is_open' => AccountRegistrationSetting::isOpen()])
            ->requiresConfirmation()
            ->action(fn (array $data) => AccountRegistrationSetting::setOpen(auth()->user(), (bool) $data['is_open']))];
    }
}
