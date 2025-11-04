<?php

use Illuminate\Support\Facades\Route;

// Reidreccion a Loqin desde el root
Route::get('/', function () {
    return redirect('/login');
});
// Vista de Login
Route::get('/login', function () {
    return view('login');
})->name('login');
// Vista de Dashboard Cliente
Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');
// Vista de Administrador
Route::get('/admin', function () {
    return view('admin.index');
})->name('admin');
