<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\ShowLoginController;
use App\Http\Controllers\Google\ChooseGoogleCalendarController;
use App\Http\Controllers\Google\ConnectGoogleController;
use App\Http\Controllers\Google\DisconnectGoogleController;
use App\Http\Controllers\Google\GoogleCallbackController;
use App\Http\Controllers\ShowHomeController;
use App\Http\Controllers\ShowPrivacyController;
use App\Http\Controllers\ShowTeacherController;
use App\Http\Controllers\Teacher\Calendar\Events\CancelEventController;
use App\Http\Controllers\Teacher\Calendar\Events\CreateEventController;
use App\Http\Controllers\Teacher\Calendar\Events\DeleteEventController;
use App\Http\Controllers\Teacher\Calendar\Events\PlanEventController;
use App\Http\Controllers\Teacher\Calendar\Events\UpdateEventController;
use App\Http\Controllers\Teacher\Calendar\ShowCalendarController;
use App\Http\Controllers\Teacher\Calendar\UpdateAvailabilitiesController;
use App\Http\Controllers\Teacher\ShowDashboardController;
use App\Http\Controllers\Teacher\ShowSettingsController;
use App\Http\Controllers\Teacher\Student\CreateStudentController;
use App\Http\Controllers\Teacher\Student\ListStudentsController;
use App\Http\Controllers\Teacher\Student\UpdateStudentController;
use Illuminate\Routing\Router;

/** @var Router $router */

$router->get('/', ShowHomeController::class)->name('home');
$router->get('/privacy', ShowPrivacyController::class)->name('privacy');
$router->get('/your-teacher/{user:slug}', ShowTeacherController::class)->name('teachers.show');

$router->middleware('guest')->name('auth.')->group(function (Router $router) {
    $router->get('/login', ShowLoginController::class)->name('show');
    $router->post('/login', LoginController::class)->name('login');
});

$router->middleware('auth')->group(function (Router $router) {
    $router->post('/logout', LogoutController::class)->name('auth.logout');

    $router->get('/settings', ShowSettingsController::class)->name('settings');

    $router->prefix('auth/google')->name('google.')->group(function (Router $router) {
        $router->get('/', ConnectGoogleController::class)->name('connect');
        $router->get('/callback', GoogleCallbackController::class)->name('callback');
        $router->patch('/calendar', ChooseGoogleCalendarController::class)->name('calendar.update');
        $router->delete('/', DisconnectGoogleController::class)->name('disconnect');
    });

    $router->prefix('teacher')->name('teacher.')->group(function (Router $router) {
        $router->get('/', ShowDashboardController::class)->name('dashboard');

        $router->prefix('students')->name('students.')->group(function (Router $router) {
            $router->get('/', ListStudentsController::class)->name('index');
            $router->post('/', CreateStudentController::class)->name('store');
            $router->patch('/{student}', UpdateStudentController::class)->name('update');
        });

        $router->prefix('calendar')->name('calendar.')->group(function (Router $router) {
            $router->get('/', ShowCalendarController::class)->name('show');
            $router->put('/availabilities', UpdateAvailabilitiesController::class)->name('availabilities.update');

            $router->prefix('events')->name('events.')->group(function (Router $router) {
                $router->post('/', CreateEventController::class)->name('store');

                $router->prefix('{event}')->group(function (Router $router) {
                    $router->patch('/', UpdateEventController::class)->name('update');
                    $router->delete('/', DeleteEventController::class)->name('delete');
                    $router->patch('/plan', PlanEventController::class)->name('plan');
                    $router->patch('/cancel', CancelEventController::class)->name('cancel');
                });
            });
        });
    });
});
