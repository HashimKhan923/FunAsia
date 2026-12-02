<?php

namespace App\Modules\Legal\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CarbonInterface|null $resolved_at
 */
class CopyrightNotice extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'address', 'work', 'urls', 'signature', 'status', 'resolution', 'resolved_by', 'resolved_at', 'ip'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    /** @return list<string> */
    public function urlList(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->urls) ?: [])));
    }
}
