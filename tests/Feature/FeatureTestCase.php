<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;

abstract class FeatureTestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUpTraits(): array
    {
        $database = $this->app->make(ConnectionInterface::class)->getDatabaseName();

        if (!str_starts_with($database, 'testing')) {
            $this->fail("Refusing to run tests against non-test database [{$database}].");
        }

        return parent::setUpTraits();
    }

    protected function getInertiaPage(string $uri, array $headers = []): TestResponse
    {
        $inertiaVersion = $this->app->make(HandleInertiaRequests::class)
            ->version($this->app->make(Request::class));

        return $this->get($uri, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $inertiaVersion,
            ...$headers,
        ]);
    }
}
