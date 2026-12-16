<?php

declare(strict_types=1);

namespace Tests\Feature\Repositories\GoogleAccount;

use App\Models\GoogleAccount;
use App\Models\User;
use App\Repositories\GoogleAccount\EloquentGoogleAccountRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Feature\FeatureTestCase;

final class EloquentGoogleAccountRepositoryTest extends FeatureTestCase
{
    private readonly EloquentGoogleAccountRepository $googleAccountRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->googleAccountRepository = new EloquentGoogleAccountRepository();
    }

    public function testItFindsTheGoogleAccountOfTheUser(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();
        $user = User::query()->findOrFail($googleAccount->user_id);

        // Act
        $actual = $this->googleAccountRepository->findFromUser($user);

        // Assert
        $this->assertTrue($googleAccount->is($actual));
    }

    public function testItDoesNotFindTheGoogleAccountOfAnotherUser(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        GoogleAccount::factory()->createOne();

        // Act
        $actual = $this->googleAccountRepository->findFromUser($user);

        // Assert
        $this->assertNull($actual);
    }

    public function testItFindsTheGoogleAccountWithAChosenCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);
        $user = User::query()->findOrFail($googleAccount->user_id);

        // Act
        $actual = $this->googleAccountRepository->findWithChosenCalendarFromUser($user);

        // Assert
        $this->assertTrue($googleAccount->is($actual));
    }

    public function testItDoesNotFindAGoogleAccountWithoutAChosenCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => null]);
        $user = User::query()->findOrFail($googleAccount->user_id);

        // Act
        $actual = $this->googleAccountRepository->findWithChosenCalendarFromUser($user);

        // Assert
        $this->assertNull($actual);
    }

    public function testItDoesNotFindTheChosenCalendarOfAnotherUser(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        GoogleAccount::factory()->createOne(['calendar_id' => 'lessons-calendar']);

        // Act
        $actual = $this->googleAccountRepository->findWithChosenCalendarFromUser($user);

        // Assert
        $this->assertNull($actual);
    }

    public function testItGetsTheGoogleAccountOfTheUser(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();
        $user = User::query()->findOrFail($googleAccount->user_id);

        // Act
        $actual = $this->googleAccountRepository->getFromUser($user);

        // Assert
        $this->assertTrue($googleAccount->is($actual));
    }

    public function testItFailsToGetTheGoogleAccountWhenTheUserHasNone(): void
    {
        // Assert
        $this->expectException(ModelNotFoundException::class);

        // Arrange
        $user = User::factory()->createOne();

        // Act
        $this->googleAccountRepository->getFromUser($user);
    }

    public function testItStoresTheGoogleAccount(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $this->googleAccountRepository->storeForUser($user, 'refresh-token');

        // Assert
        $googleAccount = $user->googleAccount()->sole();
        $this->assertSame('refresh-token', $googleAccount->refresh_token);
        $this->assertNull($googleAccount->calendar_id);
    }

    public function testItStoresTheRefreshTokenEncrypted(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $this->googleAccountRepository->storeForUser($user, 'refresh-token');

        // Assert
        $this->assertDatabaseMissing('google_accounts', ['refresh_token' => 'refresh-token']);
    }

    public function testItReplacesTheAccountAndForgetsTheCalendarWhenReconnecting(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne(['calendar_id' => 'old-calendar']);
        $user = User::query()->findOrFail($googleAccount->user_id);

        // Act
        $this->googleAccountRepository->storeForUser($user, 'new-refresh-token');

        // Assert
        $googleAccount->refresh();
        $this->assertDatabaseCount('google_accounts', 1);
        $this->assertSame('new-refresh-token', $googleAccount->refresh_token);
        $this->assertNull($googleAccount->calendar_id);
    }

    public function testItUpdatesTheCalendar(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();

        // Act
        $this->googleAccountRepository->updateCalendar($googleAccount, 'lessons-calendar');

        // Assert
        $this->assertSame('lessons-calendar', $googleAccount->refresh()->calendar_id);
    }

    public function testItDeletesTheGoogleAccount(): void
    {
        // Arrange
        $googleAccount = GoogleAccount::factory()->createOne();

        // Act
        $this->googleAccountRepository->delete($googleAccount);

        // Assert
        $this->assertModelMissing($googleAccount);
    }
}
