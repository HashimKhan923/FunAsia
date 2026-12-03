<?php

namespace App\Modules\Radio\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Spots the studio played on one day.
 *
 * @property CarbonInterface $aired_on
 */
class RadioAiring extends Model
{
    protected $fillable = ['radio_campaign_id', 'aired_on', 'spots', 'note', 'logged_by'];

    protected function casts(): array
    {
        return ['aired_on' => 'date', 'spots' => 'integer'];
    }
}
