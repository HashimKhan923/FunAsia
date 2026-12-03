<?php

namespace App\Modules\Community\Filament\Resources;

use App\Modules\Community\Filament\Resources\AnswerResource\Pages\ListAnswers;
use App\Modules\Community\Models\Answer;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class AnswerResource extends Resource
{
    protected static ?string $model = Answer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Posts';

    protected static ?string $navigationLabel = 'Answers';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('body')->limit(160)->wrap()->searchable()
                    ->url(fn (Answer $record) => route('ask.answer', $record->id), shouldOpenInNewTab: true)
                    ->description(fn (Answer $record) => __('On: :title', ['title' => $record->question->title ?? '']).' · '.($record->user->name ?? '')),
                TextColumn::make('helpful_count')->label(__('Helpful'))->sortable(),
                IconColumn::make('is_hidden')->label(__('Hidden'))->boolean(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([TernaryFilter::make('is_hidden')->label(__('Hidden'))])
            ->recordActions([QuestionResource::hideAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListAnswers::route('/')];
    }
}
