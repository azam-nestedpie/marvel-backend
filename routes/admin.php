<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AccountSessionController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AttachmentController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CourseBatchController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\InboxCountController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\InvitationAcceptanceController;
use App\Http\Controllers\Admin\InvitationController;
use App\Http\Controllers\Admin\NewsletterSubscriberController;
use App\Http\Controllers\Admin\OptionsController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ProjectRequestController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StudentRegistrationController;
use App\Http\Controllers\Admin\TeamMemberController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\UploadController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin Panel
|--------------------------------------------------------------------------
|
| Loaded with the "web" middleware group and the /admin prefix. The JSON API
| lives under /admin/api and uses session authentication with CSRF protection.
| Every other /admin URL serves the Vue single-page app.
|
| Sign-in, sign-out, password reset, email verification, password changes and
| two-factor management are Fortify routes on the same /admin/api prefix
| (see config/fortify.php and App\Providers\FortifyServiceProvider).
|
| Every endpoint is guarded by a permission (App\Enums\Permission), never a
| role name, so roles can be reshaped from the admin panel safely.
|
*/

$can = fn (Permission $permission): string => 'can:'.$permission->value;

Route::prefix('api')->name('admin.api.')->group(function () use ($can): void {
    // Accepting an invitation (no account yet).
    Route::middleware('throttle:10,1')->group(function (): void {
        Route::get('invitations/{token}', [InvitationAcceptanceController::class, 'show'])->name('invitations.show');
        Route::post('invitations/{token}/accept', [InvitationAcceptanceController::class, 'store'])->name('invitations.accept');
    });

    // Signed in: own account and security, reachable even before 2FA setup and
    // email verification are complete so the user can finish them.
    Route::middleware(['auth', 'auth.session', 'active'])->group(function () use ($can): void {
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::get('account/sessions', [AccountSessionController::class, 'index'])->name('account.sessions.index');
        Route::delete('account/sessions/{id}', [AccountSessionController::class, 'destroy'])->middleware('password.confirm')->name('account.sessions.destroy');
        Route::delete('account/sessions', [AccountSessionController::class, 'destroyOthers'])->middleware('password.confirm')->name('account.sessions.destroy-others');

        // The admin panel itself.
        Route::middleware(['verified', $can(Permission::AccessAdmin), 'two-factor'])->group(function () use ($can): void {
            Route::get('dashboard', DashboardController::class)->middleware($can(Permission::ViewDashboard))->name('dashboard');
            Route::get('options', OptionsController::class)->name('options');
            Route::get('inbox-counts', InboxCountController::class)->middleware($can(Permission::ViewInbox))->name('inbox-counts');
            Route::post('uploads', [UploadController::class, 'store'])->middleware('throttle:60,1')->name('uploads.store');

            // Website content
            $content = [
                'departments' => [DepartmentController::class, Permission::ManageContent],
                'services' => [ServiceController::class, Permission::ManageContent],
                'projects' => [ProjectController::class, Permission::ManageContent],
                'products' => [ProductController::class, Permission::ManageContent],
                'testimonials' => [TestimonialController::class, Permission::ManageContent],
                'team-members' => [TeamMemberController::class, Permission::ManageContent],
                'faqs' => [FaqController::class, Permission::ManageContent],
                'posts' => [PostController::class, Permission::ManageBlog],
                'post-categories' => [PostCategoryController::class, Permission::ManageBlog],
                'courses' => [CourseController::class, Permission::ManageAcademy],
                'course-batches' => [CourseBatchController::class, Permission::ManageAcademy],
            ];

            foreach ($content as $uri => [$controller, $permission]) {
                Route::apiResource($uri, $controller)->parameters([$uri => 'id'])->whereNumber('id')->middleware($can($permission));
            }

            // Inbox: view, triage, delete are separate permissions.
            $inbox = [
                'inquiries' => InquiryController::class,
                'project-requests' => ProjectRequestController::class,
                'student-registrations' => StudentRegistrationController::class,
            ];

            foreach ($inbox as $uri => $controller) {
                Route::get($uri, [$controller, 'index'])->middleware($can(Permission::ViewInbox))->name("{$uri}.index");
                Route::get("{$uri}/{id}", [$controller, 'show'])->whereNumber('id')->middleware($can(Permission::ViewInbox))->name("{$uri}.show");
                Route::put("{$uri}/{id}", [$controller, 'update'])->whereNumber('id')->middleware($can(Permission::ManageInbox))->name("{$uri}.update");
                Route::delete("{$uri}/{id}", [$controller, 'destroy'])->whereNumber('id')->middleware($can(Permission::DeleteSubmissions))->name("{$uri}.destroy");
            }

            Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])->middleware($can(Permission::ViewInbox))->name('attachments.download');

            // Staff, invitations, roles
            Route::middleware($can(Permission::ManageUsers))->group(function (): void {
                Route::get('users', [UserController::class, 'index'])->name('users.index');
                Route::get('users/{id}', [UserController::class, 'show'])->whereNumber('id')->name('users.show');
                Route::put('users/{id}', [UserController::class, 'update'])->whereNumber('id')->middleware('password.confirm')->name('users.update');
                Route::delete('users/{id}', [UserController::class, 'destroy'])->whereNumber('id')->middleware('password.confirm')->name('users.destroy');
                Route::delete('users/{id}/two-factor', [UserController::class, 'resetTwoFactor'])->whereNumber('id')->middleware('password.confirm')->name('users.two-factor.destroy');
                Route::post('users/{id}/password-reset', [UserController::class, 'sendPasswordReset'])->whereNumber('id')->middleware('throttle:6,1')->name('users.password-reset');

                Route::get('invitations', [InvitationController::class, 'index'])->name('invitations.index');
                Route::post('invitations', [InvitationController::class, 'store'])->middleware(['password.confirm', 'throttle:20,1'])->name('invitations.store');
                Route::post('invitations/{invitation}/resend', [InvitationController::class, 'resend'])->middleware('throttle:6,1')->name('invitations.resend');
                Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy'])->name('invitations.destroy');

                Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
            });

            Route::middleware([$can(Permission::ManageRoles), 'password.confirm'])->group(function (): void {
                Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
                Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
                Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
            });

            Route::get('activity', [ActivityLogController::class, 'index'])->middleware($can(Permission::ViewActivity))->name('activity.index');

            Route::middleware($can(Permission::ManageSettings))->group(function (): void {
                Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
                Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
            });

            Route::middleware($can(Permission::ManageSubscribers))->group(function (): void {
                Route::get('newsletter-subscribers/export', [NewsletterSubscriberController::class, 'export'])->name('newsletter-subscribers.export');
                Route::apiResource('newsletter-subscribers', NewsletterSubscriberController::class)->only(['index', 'destroy'])->parameters(['newsletter-subscribers' => 'id'])->whereNumber('id');
            });
        });
    });

    Route::fallback(fn () => response()->json(['message' => 'Not found.'], 404));
});

Route::view('/{path?}', 'admin')->where('path', '^(?!api(/|$)).*$')->name('admin.spa');
