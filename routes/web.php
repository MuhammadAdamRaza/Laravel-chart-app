<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CallController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StoryController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('/two-factor', [AuthController::class, 'showTwoFactor'])->name('two-factor.show');
    Route::post('/two-factor', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:10,1')->name('two-factor.verify');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('conversations.index'));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::post('/conversations/direct', [ConversationController::class, 'storeDirect'])->name('conversations.direct');
    Route::post('/conversations/group', [ConversationController::class, 'storeGroup'])->name('conversations.group');
    Route::get('/messages/search', [MessageController::class, 'search'])->name('messages.search');
    Route::post('/notifications/read', [MessageController::class, 'markNotificationsRead'])->name('notifications.read');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/two-factor', [ProfileController::class, 'toggleTwoFactor'])->name('profile.two-factor');
    Route::get('/accounts/add', [AuthController::class, 'showAddAccount'])->name('accounts.add');
    Route::post('/accounts/add', [AuthController::class, 'addAccountLogin'])->middleware('throttle:10,1')->name('accounts.add.store');
    Route::post('/accounts/switch/{user}', [AuthController::class, 'switchAccount'])->name('accounts.switch');
    Route::get('/calls/incoming', [CallController::class, 'incoming'])->name('calls.incoming');
    Route::get('/join/{token}', [ConversationController::class, 'joinByInvite'])->name('conversations.join');
    Route::post('/stories', [StoryController::class, 'store'])->name('stories.store');
    Route::post('/stories/{story}/view', [StoryController::class, 'view'])->name('stories.view');
    Route::delete('/stories/{story}', [StoryController::class, 'destroy'])->name('stories.destroy');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    Route::middleware('conversation.member')->group(function () {
        Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
        Route::get('/conversations/{conversation}/export', [ConversationController::class, 'export'])->name('conversations.export');
        Route::post('/conversations/{conversation}/disappearing', [ConversationController::class, 'updateDisappearingTimer'])->name('conversations.disappearing');
        Route::post('/conversations/{conversation}/invite', [ConversationController::class, 'generateInviteLink'])->name('conversations.invite');
        Route::post('/conversations/{conversation}/polls', [PollController::class, 'store'])->name('polls.store');
        Route::post('/conversations/{conversation}/call-signal', [CallController::class, 'signal'])->middleware('throttle:60,1')->name('calls.signal');
        Route::get('/conversations/{conversation}/call-signal', [CallController::class, 'poll'])->name('calls.poll');
        Route::post('/conversations/{conversation}/pin', [ConversationController::class, 'togglePin'])->name('conversations.pin');
        Route::post('/conversations/{conversation}/mute', [ConversationController::class, 'toggleMute'])->name('conversations.mute');
        Route::post('/conversations/{conversation}/archive', [ConversationController::class, 'toggleArchive'])->name('conversations.archive');
        Route::post('/conversations/{conversation}/members', [ConversationController::class, 'addMember'])->name('conversations.members.add');
        Route::delete('/conversations/{conversation}/members/{member}', [ConversationController::class, 'removeMember'])->name('conversations.members.remove');
        Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index'])->name('messages.index');
        Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store'])->middleware('throttle:60,1')->name('messages.store');
        Route::post('/conversations/{conversation}/typing', [MessageController::class, 'typing'])->middleware('throttle:60,1')->name('conversations.typing');
    });

    Route::patch('/messages/{message}', [MessageController::class, 'update'])->name('messages.update');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
    Route::post('/messages/{message}/reactions', [MessageController::class, 'toggleReaction'])->middleware('throttle:60,1')->name('messages.reactions');
    Route::post('/messages/{message}/forward', [MessageController::class, 'forward'])->name('messages.forward');
    Route::post('/messages/{message}/pin', [MessageController::class, 'togglePin'])->name('messages.pin');
    Route::post('/messages/{message}/star', [MessageController::class, 'toggleStar'])->name('messages.star');
    Route::post('/polls/{poll}/vote', [PollController::class, 'vote'])->name('polls.vote');

    Route::post('/users/{user}/block', [ModerationController::class, 'block'])->name('users.block');
    Route::delete('/users/{user}/block', [ModerationController::class, 'unblock'])->name('users.unblock');
    Route::post('/reports', [ModerationController::class, 'report'])->name('reports.store');
});
