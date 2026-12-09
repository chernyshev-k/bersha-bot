<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\TelegramUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\BotsManager;
use Telegram\Bot\Laravel\Facades\Telegram;
use Revolution\Google\Sheets\Facades\Sheets;

class WebhookController extends Controller
{
    protected BotsManager $botsManager;
    public function __construct(BotsManager $botsManager)
    {
        $this->botsManager = $botsManager;
    }

    /**
     * Handle the incoming request.
     *
     * @param Request $request
     * @return Response
     */
    public function __invoke(Request $request): Response
    {
        $this->botsManager->bot()->commandsHandler(true);

        $info = $request->all();
        Log::info(json_encode($info));
        Log::info($info);

        $telegramUser = TelegramUser::where('user_id', '=', $info['message']['from']['id'])->first();

        if ($telegramUser) {
            if ($telegramUser->active) {
                $message = Message::where('code', $info['update_id'])->first();
                if (!$message) {
                    $is_command = false;
                    $command = '';
                    if (!empty($info['message']['entities'])) {
                        $is_command = true;

                        $command = mb_substr($info['message']['text'], 1);
                    }

                    if (!empty($info['message']['text'])) {
                        $message = Message::where('user_id', $info['message']['from']['id'])->orderByDesc('id')->first();

                        $_message = Message::create([
                            'code' => $info['update_id'],
                            'user_id' => $info['message']['from']['id'],
                            'chat_id' => $info['message']['chat']['id'],
                            'text' => $info['message']['text'],
                            'is_command' => $is_command,
                            'command' => $command,
                            'json' => json_encode($info),
                        ]);

                        if ($message && $message->is_command && $message->command == 'search_auto' && !$_message->is_command) {
                            $response = Telegram::sendMessage([
                                'chat_id' => $info['message']['chat']['id'],
                                'text' => 'Вы искали автомобиль с номером "' . $info['message']['text'] . '"',
                            ]);

                            /*$rows = Sheets::spreadsheet(env('POST_SPREADSHEET_ID'))->sheet('Лист1')->all();
                            foreach ($rows as $row) {
                                if (!empty($row[3]) && stripos($row[3], $info['message']['text']) !== false) {
                                    Telegram::sendMessage([
                                        'chat_id' => $info['message']['chat']['id'],
                                        'text' => $row[1] . ' | ' . $row[2] . ' | ' . $row[3],
                                    ]);
                                }
                            }*/
                            $flag = false;
                            $rows = Sheets::spreadsheet(env('POST_SPREADSHEET_ID'))->sheet('Ответы на форму (1)')->all();
                            foreach ($rows as $row) {
                                if (!empty($row[2]) && stripos($row[2], $info['message']['text']) !== false) {
                                    $flag = true;
                                    Telegram::sendMessage([
                                        'chat_id' => $info['message']['chat']['id'],
                                        'text' => $row[1] . ' | ' . $row[2] . ' | ' . $row[3],
                                    ]);
                                }
                            }

                            if (!$flag) {
                                Telegram::sendMessage([
                                    'chat_id' => $info['message']['chat']['id'],
                                    'text' => 'К сожалению ничего не найдено!',
                                ]);
                            }
                        }
                    }
                }
            }
        }

        return response(null, 200);
    }
}
