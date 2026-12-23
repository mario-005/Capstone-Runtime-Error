<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    if (app()->environment('local') && Auth::guest() && Schema::hasTable('users')) {
        $defaultUser = User::query()->where('email', 'admin@silihasih.com')->first();
        if ($defaultUser) {
            Auth::login($defaultUser);
        }
    }

    return view('welcome');
});
