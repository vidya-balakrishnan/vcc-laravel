<?php

declare(strict_types=1);

use App\Http\Controllers\Account\PasswordController;
use App\Http\Controllers\Admin\ManualCategoryController;
use App\Http\Controllers\Admin\ManualController;
use App\Http\Controllers\Admin\MoveManualCategoryController;
use App\Http\Controllers\Admin\MultisiteCallTypeController;
use App\Http\Controllers\Admin\MultisiteClientController;
use App\Http\Controllers\Admin\SiteAccountController;
use App\Http\Controllers\Admin\SiteAdminController;
use App\Http\Controllers\Admin\SiteController;
use App\Http\Controllers\Admin\SystemUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Calls\CallChildrenController;
use App\Http\Controllers\Calls\CallCommentController;
use App\Http\Controllers\Calls\CallController;
use App\Http\Controllers\Calls\CallMessageController;
use App\Http\Controllers\Calls\CallRecordingController;
use App\Http\Controllers\Calls\CallScriptController;
use App\Http\Controllers\Calls\CallSegmentsController;
use App\Http\Controllers\ClientUsers\ClientUserCallTypeController;
use App\Http\Controllers\ClientUsers\ClientUserController;
use App\Http\Controllers\CurrentSiteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManualFileController;
use App\Http\Controllers\Minders\MessageMinderController;
use App\Http\Controllers\Minders\MinderController;
use App\Http\Controllers\Minders\SystemMinderController;
use App\Http\Controllers\OnCall\CallListController;
use App\Http\Controllers\OnCall\EmployeeController;
use App\Http\Controllers\OnCall\OnCallController;
use App\Http\Controllers\OnCall\ScheduleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Tools\ManualLibraryController;
use App\Http\Controllers\Tools\ToolsController;
use App\Http\Controllers\Tools\TrainingVideoController;
use App\Http\Controllers\Tools\VcqMonitorController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| Each admin module only resolves its own kind of account; anything else is a 404.
*/
Route::bind('systemUser', fn(string $id): User => User::query()->manageableSystemAdmins()->findOrFail($id));
Route::bind('siteAdmin', fn(string $id): User => User::query()->siteAdmins()->findOrFail($id));
Route::bind('clientUser', fn(string $id): User => User::query()->clientUsers()->findOrFail($id));
Route::bind('multisiteClient', fn(string $id): User => User::query()->multisiteClients()->findOrFail($id));

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::put('current-site', CurrentSiteController::class)->name('current-site');

    Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');

    Route::middleware('openanswer')->group(function (): void {
        Route::get('minders', [MinderController::class, 'index'])->name('minders.index');
        Route::resource('minders/system', SystemMinderController::class)->except('show')
            ->names('minders.system')->parameters(['system' => 'systemMinder']);
        Route::resource('minders/message', MessageMinderController::class)->except('show')
            ->names('minders.message')->parameters(['message' => 'messageMinder'])->whereNumber('messageMinder');

        Route::prefix('on-call')->name('on-call.')->group(function (): void {
            Route::get('/', [OnCallController::class, 'index'])->name('index');
            Route::resource('employees', EmployeeController::class)->except(['index', 'show'])->whereNumber('employee');
            Route::resource('lists', CallListController::class)->except(['index', 'show'])->whereNumber('list');
            Route::resource('lists.schedules', ScheduleController::class)->except(['index', 'show'])->whereNumber(['list', 'schedule']);
        });
    });

    Route::get('client-users/call-types', ClientUserCallTypeController::class)->name('client-users.call-types');
    Route::resource('client-users', ClientUserController::class)->parameters(['client-users' => 'clientUser']);

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('reports', [ReportController::class, 'store'])->name('reports.open');

    Route::prefix('tools')->name('tools.')->middleware('can:use-tools')->group(function (): void {
        Route::get('/', [ToolsController::class, 'index'])->name('index');
        Route::get('manuals', [ManualLibraryController::class, 'index'])->name('manuals');
        Route::get('videos', [TrainingVideoController::class, 'index'])->name('videos');
        Route::get('videos/{video}', [TrainingVideoController::class, 'show'])->name('videos.show');
        Route::get('vcq-monitors', [VcqMonitorController::class, 'index'])->name('vcq-monitors');
    });

    Route::prefix('calls')->name('calls.')->group(function (): void {
        Route::get('/', [CallController::class, 'index'])->name('index');
        Route::get('messages/{message}', CallMessageController::class)->whereNumber('message')->name('message');
        Route::get('{call}/children', CallChildrenController::class)->name('children');
        Route::get('{call}/segments', CallSegmentsController::class)->name('segments');
        Route::get('{call}/script', CallScriptController::class)->name('script');
        Route::get('{call}/recording', CallRecordingController::class)->name('recording');
        Route::get('{call}/segments/{segment}/recording', CallRecordingController::class)->where('segment', '[\w.\-]+')->name('segment-recording');
        Route::get('{call}/comment/edit', [CallCommentController::class, 'edit'])->name('comment.edit');
        Route::put('{call}/comment', [CallCommentController::class, 'update'])->name('comment.update');
    });
    Route::get('manuals/{manual}', ManualFileController::class)->name('manuals.open');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('system-users', SystemUserController::class)->parameters(['system-users' => 'systemUser']);
        Route::resource('site-admins', SiteAdminController::class)->parameters(['site-admins' => 'siteAdmin']);

        Route::get('multisite-clients/call-types', MultisiteCallTypeController::class)->name('multisite-clients.call-types');
        Route::resource('multisite-clients', MultisiteClientController::class)->parameters(['multisite-clients' => 'multisiteClient']);
        Route::get('sites/{site}/accounts', SiteAccountController::class)->name('sites.accounts');
        Route::resource('sites', SiteController::class);

        Route::resource('manuals', ManualController::class)->except('show');
        Route::post('manual-categories/{manualCategory}/move', MoveManualCategoryController::class)->name('manual-categories.move');
        Route::resource('manual-categories', ManualCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});
