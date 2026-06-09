<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

/*
 * Generic /login route — the framework's AuthenticationException tries route('login')
 * when a guest hits a protected route. HR + Student panels don't expose their own
 * login form, so we send guests to the Admin panel's Filament login instead.
 */
Route::get('/login', function () {
    return redirect()->route('filament.admin.auth.login');
})->name('login');
