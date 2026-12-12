<?php

use App\Http\Controllers\Auth\OauthController;
use App\Http\Controllers\Public\PublicWebsiteController;
use App\Support\RegistrationLaunchGate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

require __DIR__.'/participant.php';
require __DIR__.'/admin.php';

Route::get('/auth/{provider}/redirect', [OauthController::class, 'redirect'])->whereIn('provider', ['google', 'github'])->middleware('throttle:oauth')->name('oauth.redirect');
Route::get('/settings/oauth/{provider}/link', [OauthController::class, 'linkRedirect'])->whereIn('provider', ['google', 'github'])->middleware(['auth', 'verified', 'role:participant', 'password.confirm', 'throttle:oauth'])->name('oauth.link');
Route::post('/auth/{provider}/register', [OauthController::class, 'registerRedirect'])->whereIn('provider', ['google', 'github'])->middleware('throttle:oauth')->name('oauth.register');
Route::get('/auth/{provider}/callback', [OauthController::class, 'callback'])->whereIn('provider', ['google', 'github'])->middleware('throttle:oauth')->name('oauth.callback');
Route::get('/privacy', fn (RegistrationLaunchGate $gate) => Inertia::render('public/Privacy', ['policyText' => $gate->policyText()]))->name('privacy');

Route::controller(PublicWebsiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/partners/{partner}/logo', 'partnerLogo')->whereNumber('partner')->name('partners.logo');
    Route::get('/about', 'about')->name('about');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/competitions', 'competitions')->name('competitions.index');
    Route::get('/competitions/{slug}', 'competition')->name('competitions.show');
    Route::get('/timeline', 'timeline')->name('timeline.index');
    Route::get('/announcements', 'announcements')->name('announcements.index');
    Route::get('/announcements/{slug}', 'announcement')->name('announcements.show');
});

require __DIR__.'/settings.php';
