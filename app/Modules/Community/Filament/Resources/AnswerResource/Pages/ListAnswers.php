<?php

namespace App\Modules\Community\Filament\Resources\AnswerResource\Pages;

use App\Modules\Community\Filament\Resources\AnswerResource;
use Filament\Resources\Pages\ListRecords;

class ListAnswers extends ListRecords
{
    protected static string $resource = AnswerResource::class;
}
