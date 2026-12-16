<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Teacher\User;

use App\Enums\LessonStatus;
use App\Models\Event;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\User;
use DateTimeZone;
use Tests\Feature\FeatureTestCase;

final class ListStudentsControllerTest extends FeatureTestCase
{
    public function testGuestIsRedirectedToLogin(): void
    {
        /// Act
        $actual = $this->getInertiaPage('/teacher/students');

        // Assert
        $actual->assertRedirect('/login');
    }

    public function testItCallsTheExpectedComponent(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $expected = 'teacher/students/Index';

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/students');

        // Assert
        $actual->assertOk();
        $actual->assertJsonPath('component', $expected);
    }

    public function testItSendsExpectedPropsToInertia(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        Student::factory()->createOne(['user_id' => $user->id, 'updated_at' => now()->subDay()]);
        $newestStudent = Student::factory()->createOne(['user_id' => $user->id, 'updated_at' => now()]);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/students');

        // Assert
        $actual->assertJsonCount(2, 'props.students');
        $actual->assertJsonPath('props.students.0.id', $newestStudent->id);
    }

    public function testItSendsTheTimezonesAcceptedByValidation(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/students');

        // Assert
        $actual->assertJsonPath('props.timezones', DateTimeZone::listIdentifiers());
    }

    public function testItSendsTheNextLessonOfEachStudent(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $student = Student::factory()->createOne(['user_id' => $user->id]);
        $event = Event::factory()->withoutAfterCreating()->createOne([
            'user_id' => $user->id,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
        ]);
        Lesson::factory()->createOne(['event_id' => $event->id, 'student_id' => $student->id, 'status' => LessonStatus::Planned]);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/students');

        // Assert
        $actual->assertJsonPath('props.students.0.nextLesson.id', $event->id);
    }

    public function testItSendsSelectedStudentIdFromQuery(): void
    {
        // Arrange
        $user = User::factory()->createOne();
        $student = Student::factory()->createOne(['user_id' => $user->id]);

        // Act
        $actual = $this->actingAs($user)->getInertiaPage("/teacher/students?student={$student->id}");

        // Assert
        $actual->assertJsonPath('props.selectedStudentId', $student->id);
    }

    public function testSelectedStudentIdIsNullWithoutQuery(): void
    {
        // Arrange
        $user = User::factory()->createOne();

        // Act
        $actual = $this->actingAs($user)->getInertiaPage('/teacher/students');

        // Assert
        $actual->assertJsonPath('props.selectedStudentId', null);
    }
}
