<?php

return [
    'bot_token' => env('MAX_BOT_TOKEN', ''),
    'allowed_user_ids' => array_values(array_filter(array_map('trim', explode(',', env('MAX_ALLOWED_USER_IDS', ''))))),
    'spreadsheet_id' => env('POST_SPREADSHEET_ID', ''),
    'sheet' => env('MAX_AUTO_SHEET', 'Ответы на форму (1)'),
];
