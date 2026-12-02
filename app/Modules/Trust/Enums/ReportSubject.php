<?php

namespace App\Modules\Trust\Enums;

enum ReportSubject: string
{
    case Listing = 'listing';
    case User = 'user';
    case Message = 'message';
    case Question = 'question';
    case Answer = 'answer';

    public function label(): string
    {
        return match ($this) {
            self::Listing => __('Ad'),
            self::User => __('User'),
            self::Message => __('Chat message'),
            self::Question => __('Question'),
            self::Answer => __('Answer'),
        };
    }
}
