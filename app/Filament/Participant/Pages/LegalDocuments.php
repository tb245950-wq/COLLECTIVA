<?php

namespace App\Filament\Participant\Pages;

use App\Enums\UserRole;
use App\Support\RegistrationLaunchGate;
use Filament\Pages\Page;

class LegalDocuments extends Page
{
    protected static ?string $slug = 'legal-documents';

    protected static ?string $title = 'Privasi dan Ketentuan';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.participant.pages.legal-documents';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(UserRole::Participant) === true;
    }

    protected function getViewData(): array
    {
        $gate = app(RegistrationLaunchGate::class);

        return ['policy' => $gate->policyText(), 'terms' => $gate->termsText(),
            'policyVersion' => $gate->policyVersion(), 'termsVersion' => $gate->termsVersion()];
    }
}
