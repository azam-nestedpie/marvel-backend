<?php

use App\Http\Controllers\Api\V1\Auth\AccessTokenController;
use App\Http\Controllers\Api\V1\Auth\CurrentUserController;
use App\Http\Controllers\Api\V1\Auth\NewPasswordController;
use App\Http\Controllers\Api\V1\Auth\PasswordController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetLinkController;
use App\Http\Controllers\Api\V1\CourseController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\FaqController;
use App\Http\Controllers\Api\V1\InquiryController;
use App\Http\Controllers\Api\V1\NewsletterSubscriptionController;
use App\Http\Controllers\Api\V1\PostCategoryController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\ProjectRequestController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\StudentRegistrationController;
use App\Http\Controllers\Api\V1\TeamMemberController;
use App\Http\Controllers\Api\V1\TestimonialController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1: authentication
|--------------------------------------------------------------------------
|
| Token based: log in to receive a Bearer token, then send it as
| "Authorization: Bearer {token}" on every other endpoint. Only login and
| the password reset flow are reachable without a token. There is no
| public sign-up; accounts are created by administrators.
|
*/

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('login', [AccessTokenController::class, 'store'])->middleware('throttle:login')->name('login');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:password-reset')->name('password.email');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:password-reset')->name('password.reset');

    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::get('me', [CurrentUserController::class, 'show'])->name('me');
        Route::put('password', [PasswordController::class, 'update'])->name('password.update');
        Route::post('logout', [AccessTokenController::class, 'destroy'])->name('logout');
        Route::post('logout-all', [AccessTokenController::class, 'destroyAll'])->name('logout-all');
    });
});

/*
|--------------------------------------------------------------------------
| API v1: authenticated endpoints
|--------------------------------------------------------------------------
|
| Everything below requires a valid, unexpired token belonging to an active
| account. Responses are marked "private" so shared caches (CDNs, proxies)
| never store them and serve them to someone without a token.
|
*/

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::middleware('cache.headers:private;max_age='.config('marvel.http_cache_max_age').';etag')->group(function (): void {
        Route::apiResource('departments', DepartmentController::class)->only(['index', 'show']);
        Route::apiResource('services', ServiceController::class)->only(['index', 'show']);
        Route::apiResource('projects', ProjectController::class)->only(['index', 'show']);
        Route::apiResource('products', ProductController::class)->only(['index', 'show']);
        Route::apiResource('courses', CourseController::class)->only(['index', 'show']);
        Route::apiResource('posts', PostController::class)->only(['index', 'show']);
        Route::get('post-categories', [PostCategoryController::class, 'index'])->name('post-categories.index');
        Route::get('faqs', [FaqController::class, 'index'])->name('faqs.index');
        Route::get('testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');
        Route::get('team-members', [TeamMemberController::class, 'index'])->name('team-members.index');
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    });

    Route::middleware('throttle:submissions')->group(function (): void {
        Route::post('inquiries', [InquiryController::class, 'store'])->name('inquiries.store');
        Route::post('project-requests', [ProjectRequestController::class, 'store'])->name('project-requests.store');
        Route::post('student-registrations', [StudentRegistrationController::class, 'store'])->name('student-registrations.store');
        Route::post('newsletter-subscriptions', [NewsletterSubscriptionController::class, 'store'])->name('newsletter-subscriptions.store');
    });
});
