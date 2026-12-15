<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Google;

use App\Actions\Google\DisconnectGoogleAccountAction;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;
use Mockery;
use Mockery\MockInterface;
use Tests\Unit\UnitTestCase;

final class DisconnectGoogleAccountActionTest extends UnitTestCase
{
    private readonly CalendarGateway|MockInterface $calendarGateway;
    private readonly GoogleAccountRepository|MockInterface $googleAccountRepository;
    private readonly DisconnectGoogleAccountAction $disconnectGoogleAccount;

    protected function setUp(): void
    {
        $this->calendarGateway = Mockery::mock(CalendarGateway::class);
        $this->googleAccountRepository = Mockery::mock(GoogleAccountRepository::class);
        $this->disconnectGoogleAccount = new DisconnectGoogleAccountAction(
            $this->calendarGateway,
            $this->googleAccountRepository,
        );
    }

    public function testItRevokesTheAccessThenDeletesTheAccount(): void
    {
        // Arrange
        $user = new User();
        $googleAccount = $this->makeGoogleAccount();
        $this->googleAccountRepository->shouldReceive('getFromUser')->with($user)->andReturn($googleAccount);
        $this->calendarGateway->shouldReceive('revokeAccess')->once()->with('refresh-token')->globally()->ordered();
        $this->googleAccountRepository->shouldReceive('delete')->once()->with($googleAccount)->globally()->ordered();

        // Act
        $this->disconnectGoogleAccount->handle($user);
    }

    private function makeGoogleAccount(): GoogleAccount
    {
        return new GoogleAccount()
            ->mergeCasts(['refresh_token' => 'string'])
            ->fill(['refresh_token' => 'refresh-token']);
    }
}
