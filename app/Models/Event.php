<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EventType;
use App\Enums\LessonStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Concerns\HasTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property EventType $type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Lesson|null $lesson
 * @property-read User $user
 */
final class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasTimestamps, HasFactory;

    /** @var list<string> */
    protected $with = ['lesson'];

    protected $fillable = [
        'type',
        'starts_at',
        'ends_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'type' => EventType::class,
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasOne<Lesson, $this> */
    public function lesson(): HasOne
    {
        return $this->hasOne(Lesson::class);
    }

    public function getLessonOrFail(): Lesson
    {
        return $this->lesson ?? throw new LogicException("Event {$this->id} has no lesson.");
    }
}
