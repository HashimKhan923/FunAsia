<?php

namespace App\Modules\Community\Filament\Resources;

use App\Modules\Community\Filament\Resources\QuestionResource\Pages\ListQuestions;
use App\Modules\Community\Models\Answer;
use App\Modules\Community\Models\Question;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Posts';

    protected static ?string $navigationLabel = 'Questions';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->wrap()
                    ->url(fn (Question $record) => route('ask.go', $record->id), shouldOpenInNewTab: true)
                    ->description(fn (Question $record) => $record->topic->label().' · '.($record->user->name ?? '')),
                TextColumn::make('answers_count')->label(__('Answers'))->sortable(),
                IconColumn::make('is_hidden')->label(__('Hidden'))->boolean(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([TernaryFilter::make('is_hidden')->label(__('Hidden'))])
            ->recordActions([self::hideAction()]);
    }

    public static function hideAction(): Action
    {
        return Action::make('hide')
            ->label(fn (Question|Answer $record) => $record->is_hidden ? __('Show') : __('Hide'))
            ->icon(fn (Question|Answer $record) => $record->is_hidden ? Heroicon::OutlinedEye : Heroicon::OutlinedEyeSlash)
            ->color(fn (Question|Answer $record) => $record->is_hidden ? 'gray' : 'danger')
            ->requiresConfirmation()
            ->action(function (Question|Answer $record) {
                $record->forceFill(['is_hidden' => ! $record->is_hidden])->save();
                if ($record instanceof Answer) {
                    $record->question->refreshAnswerCount();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestions::route('/')];
    }
}
