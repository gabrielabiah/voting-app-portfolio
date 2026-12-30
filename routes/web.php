<?php

use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\ConfigurationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\ResultsController as AdminResultsController;
use App\Http\Controllers\Admin\VotedListController;
use App\Http\Controllers\Admin\ResetController;
use App\Http\Controllers\Admin\TokenController as AdminTokenController;
use App\Http\Controllers\Auth\StaffAuthController;
use App\Http\Controllers\Ec\TokenController as EcTokenController;
use App\Http\Controllers\Ec\DashboardController as EcDashboardController;
use App\Http\Controllers\Ec\ResultsController as EcResultsController;
use App\Http\Controllers\Ec\VotedListsController;
use App\Http\Controllers\Voting\VoterAuthController;
use App\Http\Controllers\Voting\VoterSessionKeepaliveController;
use App\Http\Controllers\Voting\VotingPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [VoterAuthController::class, 'showLogin'])->middleware('voting.open');

Route::middleware('guest')->group(function () {
    Route::get('/login', [StaffAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [StaffAuthController::class, 'login']);
});

Route::post('/logout', [StaffAuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/positions', [PositionController::class, 'index'])->name('positions.index');
    Route::post('/positions', [PositionController::class, 'store'])->name('positions.store');
    Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');
    Route::get('/candidates', [CandidateController::class, 'index'])->name('candidates.index');
    Route::post('/candidates', [CandidateController::class, 'store'])->name('candidates.store');
    Route::delete('/candidates/{candidate}', [CandidateController::class, 'destroy'])->name('candidates.destroy');
    Route::get('/tokens', [AdminTokenController::class, 'index'])->name('tokens.index');
    Route::match(['get', 'post'], '/tokens/lookup', [AdminTokenController::class, 'lookup'])->name('tokens.lookup');
    Route::get('/tokens/feed', [AdminTokenController::class, 'feed'])->name('tokens.feed');
    Route::post('/tokens', [AdminTokenController::class, 'store'])->name('tokens.store');
    Route::post('/tokens/import', [AdminTokenController::class, 'import'])->name('tokens.import');
    Route::post('/tokens/generate', [AdminTokenController::class, 'generate'])->name('tokens.generate');
    Route::get('/tokens/export', [AdminTokenController::class, 'export'])->name('tokens.export');
    Route::get('/tokens/export-cards', [AdminTokenController::class, 'exportCards'])->name('tokens.export-cards');
    Route::post('/tokens/bulk-delete', [AdminTokenController::class, 'bulkDestroy'])->name('tokens.bulk-destroy');
    Route::post('/tokens/bulk-verify', [AdminTokenController::class, 'bulkVerify'])->name('tokens.bulk-verify');
    Route::post('/tokens/bulk-unverify', [AdminTokenController::class, 'bulkUnverify'])->name('tokens.bulk-unverify');
    Route::post('/tokens/verify-all', [AdminTokenController::class, 'verifyAll'])->name('tokens.verify-all');
    Route::post('/tokens/unverify-all', [AdminTokenController::class, 'unverifyAll'])->name('tokens.unverify-all');
    Route::post('/tokens/verify', [AdminTokenController::class, 'verify'])->name('tokens.verify');
    Route::post('/tokens/{voter}/reactivate', [AdminTokenController::class, 'reactivate'])->name('tokens.reactivate');
    Route::delete('/tokens/{voter}', [AdminTokenController::class, 'destroy'])->name('tokens.destroy');
    Route::get('/results', [AdminResultsController::class, 'index'])->name('results');
    Route::get('/results/feed', [AdminResultsController::class, 'feed'])->name('results.feed');
    Route::get('/voted-list', [VotedListController::class, 'index'])->name('voted-list');
    Route::get('/voted-list/feed', [VotedListController::class, 'feed'])->name('voted-list.feed');
    Route::get('/configuration', [ConfigurationController::class, 'index'])->name('configuration.index');
    Route::post('/configuration', [ConfigurationController::class, 'store'])->name('configuration.store');
    Route::post('/configuration/tokens', [ConfigurationController::class, 'storeTokens'])->name('configuration.tokens');
    Route::post('/configuration/theme', [ConfigurationController::class, 'storeTheme'])->name('configuration.theme');
    Route::post('/configuration/voting-session', [ConfigurationController::class, 'updateVotingSession'])->name('configuration.voting-session');
    Route::get('/reset', [ResetController::class, 'index'])->name('reset.index');
    Route::post('/reset', [ResetController::class, 'store'])->name('reset.store');
});

Route::middleware(['auth', 'role:ec'])->prefix('ec')->name('ec.')->group(function () {
    Route::get('/', EcDashboardController::class)->name('dashboard');
    Route::get('/tokens', [EcTokenController::class, 'index'])->name('tokens.index');
    Route::match(['get', 'post'], '/tokens/lookup', [EcTokenController::class, 'lookup'])->name('tokens.lookup');
    Route::get('/tokens/feed', [EcTokenController::class, 'feed'])->name('tokens.feed');
    Route::post('/tokens/verify', [EcTokenController::class, 'verify'])->name('tokens.verify');
    Route::get('/results', [EcResultsController::class, 'index'])->name('results');
    Route::get('/results/feed', [EcResultsController::class, 'feed'])->name('results.feed');
    Route::get('/voted-lists', [VotedListsController::class, 'index'])->name('voted-lists');
    Route::get('/voted-lists/feed', [VotedListsController::class, 'feed'])->name('voted-lists.feed');
});

Route::prefix('vote')->name('vote.')->group(function () {
    Route::get('/keepalive', VoterSessionKeepaliveController::class)->name('keepalive');

    Route::middleware('voting.open')->group(function () {
        Route::get('/login', [VoterAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [VoterAuthController::class, 'login']);
        Route::post('/logout', [VoterAuthController::class, 'logout'])->name('logout');
        Route::get('/already-completed', [VoterAuthController::class, 'alreadyCompleted'])->name('already-completed');

        Route::middleware('voter')->group(function () {
            Route::get('/portal', [VotingPortalController::class, 'show'])->name('portal');
            Route::post('/portal', [VotingPortalController::class, 'store'])->name('portal.store');
        });
    });
});
