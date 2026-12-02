<?php

use App\Modules\Community\Http\Controllers\CalendarController;
use App\Modules\Community\Http\Controllers\QuestionController;
use App\Modules\Community\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('events', [CalendarController::class, 'events'])->name('community.events');
Route::get('holidays', [CalendarController::class, 'festivals'])->name('community.festivals');
Route::permanentRedirect('festivals', '/holidays');

Route::get('ask', [QuestionController::class, 'index'])->name('ask.index');
Route::get('ask/q/{question}', [QuestionController::class, 'go'])->whereNumber('question')->name('ask.go');
Route::get('ask/a/{answer}', [QuestionController::class, 'goAnswer'])->whereNumber('answer')->name('ask.answer');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('tickets', [TicketController::class, 'mine'])->name('tickets.mine');
    Route::post('tickets/order', [TicketController::class, 'order'])->middleware('throttle:10,1')->name('tickets.order');
    Route::get('tickets/order/{order}', [TicketController::class, 'confirm'])->whereNumber('order')->name('tickets.confirm');
    Route::get('tickets/organiser', [TicketController::class, 'organiser'])->name('tickets.organiser');
    Route::post('tickets/types', [TicketController::class, 'storeType'])->middleware('throttle:20,1')->name('tickets.types.store');
    Route::post('tickets/types/{type}/toggle', [TicketController::class, 'toggleType'])->whereNumber('type')->name('tickets.types.toggle');
    Route::get('tickets/types/{type}/attendees', [TicketController::class, 'attendees'])->whereNumber('type')->name('tickets.attendees');
    Route::post('tickets/lookup', [TicketController::class, 'lookup'])->name('tickets.lookup');
    Route::get('tickets/check/{code}', [TicketController::class, 'check'])->where('code', '[A-Za-z0-9]{4,16}')->name('tickets.check');
    Route::post('tickets/check/{code}', [TicketController::class, 'checkIn'])->where('code', '[A-Za-z0-9]{4,16}')->middleware('throttle:120,1')->name('tickets.checkin');

    Route::get('ask/new', [QuestionController::class, 'create'])->name('ask.create');
    Route::post('ask', [QuestionController::class, 'store'])->middleware('throttle:10,1')->name('ask.store');
    Route::post('ask/{question}/answers', [QuestionController::class, 'answer'])->whereNumber('question')->middleware('throttle:10,1')->name('ask.answer.store');
    Route::post('answers/{answer}/helpful', [QuestionController::class, 'helpful'])->whereNumber('answer')->middleware('throttle:30,1')->name('ask.helpful');
    Route::post('answers/{answer}/accept', [QuestionController::class, 'accept'])->whereNumber('answer')->name('ask.accept');
    Route::post('ask/{question}/report', [QuestionController::class, 'reportQuestion'])->whereNumber('question')->middleware('throttle:10,1')->name('ask.report');
    Route::post('answers/{answer}/report', [QuestionController::class, 'reportAnswer'])->whereNumber('answer')->middleware('throttle:10,1')->name('ask.answer.report');
});

Route::get('ask/{question}', [QuestionController::class, 'show'])
    ->where('question', '[a-z0-9-]*-[0-9]+')
    ->name('ask.show');
