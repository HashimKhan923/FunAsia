<?php

namespace App\Modules\Community\Filament\Resources\QuestionResource\Pages;

use App\Modules\Community\Filament\Resources\QuestionResource;
use Filament\Resources\Pages\ListRecords;

class ListQuestions extends ListRecords
{
    protected static string $resource = QuestionResource::class;
}
