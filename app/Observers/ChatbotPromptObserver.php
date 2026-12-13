<?php

namespace App\Observers;

use App\Services\ChatbotService;
use Illuminate\Database\Eloquent\Model;

/**
 * Drops the cached chatbot prompt of a restaurant whenever one of its menus or
 * categories is created, changed or deleted. Registered on Menu and Category.
 */
class ChatbotPromptObserver
{
    public function saved(Model $model): void
    {
        $this->forget($model);
    }

    public function deleted(Model $model): void
    {
        $this->forget($model);
    }

    private function forget(Model $model): void
    {
        if ($model->restaurant_id) {
            ChatbotService::forgetPrompt((int) $model->restaurant_id);
        }
    }
}
