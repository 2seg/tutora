<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LessonStatus;
use App\Models\Concerns\HasFullName;
use App\Models\Concerns\HasInitials;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Concerns\HasTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $email
 * @property string $first_name
 * @property string $last_name
 * @property string $phone
 * @property string|null $avatar_img
 * @property string $timezone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 * @property-read string $initials
 * @property-read Event|null $nextLesson
 * @property int $past_lessons_count
 */
final class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, HasFullName, HasInitials, HasTimestamps;

    protected $fillable = [
        'email',
        'first_name',
        'last_name',
        'phone',
        'timezone',
    ];

    /** @return HasMany<Event, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** @return HasOneThrough<Event, Lesson, $this> */
    public function nextLesson(): HasOneThrough
    {
        return $this->hasOneThrough(Event::class, Lesson::class, 'student_id', 'id', 'id', 'event_id')
            ->where('events.starts_at', '>', now())
            ->whereNot('lessons.status', LessonStatus::Cancelled)
            ->oldest('events.starts_at');
    }

    /** @return HasMany<Lesson, $this> */
    public function pastLessons(): HasMany
    {
        return $this->hasMany(Lesson::class)
            ->where('status', LessonStatus::Planned)
            ->whereRelation('event', 'ends_at', '<', now());
    }
}
