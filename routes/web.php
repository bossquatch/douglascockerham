<?php

use App\Http\Controllers\InstructorAdminController;
use App\Http\Controllers\InstructorIntakeController;
use App\Http\Controllers\WowRecipeSnapshotController;
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/em/training', [InstructorIntakeController::class, 'create'])
    ->name('instructors.create');
Route::post('/em/training', [InstructorIntakeController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('instructors.store');
Route::get('/em/training/thank-you', [InstructorIntakeController::class, 'success'])
    ->name('instructors.success');
Route::redirect('/region7/instructors', '/em/training');

Route::get('/em/classes/g300', function () {
	return view('g300');
})->name('g300');

Route::get('/em/classes/g400', function () {
	return view('g400');
})->name('g400');

Route::get('/wow/api/darvor/recipes', WowRecipeSnapshotController::class)
    ->middleware('throttle:10,1')
    ->name('wow.recipes.snapshot');

Route::middleware(['auth'])->group(function () {
    Route::get('/wow', \App\Http\Controllers\WowDashboardController::class)->name('wow.dashboard');
    Route::post('/wow/auctions/refresh', [\App\Http\Controllers\WowDashboardController::class, 'refreshAuctions'])
        ->middleware('throttle:2,1')->name('wow.auctions.refresh');
    Route::post('/wow/character/refresh', [\App\Http\Controllers\WowDashboardController::class, 'refreshCharacter'])
        ->middleware('throttle:2,1')->name('wow.character.refresh');
    Route::get('/wow/character', \App\Http\Controllers\WowCharacterLookupController::class)
        ->middleware('throttle:8,1')->name('wow.lookup');
    Route::post('/wow/battle-net/connect', [\App\Http\Controllers\WowBattleNetRosterController::class, 'connect'])
        ->middleware('throttle:8,1')->block()->name('wow.roster.connect');
    Route::get('/wow/battle-net/callback', [\App\Http\Controllers\WowBattleNetRosterController::class, 'callback'])
        ->middleware('throttle:8,1')->block(30, 10)->name('wow.roster.callback');
    Route::post('/wow/battle-net/disconnect', [\App\Http\Controllers\WowBattleNetRosterController::class, 'disconnect'])
        ->block()->name('wow.roster.disconnect');
    Route::redirect('/region7/instructors/admin', '/em/training/admin');
    Route::redirect('dashboard', '/em/training/admin')->name('dashboard');
    Route::redirect('inventory', '/em/training/admin')->name('inventory');

    Route::prefix('em/training/admin')->name('instructors.admin.')->group(function () {
        Route::get('/', [InstructorAdminController::class, 'index'])->name('index');
        Route::get('/export', [InstructorAdminController::class, 'export'])->name('export');
        Route::patch('/capabilities/{capability}', [InstructorAdminController::class, 'update'])->name('update');
    });

    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', Profile::class)->name('settings.profile');
    Route::get('settings/password', Password::class)->name('settings.password');
    Route::get('settings/appearance', Appearance::class)->name('settings.appearance');
});

Route::get('/board', function () {
	return view('shelter_board');
})->name('board');

require __DIR__.'/auth.php';
