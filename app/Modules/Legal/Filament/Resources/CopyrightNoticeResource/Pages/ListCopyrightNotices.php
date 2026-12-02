<?php

namespace App\Modules\Legal\Filament\Resources\CopyrightNoticeResource\Pages;

use App\Modules\Legal\Filament\Resources\CopyrightNoticeResource;
use Filament\Resources\Pages\ListRecords;

class ListCopyrightNotices extends ListRecords
{
    protected static string $resource = CopyrightNoticeResource::class;
}
