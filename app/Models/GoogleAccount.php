<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\GoogleAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $refresh_token
 * @property string|null $calendar_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class GoogleAccount extends Model
{
    /** @use HasFactory<GoogleAccountFactory> */
    use HasFactory;

    protected $fillable = [
        'refresh_token',
        'calendar_id',
    ];

    protected $hidden = [
        'refresh_token',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'refresh_token' => 'encrypted',
    ];
}
