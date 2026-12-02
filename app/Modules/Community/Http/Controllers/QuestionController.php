<?php

namespace App\Modules\Community\Http\Controllers;

use App\Models\User;
use App\Modules\Community\Enums\Topic;
use App\Modules\Community\Models\Answer;
use App\Modules\Community\Models\Question;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Trust\Contracts\ReportInbox;
use App\Modules\Trust\Enums\ReportReason;
use App\Modules\Trust\Enums\ReportSubject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "Ask the community": questions, answers, helpful votes, accepted answers. */
class QuestionController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'topic' => ['nullable', Rule::enum(Topic::class)],
            'q' => ['nullable', 'string', 'max:80'],
            'unanswered' => ['nullable', 'boolean'],
        ]);

        $questions = Question::query()->visible()->with('user')
            ->when($filters['topic'] ?? null, fn (Builder $q, string $t) => $q->where('topic', $t))
            ->when($filters['unanswered'] ?? false, fn (Builder $q) => $q->where('answers_count', 0))
            ->when($filters['q'] ?? null, fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('body', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('community::ask.index', ['questions' => $questions, 'filters' => $filters]);
    }

    public function show(Request $request, string $question): View|RedirectResponse
    {
        $model = Question::query()->with('user')->findOrFail((int) Str::afterLast($question, '-'));
        abort_if($model->is_hidden, 404);
        if ($question !== $model->slug.'-'.$model->id) {
            return redirect()->to($model->url(), 301);
        }

        $answers = $model->answers()->where('is_hidden', false)->with('user')
            ->orderByRaw('id = ? DESC', [(int) $model->accepted_answer_id])
            ->orderByDesc('helpful_count')->oldest()
            ->get();

        $voted = $request->user()
            ? DB::table('answer_votes')->where('user_id', $request->user()->id)->whereIn('answer_id', $answers->modelKeys())->pluck('answer_id')->all()
            : [];

        return view('community::ask.show', ['question' => $model, 'answers' => $answers, 'voted' => $voted]);
    }

    /** Short links used by the admin and by reports. */
    public function go(Question $question): RedirectResponse
    {
        return redirect()->to($question->url());
    }

    public function goAnswer(Answer $answer): RedirectResponse
    {
        return redirect()->to($answer->question->url().'#answer-'.$answer->id);
    }

    public function create(): View
    {
        return view('community::ask.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $this->limit("ask:{$user->id}", 5, __('You can ask up to 5 questions a day.'));

        $data = $request->validate([
            'topic' => ['required', Rule::enum(Topic::class)],
            'title' => ['required', 'string', 'min:10', 'max:160'],
            'body' => ['nullable', 'string', 'max:5000'],
        ]);

        $question = Question::query()->create([
            ...$data,
            'user_id' => $user->id,
            'slug' => Str::limit(Str::slug($data['title']), 150, '') ?: 'question',
            'metro_id' => app(VisitorLocation::class)->city()?->metroId,
        ]);

        return redirect()->to($question->url())->with('status', __('Your question is live. We will email you when someone answers.'));
    }

    public function answer(Request $request, Question $question): RedirectResponse
    {
        $user = $this->user($request);
        abort_if($question->is_hidden, 404);
        $this->limit("answer:{$user->id}", 30, __('You have answered a lot today. Please come back tomorrow.'));

        $data = $request->validate(['body' => ['required', 'string', 'min:5', 'max:5000']]);

        $answer = $question->answers()->create(['user_id' => $user->id, 'body' => $data['body']]);
        $question->refreshAnswerCount();

        return redirect()->to($question->url().'#answer-'.$answer->id)->with('status', __('Thanks for helping!'));
    }

    /** "Helpful" toggle; you cannot vote for your own answer. */
    public function helpful(Request $request, Answer $answer): RedirectResponse
    {
        $user = $this->user($request);
        abort_if($answer->user_id === $user->id, 422, __('You cannot vote for your own answer.'));

        DB::transaction(function () use ($answer, $user) {
            $removed = DB::table('answer_votes')->where(['answer_id' => $answer->id, 'user_id' => $user->id])->delete();
            if ($removed === 0) {
                DB::table('answer_votes')->insert(['answer_id' => $answer->id, 'user_id' => $user->id, 'created_at' => now()]);
            }
            $answer->forceFill(['helpful_count' => DB::table('answer_votes')->where('answer_id', $answer->id)->count()])->save();
        });

        return redirect()->to($answer->question->url().'#answer-'.$answer->id);
    }

    /** The asker marks the answer that solved it (or unmarks it). */
    public function accept(Request $request, Answer $answer): RedirectResponse
    {
        $question = $answer->question;
        abort_unless($this->user($request)->id === $question->user_id, 403);

        $question->forceFill(['accepted_answer_id' => $question->accepted_answer_id === $answer->id ? null : $answer->id])->save();

        return redirect()->to($question->url().'#answer-'.$answer->id);
    }

    public function reportQuestion(Request $request, Question $question, ReportInbox $reports): RedirectResponse
    {
        return $this->report($request, $reports, ReportSubject::Question, $question->id, $question->user_id);
    }

    public function reportAnswer(Request $request, Answer $answer, ReportInbox $reports): RedirectResponse
    {
        return $this->report($request, $reports, ReportSubject::Answer, $answer->id, $answer->user_id);
    }

    private function report(Request $request, ReportInbox $reports, ReportSubject $subject, int $id, int $ownerId): RedirectResponse
    {
        $user = $this->user($request);
        abort_if($ownerId === $user->id, 422, __('You cannot report your own post.'));

        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        $reports->file($user->id, $subject, $id, $ownerId, ReportReason::from($data['reason']), $data['details'] ?? null);

        return back()->with('status', __('Thanks for reporting. Our team will review it within a few hours.'));
    }

    private function limit(string $key, int $perDay, string $message): void
    {
        abort_if(RateLimiter::tooManyAttempts($key, $perDay), 429, $message);
        RateLimiter::hit($key, 86400);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
