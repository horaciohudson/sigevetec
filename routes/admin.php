<?php

use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('mensagens', [ContactMessageController::class, 'index'])->name('messages.index');
        Route::get('mensagens/{contactMessage}', [ContactMessageController::class, 'show'])->name('messages.show');
        Route::patch('mensagens/{contactMessage}', [ContactMessageController::class, 'update'])->name('messages.update');
        Route::delete('mensagens/{contactMessage}', [ContactMessageController::class, 'destroy'])->name('messages.destroy');

        Route::resource('projetos', ProjectController::class)
            ->except('show')
            ->names('projects')
            ->parameters(['projetos' => 'project']);

        Route::resource('servicos', ServiceController::class)
            ->except('show')
            ->names('services')
            ->parameters(['servicos' => 'service']);
    });
