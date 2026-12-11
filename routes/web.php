<?php

use App\Http\Controllers\Public\PublicWebsiteController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/participant.php';
require __DIR__.'/admin.php';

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
