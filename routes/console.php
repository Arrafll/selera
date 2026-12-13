<?php

use App\Models\ChatLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Chatbot logs older than ChatLog::RETENTION_DAYS (90 days).
Schedule::command('model:prune', ['--model' => [ChatLog::class]])->daily();
