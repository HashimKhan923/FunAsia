<?php

namespace App\Modules\Community\Models;

use Illuminate\Database\Eloquent\Model;

class EventRsvp extends Model
{
    public const GOING = 'going';

    public const INTERESTED = 'interested';

    protected $fillable = ['listing_id', 'user_id', 'status', 'guests'];
}
