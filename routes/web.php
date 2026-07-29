<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

if (app()->environment('local')) {
    Route::get('/fcm-test', function () {
        return view('fcm-test', ['firebaseConfig' => config('services.firebase.web')]);
    });
}
