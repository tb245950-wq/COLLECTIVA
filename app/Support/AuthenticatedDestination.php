<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AuthenticatedDestination
{
    public static function usesFilament(): bool
    {
        return in_array(config('app.env'), ['local', 'testing'], true);
    }

    public static function registrationStartUrl(Competition $competition): string
    {
        return self::usesFilament()
            ? route('filament.participant.pages.choose-competition', ['competition' => $competition->id], absolute: false)
            : route('participant.registrations.start', $competition, absolute: false);
    }

    public static function registrationDetailUrl(Registration $registration): string
    {
        $path = self::usesFilament()
            ? route('filament.participant.resources.registrations.view', ['record' => $registration->id], absolute: false)
            : route('participant.registrations.show', $registration, absolute: false);

        return rtrim((string) config('app.url'), '/').$path;
    }

    public static function pathFor(User $user): string
    {
        $role = UserRole::tryFrom((string) $user->getRawOriginal('role'));
        abort_unless($role !== null, 403);

        return self::pathForRole($role);
    }

    public static function participantAccountSettingsPath(): string
    {
        return route(self::usesFilament() ? 'filament.participant.pages.account-settings' : 'profile.edit', absolute: false);
    }

    public static function pathForRole(UserRole $role): string
    {
        $filament = self::usesFilament();

        return match ($role) {
            UserRole::Admin => route($filament ? 'filament.admin.pages.admin-dashboard' : 'admin.dashboard', absolute: false),
            UserRole::Participant => route($filament ? 'filament.participant.pages.participant-dashboard' : 'dashboard', absolute: false),
        };
    }

    public static function redirect(Request $request, bool $verified = false): Response
    {
        $user = $request->user();
        $role = $user === null ? null : UserRole::tryFrom((string) $user->getRawOriginal('role'));

        if ($role === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403);
        }

        $fallback = self::pathForRole($role);

        if ($verified) {
            $fallback .= '?verified=1';
        }

        $target = self::authorizedIntendedPath($request, $role);

        return self::navigate($request, $target ?? $fallback);
    }

    public static function navigate(Request $request, string $destination): Response
    {
        if ($request->header('X-Inertia') === 'true' && self::isFilamentDestination($destination)) {
            return Inertia::location($destination);
        }

        return redirect()->to($destination);
    }

    private static function isFilamentDestination(string $destination): bool
    {
        $path = parse_url($destination, PHP_URL_PATH);
        if (! is_string($path) || ! str_starts_with($path, '/')) {
            return false;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($path, 'GET'));
        } catch (HttpExceptionInterface) {
            return false;
        }

        return str_starts_with((string) $route->getName(), 'filament.');
    }

    private static function authorizedIntendedPath(Request $request, UserRole $role): ?string
    {
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended)) {
            return null;
        }

        $parts = parse_url($intended);
        $path = $parts['path'] ?? null;
        $applicationHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (
            ! is_string($path)
            || ! str_starts_with($path, '/')
            || str_starts_with($path, '//')
            || str_contains($path, '\\')
            || (isset($parts['host']) && strtolower((string) $parts['host']) !== strtolower((string) $applicationHost))
        ) {
            return null;
        }

        try {
            $route = Route::getRoutes()->match(Request::create($path, 'GET'));
        } catch (HttpExceptionInterface) {
            return null;
        }

        $routeName = $route->getName();
        $sharedNames = ['home', 'profile.edit', 'security.edit', 'appearance.edit', 'verification.notice', 'password.confirm'];
        $roleNames = $role === UserRole::Admin
            ? ['admin.dashboard', 'filament.admin.pages.admin-dashboard', 'filament.admin.pages.profile', 'filament.admin.pages.account-settings', 'filament.admin.pages.security']
            : ['dashboard', 'filament.participant.pages.participant-dashboard', 'filament.participant.pages.choose-competition', 'filament.participant.pages.profile', 'filament.participant.pages.account-settings', 'filament.participant.pages.security', 'participant.registrations.start'];

        if (! in_array($routeName, [...$sharedNames, ...$roleNames], true)) {
            return null;
        }

        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $path.$query;
    }
}
