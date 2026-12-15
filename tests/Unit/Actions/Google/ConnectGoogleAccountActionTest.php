<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Google;

use App\Actions\Google\ConnectGoogleAccountAction;
use App\Exceptions\CalendarConnectionFailed;
use App\Models\User;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Unit\UnitTestCase;

final class ConnectGoogleAccountActionTest extends UnitTestCase
{
    private readonly CalendarGateway|MockInterface $calendarGateway;
    private readonly GoogleAccountRepository|MockInterface $googleAccountRepository;
    private readonly Store $session;
    private readonly ConnectGoogleAccountAction $connectGoogleAccount;

    protected function setUp(): void
    {
        $this->calendarGateway = Mockery::mock(CalendarGateway::class);
        $this->googleAccountRepository = Mockery::mock(GoogleAccountRepository::class);
        $this->session = new Store('session', new ArraySessionHandler(10));
        $this->session->put('google_oauth_state', 'expected-state');
        $this->connectGoogleAccount = new ConnectGoogleAccountAction(
            $this->calendarGateway,
            $this->googleAccountRepository,
            $this->session,
        );
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function failingCallbacks(): iterable
    {
        $connectionFailed = 'settings.google.errors.connection_failed';

        yield 'missing state' => ['', 'code', '', $connectionFailed];
        yield 'wrong state' => ['wrong', 'code', '', $connectionFailed];
        yield 'missing code' => ['expected-state', '', '', $connectionFailed];
        yield 'access denied' => [
            'expected-state',
            '',
            'access_denied',
            'settings.google.errors.access_denied',
        ];
    }

    public function testItStoresTheRefreshToken(): void
    {
        // Arrange
        $user = new User();
        $this->calendarGateway->shouldReceive('exchangeCodeForRefreshToken')
            ->once()
            ->with('authorization-code')
            ->andReturn('refresh-token');

        // Assert
        $this->googleAccountRepository->shouldReceive('storeForUser')->once()->with($user, 'refresh-token');

        // Act
        $this->connectGoogleAccount->handle($user, 'expected-state', 'authorization-code', '');
    }

    public function testItForgetsTheStateOnceUsed(): void
    {
        // Arrange
        $this->calendarGateway->shouldReceive('exchangeCodeForRefreshToken')->andReturn('refresh-token');
        $this->googleAccountRepository->shouldReceive('storeForUser');

        // Act
        $this->connectGoogleAccount->handle(new User(), 'expected-state', 'authorization-code', '');

        // Assert
        $this->assertFalse($this->session->has('google_oauth_state'));
    }

    #[DataProvider('failingCallbacks')]
    public function testItFailsWithTheMatchingMessage(
        string $state,
        string $authorizationCode,
        string $error,
        string $expected,
    ): void {
        // Assert
        $this->expectExceptionObject(new CalendarConnectionFailed($expected));
        $this->calendarGateway->shouldNotReceive('exchangeCodeForRefreshToken');

        // Act
        $this->connectGoogleAccount->handle(new User(), $state, $authorizationCode, $error);
    }

    public function testItFailsWhenNoConnectionWasStarted(): void
    {
        // Assert
        $this->expectException(CalendarConnectionFailed::class);

        // Arrange
        $this->session->forget('google_oauth_state');

        // Act
        $this->connectGoogleAccount->handle(new User(), '', 'authorization-code', '');
    }

    public function testItStoresNothingWhenTheConnectionFails(): void
    {
        // Assert
        $this->expectException(CalendarConnectionFailed::class);
        $this->googleAccountRepository->shouldNotReceive('storeForUser');

        // Arrange
        $this->calendarGateway->shouldReceive('exchangeCodeForRefreshToken')
            ->once()
            ->andThrow(new CalendarConnectionFailed());

        // Act
        $this->connectGoogleAccount->handle(new User(), 'expected-state', 'authorization-code', '');
    }
}
