<?php

namespace App\Enums;

enum AiRequestKind: string
{
    case FoodDraft = 'food_draft';
    case WorkoutDraft = 'workout_draft';
    case Chat = 'chat';
    case PhotoReview = 'photo_review';
}
