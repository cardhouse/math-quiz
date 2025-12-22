<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pages.quiz');
})->name('home');

Route::get('/records', function () {
    return view('pages.records');
})->name('records');
