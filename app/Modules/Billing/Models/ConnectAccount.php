<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;

class ConnectAccount extends Model
{
    protected $fillable = ['user_id', 'stripe_account_id', 'country', 'charges_enabled'];

    protected function casts(): array
    {
        return ['charges_enabled' => 'boolean'];
    }
}
