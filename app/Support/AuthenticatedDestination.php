<?php

namespace App\Support;

use App\Enums\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AuthenticatedDestination
{
    public static function redirect(Request $request, bool $verified = false): RedirectResponse
    {
        $user = $request->user();
        $role = $user === null ? null : UserRole::tryFrom((string) $user->getRawOriginal('role'));

        if ($role === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(403);
        }

        $fallback = $role === UserRole::Admin
            ? route('admin.dashboard', absolute: false)
            : route('dashboard', absolute: false);

        if ($verified) {
            $fallback .= '?verified=1';
        }

        $target = self::authorizedIntendedPath($request, $role);

        return redirect()->to($target ?? $fallback);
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
            ? ['admin.dashboard']
            : ['dashboard', 'participant.registrations.start'];

        if (! in_array($routeName, [...$sharedNames, ...$roleNames], true)) {
            return null;
        }

        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return $path.$query;
    }
}
