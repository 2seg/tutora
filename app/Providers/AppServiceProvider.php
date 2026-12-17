<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Availability\AvailabilityRepository;
use App\Repositories\Availability\EloquentAvailabilityRepository;
use App\Repositories\Event\EloquentEventRepository;
use App\Repositories\Event\EventRepository;
use App\Repositories\GoogleAccount\EloquentGoogleAccountRepository;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Repositories\Student\EloquentStudentRepository;
use App\Repositories\Student\StudentRepository;
use App\Repositories\User\EloquentUserRepository;
use App\Repositories\User\UserRepository;
use App\Services\Calendar\CalendarGateway;
use App\Services\Calendar\GoogleCalendarGateway;
use Google\Client as GoogleClient;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        StudentRepository::class => EloquentStudentRepository::class,
        EventRepository::class => EloquentEventRepository::class,
        AvailabilityRepository::class => EloquentAvailabilityRepository::class,
        GoogleAccountRepository::class => EloquentGoogleAccountRepository::class,
        UserRepository::class => EloquentUserRepository::class,
        CalendarGateway::class => GoogleCalendarGateway::class,
    ];

    public function register(): void
    {
        $this->app->bind(
            StatefulGuard::class,
            function (Application $app): StatefulGuard {
                /** @var StatefulGuard */
                return $app->make(AuthManager::class)->guard('web');
            }
        );

        $this->app->bind(
            GoogleClient::class,
            function (Application $app): GoogleClient {
                $config = $app->make(Repository::class);

                return new GoogleClient([
                    'client_id' => $config->get('services.google.client_id'),
                    'client_secret' => $config->get('services.google.client_secret'),
                    'redirect_uri' => $config->get('services.google.redirect'),
                ]);
            }
        );
    }
}
