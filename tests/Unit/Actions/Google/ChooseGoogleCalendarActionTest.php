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
    private readonly CalendarGateway|MockInterface $calendarGateway;
    private readonly GoogleAccountRepository|MockInterface $googleAccountRepository;
    private readonly ChooseGoogleCalendarAction $chooseGoogleCalendar;

    protected function setUp(): void
    {
        $this->calendarGateway = Mockery::mock(CalendarGateway::class);
        $this->googleAccountRepository = Mockery::mock(GoogleAccountRepository::class);
        $this->chooseGoogleCalendar = new ChooseGoogleCalendarAction(
            $this->calendarGateway,
            $this->googleAccountRepository,
        );
    }

    public function testItUpdatesTheCalendar(): void
    {
        // Arrange
        $user = new User();
        $googleAccount = new GoogleAccount();
        $this->googleAccountRepository->shouldReceive('getFromUser')->with($user)->andReturn($googleAccount);
        $this->calendarGateway->shouldReceive('getOwnedCalendars')
            ->with($googleAccount)
            ->andReturn(new Collection([new CalendarData('lessons-calendar', 'Lessons')]));

        // Assert
        $this->googleAccountRepository->shouldReceive('updateCalendar')
            ->once()
            ->with($googleAccount, 'lessons-calendar');

        // Act
        $this->chooseGoogleCalendar->handle($user, 'lessons-calendar');
    }

    public function testItRejectsACalendarTheUserDoesNotOwn(): void
    {
        // Assert
        $this->expectException(UnknownCalendar::class);
        $this->googleAccountRepository->shouldNotReceive('updateCalendar');

        // Arrange
        $this->googleAccountRepository->shouldReceive('getFromUser')->andReturn(new GoogleAccount());
        $this->calendarGateway->shouldReceive('getOwnedCalendars')->andReturn(new Collection());

        // Act
        $this->chooseGoogleCalendar->handle(new User(), 'someone-else-calendar');
    }
}
