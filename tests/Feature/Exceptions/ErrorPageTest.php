<?php

declare(strict_types=1);

namespace Tests\Feature\Exceptions;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\Feature\FeatureTestCase;

final class ErrorPageTest extends FeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
    }

    public function testUnknownUrlRendersErrorPageWith404(): void
    {
        // Act
        $actual = $this->getInertiaPage('/does-not-exist');

        // Assert
        $actual->assertNotFound();
        $actual->assertJsonPath('component', 'Error');
        $actual->assertJsonPath('props.statusCode', Response::HTTP_NOT_FOUND);
    }

    public function testUnhandledExceptionRendersErrorPageWith500AndIsLogged(): void
    {
        // Arrange
        $logger = Log::spy();
        Route::middleware('web')->get('/failing-route', fn() => throw new RuntimeException('Unexpected failure'));

        // Act
        $actual = $this->getInertiaPage('/failing-route');

        // Assert
        $actual->assertInternalServerError();
        $actual->assertJsonPath('component', 'Error');
        $actual->assertJsonPath('props.statusCode', Response::HTTP_INTERNAL_SERVER_ERROR);
        $logger->shouldHaveReceived('error')->once();
    }

    public function testNotFoundIsNotLogged(): void
    {
        // Arrange
        $logger = Log::spy();

        // Act
        $this->getInertiaPage('/does-not-exist');

        // Assert
        $logger->shouldNotHaveReceived('error');
    }

    public function testGuestIsStillRedirectedToLogin(): void
    {
        // Act
        $actual = $this->getInertiaPage('/teacher/calendar');

        // Assert
        $actual->assertRedirect('/login');
    }
}
