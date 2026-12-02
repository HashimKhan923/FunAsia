<?php

namespace App\Modules\Community\Models;

use App\Models\User;
use App\Modules\Community\Enums\Topic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property Topic $topic
 */
class Question extends Model
{
    protected $fillable = ['user_id', 'topic', 'title', 'slug', 'body', 'metro_id', 'answers_count', 'accepted_answer_id', 'is_hidden'];

    protected function casts(): array
    {
        return ['topic' => Topic::class, 'is_hidden' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Answer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    /** @param Builder<Question> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_hidden', false);
    }

    public function url(): string
    {
        return route('ask.show', $this->slug.'-'.$this->id);
    }

    /** Recount visible answers after one is added or hidden. */
    public function refreshAnswerCount(): void
    {
        $this->forceFill(['answers_count' => $this->answers()->where('is_hidden', false)->count()])->save();
    }
}
