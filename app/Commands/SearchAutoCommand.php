<?php

namespace App\Commands;

use App\Models\TelegramUser;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Objects\User;

class SearchAutoCommand extends Command
{
    protected string $name = 'search_auto';
    protected string $description = 'Поиск автомобиля';
    protected TelegramUser $telegramUser;

    public function __construct(TelegramUser $telegramUser)
    {
        $this->telegramUser = $telegramUser;
    }

    public function handle()
    {

        $userData = $this->getUpdate()->message->from;
        $userId = $userData->id;
        $telegramUser = $this->telegramUser->where('user_id', '=', $userId)->first();

        if ($telegramUser) {
            if ($telegramUser->active) {
                /*$this->replyWithMessage([
                    'text' => 'У вас всё хорошо'
                ]);*/
            } else {
                $this->replyWithMessage([
                    'text' => '❗ Вашу учётную зпись ещё не подтвердили ❗'
                ]);
            }
        } else {
            $this->replyWithMessage([
                'text' => '❗ Необходимо ввести команду /start ❗'
            ]);
        }

        return response(null, 200);
    }
}
