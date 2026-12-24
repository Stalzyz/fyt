<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GymReview extends Model
{
    protected $fillable = [
        'parent_id',
        'review_setting_id',
        'reviewer_name',
        'reviewer_phone',
        'reviewer_email',
        'rating',
        'answers',
        'review_text',
        'ai_generated',
        'language',
        'tone',
        'photo_path',
        'routing',
        'notify_manager',
        'status',
        'owner_notes',
        'copied_to_google_at',
        'ip_address',
    ];

    protected $casts = [
        'rating' => 'integer',
        'answers' => 'array',
        'ai_generated' => 'boolean',
        'notify_manager' => 'boolean',
        'copied_to_google_at' => 'datetime',
    ];

    public function isPositive(): bool
    {
        return $this->rating >= 4;
    }

    public function isPrivateFeedback(): bool
    {
        return $this->routing === 'private_feedback';
    }
}
