<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn() => redirect('/login'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn() => Inertia::render('Dashboard'))->name('dashboard');
    Route::get('/workflows', fn() => Inertia::render('Workflows/Index'))->name('workflows.index');
    Route::get('/workflows/create', fn() => Inertia::render('Workflows/Create'))->name('workflows.create');
    Route::get('/workflows/{id}', fn($id) => Inertia::render('Workflows/Show', ['workflowId' => $id]))->name('workflows.show');
    Route::get('/workflows/{id}/edit', fn($id) => Inertia::render('Workflows/Edit', ['workflowId' => $id]))->name('workflows.edit');
    Route::get('/profile', fn() => Inertia::render('Profile/Edit'))->name('profile.edit');
});

require __DIR__ . '/auth.php';
