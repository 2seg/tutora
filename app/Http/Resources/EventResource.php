<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\EventType;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Event */
final class EventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $lesson = $this->type === EventType::Lesson ? $this->lesson : null;

        return [
            'id' => $this->id,
            'startsAt' => $this->starts_at->toIso8601String(),
            'endsAt' => $this->ends_at->toIso8601String(),
            'type' => $this->type,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'deletedAt' => $this->deleted_at?->toIso8601String(),

            ...($lesson === null ? [] : [
                'status' => $lesson->status,
                'title' => $lesson->title,
                'meetingUrl' => $lesson->meeting_url,
                'student' => (new StudentResource($lesson->student))->resolve($request),
            ]),
        ];
    }
}
