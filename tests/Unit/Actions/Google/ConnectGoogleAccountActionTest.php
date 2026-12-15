<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Google;

use App\Actions\Google\ConnectGoogleAccountAction;
use App\Exceptions\CalendarConnectionFailed;
use App\Models\User;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;
use Mockery;
use Mockery\MockInterface;
use Tests\Unit\UnitTestCase;

final class ConnectGoogleAccountActionTest extends UnitTestCase
{
    private readonly CalendarGateway|MockInterface $calendarGateway;
    private readonly GoogleAccountRepository|MockInterface $googleAccountRepository;
    private readonly ConnectGoogleAccountAction $connectGoogleAccount;

    protected function setUp(): void
    {
        $this->calendarGateway = Mockery::mock(CalendarGateway::class);
        $this->googleAccountRepository = Mockery::mock(GoogleAccountRepository::class);
        $this->connectGoogleAccount = new ConnectGoogleAccountAction(
            $this->calendarGateway,
            $this->googleAccountRepository,
        );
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
        $this->connectGoogleAccount->handle($user, 'authorization-code');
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
        $this->connectGoogleAccount->handle(new User(), 'authorization-code');
    }
}
