<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Event;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Student */
final class StudentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'email' => $this->email,
            'firstName' => $this->first_name,
            'lastName' => $this->last_name,
            'fullName' => $this->full_name,
            'initials' => $this->initials,
            'phone' => $this->phone,
            'avatarImg' => $this->avatar_img,
            'timezone' => $this->timezone,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'pastLessonsCount' => $this->whenCounted('pastLessons'),
            'nextLesson' => $this->whenLoaded('nextLesson', fn(Event $nextLessonEvent) => [
                'id' => $nextLessonEvent->id,
                'title' => $nextLessonEvent->getLessonOrFail()->title,
                'status' => $nextLessonEvent->getLessonOrFail()->status,
                'startsAt' => $nextLessonEvent->starts_at->toIso8601String(),
                'endsAt' => $nextLessonEvent->ends_at->toIso8601String(),
            ]),
        ];
    }
}
