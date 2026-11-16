<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Site\AboutController;
use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\ProjectController;
use App\Http\Controllers\Site\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('servicos', ServiceController::class)->name('services.index');
Route::get('projetos', [ProjectController::class, 'index'])->name('projects.index');
Route::get('projetos/{project}', [ProjectController::class, 'show'])->name('projects.show');
Route::get('sobre', AboutController::class)->name('about');
Route::get('contato', [ContactController::class, 'create'])->name('contact.create');
Route::post('contato', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

require __DIR__.'/admin.php';
require __DIR__.'/settings.php';
