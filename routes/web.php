<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectsController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\TimeEntriesController;
use App\Http\Controllers\UserActionsController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\WorkTypesController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/home');
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
    Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');
});

// Public registration remains disabled; administrators provision accounts.
Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('home', [HomeController::class, 'index'])->name('home');
    foreach (['roles' => RolesController::class, 'users' => UsersController::class, 'projects' => ProjectsController::class, 'work_types' => WorkTypesController::class, 'time_entries' => TimeEntriesController::class] as $resource => $controller) {
        Route::resource($resource, $controller);
        Route::post($resource.'_mass_destroy', [$controller, 'massDestroy'])->name($resource.'.mass_destroy');
    }
    Route::resource('user_actions', UserActionsController::class)->only('index');
    Route::resource('reports', ReportsController::class)->only('index');
});
