<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateMaxInitData
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('max.bot_token');
        abort_unless(is_string($token) && $token !== '', 503, 'Вход через MAX пока не настроен.');

        $raw = $request->header('X-Max-Init-Data', '');
        abort_if($raw === '' || strlen($raw) > 16384, 401, 'Откройте приложение заново через MAX.');

        $data = [];
        foreach (explode('&', $raw) as $pair) {
            $parts = explode('=', $pair, 2);
            abort_unless(count($parts) === 2, 401, 'Некорректные данные MAX.');
            $key = urldecode($parts[0]);
            abort_unless(preg_match('/\A[a-zA-Z0-9_]+\z/', $key) && ! array_key_exists($key, $data), 401, 'Некорректные данные MAX.');
            $data[$key] = urldecode($parts[1]);
        }

        $hash = $data['hash'] ?? '';
        abort_unless(preg_match('/\A[a-f0-9]{64}\z/', $hash), 401, 'Некорректная подпись MAX.');
        unset($data['hash']);
        ksort($data, SORT_STRING);
        $pairs = [];
        foreach ($data as $key => $value) {
            $pairs[] = $key.'='.$value;
        }

        $secret = hash_hmac('sha256', $token, 'WebAppData', true);
        abort_unless(hash_equals(hash_hmac('sha256', implode("\n", $pairs), $secret), $hash), 401, 'Некорректная подпись MAX.');

        $authDate = filter_var($data['auth_date'] ?? '', FILTER_VALIDATE_INT);
        abort_unless($authDate !== false && $authDate >= time() - 3600 && $authDate <= time() + 30, 401, 'Время входа истекло. Откройте приложение заново через MAX.');

        $user = json_decode($data['user'] ?? '', true);
        abort_unless(is_array($user) && is_int($user['id'] ?? null) && $user['id'] > 0, 401, 'Некорректный пользователь MAX.');
        abort_unless(in_array((string) $user['id'], config('max.allowed_user_ids', []), true), 403, 'Доступ не выдан. Передайте администратору ваш MAX ID: '.$user['id']);

        $request->attributes->set('max_user', [
            'id' => $user['id'],
            'first_name' => is_string($user['first_name'] ?? null) ? $user['first_name'] : '',
        ]);

        return $next($request);
    }
}
