<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LessonStatus;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $event_id
 * @property int $student_id
 * @property LessonStatus $status
 * @property string $title
 * @property string|null $meeting_url
 * @property string|null $google_event_id
 * @property-read Student $student
 */
final class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'event_id';

    /** @var list<string> */
    protected $touches = ['event'];

    protected $fillable = [
        'student_id',
        'status',
        'title',
        'meeting_url',
        'google_event_id',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'status' => LessonStatus::class,
    ];

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
