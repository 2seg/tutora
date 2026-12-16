<?php

declare(strict_types=1);

namespace Tests\Unit\Actions\Google;

use App\Actions\Google\ChooseGoogleCalendarAction;
use App\Data\Calendar\CalendarData;
use App\Exceptions\UnknownCalendar;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Repositories\GoogleAccount\GoogleAccountRepository;
use App\Services\Calendar\CalendarGateway;
use Illuminate\Support\Collection;
use Mockery;
use Mockery\MockInterface;
use Tests\Unit\UnitTestCase;

final class ChooseGoogleCalendarActionTest extends UnitTestCase
{
    private readonly CalendarGateway&MockInterface $calendarGateway;
    private readonly GoogleAccountRepository&MockInterface $googleAccountRepository;
    private readonly ChooseGoogleCalendarAction $chooseGoogleCalendar;

    protected function setUp(): void
    {
        $this->calendarGateway = Mockery::mock(CalendarGateway::class);
        $this->googleAccountRepository = Mockery::spy(GoogleAccountRepository::class);
        $this->chooseGoogleCalendar = new ChooseGoogleCalendarAction(
            $this->calendarGateway,
            $this->googleAccountRepository,
        );
    }

    public function testItUpdatesTheCalendar(): void
    {
        // Arrange
        $user = new User();
        $googleAccount = $this->makeGoogleAccount();
        $this->googleAccountRepository->shouldReceive('getFromUser')->with($user)->andReturn($googleAccount);
        $this->calendarGateway->shouldReceive('getOwnedCalendars')
            ->with('refresh-token')
            ->andReturn(new Collection([new CalendarData('lessons-calendar', 'Lessons')]));

        // Act
        $this->chooseGoogleCalendar->handle($user, 'lessons-calendar');

        // Assert
        $this->googleAccountRepository->shouldHaveReceived('updateCalendar')
            ->once()
            ->with($googleAccount, 'lessons-calendar');
    }

    public function testItRejectsACalendarTheUserDoesNotOwn(): void
    {
        // Assert
        $this->expectException(UnknownCalendar::class);
        $this->googleAccountRepository->shouldNotReceive('updateCalendar');

        // Arrange
        $this->googleAccountRepository->shouldReceive('getFromUser')->andReturn($this->makeGoogleAccount());
        $this->calendarGateway->shouldReceive('getOwnedCalendars')->andReturn(new Collection());

        // Act
        $this->chooseGoogleCalendar->handle(new User(), 'someone-else-calendar');
    }

    private function makeGoogleAccount(): GoogleAccount
    {
        return new GoogleAccount()
            ->mergeCasts(['refresh_token' => 'string'])
            ->fill(['refresh_token' => 'refresh-token']);
    }
}
