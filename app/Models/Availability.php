<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\AvailabilityFactory;
use Illuminate\Database\Eloquent\Concerns\HasTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $day_of_week
 * @property string $start_time
 * @property string $end_time
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class Availability extends Model
{
    /** @use HasFactory<AvailabilityFactory> */
    use HasTimestamps, HasFactory;

    protected $fillable = ['day_of_week', 'start_time', 'end_time'];
}
