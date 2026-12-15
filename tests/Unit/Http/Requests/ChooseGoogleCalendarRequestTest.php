<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Requests;

use App\Http\Requests\ChooseGoogleCalendarRequest;
use Tests\Concerns\HasRequestValidator;
use Tests\Unit\UnitTestCase;

final class ChooseGoogleCalendarRequestTest extends UnitTestCase
{
    use HasRequestValidator;

    private readonly ChooseGoogleCalendarRequest $chooseGoogleCalendarRequest;

    protected function setUp(): void
    {
        $this->chooseGoogleCalendarRequest = new ChooseGoogleCalendarRequest();
    }

    public function testItFailsIfCalendarIdIsMissing(): void
    {
        // Act
        $validator = $this->makeRequestValidator($this->chooseGoogleCalendarRequest, []);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('Required', $validator->failed()['calendar_id']);
    }

    public function testItFailsIfCalendarIdIsNotAString(): void
    {
        // Act
        $validator = $this->makeRequestValidator($this->chooseGoogleCalendarRequest, ['calendar_id' => ['id']]);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('String', $validator->failed()['calendar_id']);
    }

    public function testItFailsIfCalendarIdIsTooLong(): void
    {
        // Arrange
        $data = ['calendar_id' => str_repeat('a', 256)];

        // Act
        $validator = $this->makeRequestValidator($this->chooseGoogleCalendarRequest, $data);

        // Assert
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('Max', $validator->failed()['calendar_id']);
    }

    public function testItPassesIfCalendarIdIsValid(): void
    {
        // Act
        $validator = $this->makeRequestValidator($this->chooseGoogleCalendarRequest, ['calendar_id' => 'lessons']);

        // Assert
        $this->assertTrue($validator->passes());
    }
}
