<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Revolution\Google\Sheets\Facades\Sheets;
use Throwable;

class MaxMiniAppController extends Controller
{
    public function auth(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->attributes->get('max_user')])
            ->header('Cache-Control', 'no-store');
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'number' => ['required', 'string', 'min:3', 'max:12', 'regex:/\A[\p{L}\p{N} -]+\z/u'],
        ]);
        $number = $this->normalize($validated['number']);
        abort_if(mb_strlen($number) < 3, 422, 'Введите не менее трёх символов номера.');
        abort_if(config('max.spreadsheet_id') === '', 503, 'Поиск пока не настроен.');

        try {
            // shortcut: read the sheet per search; add caching if request volume grows.
            $rows = Sheets::spreadsheet(config('max.spreadsheet_id'))->sheet(config('max.sheet'))->all();
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Не удалось загрузить данные. Попробуйте позже.'], 502);
        }

        $results = [];
        foreach ($rows as $row) {
            if (! empty($row[2]) && str_contains($this->normalize((string) $row[2]), $number)) {
                $results[] = [
                    'name' => (string) ($row[1] ?? ''),
                    'number' => (string) $row[2],
                    'details' => (string) ($row[3] ?? ''),
                ];
            }
        }

        return response()->json(['results' => array_slice($results, 0, 20), 'total' => count($results)])
            ->header('Cache-Control', 'no-store');
    }

    private function normalize(string $number): string
    {
        return mb_strtoupper(str_replace([' ', '-'], '', $number));
    }
}
