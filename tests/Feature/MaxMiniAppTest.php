<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Revolution\Google\Sheets\Facades\Sheets;
use Tests\TestCase;

class MaxMiniAppTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'max.bot_token' => 'test-max-token',
            'max.allowed_user_ids' => ['9000000001'],
            'max.spreadsheet_id' => 'test-spreadsheet',
            'max.sheet' => 'Ответы на форму (1)',
        ]);
    }

    public function test_page_is_public_but_contains_no_private_data(): void
    {
        $this->get('/max/mini-app')->assertOk()
            ->assertSee('Найти автомобиль')
            ->assertSee('Просмотр всех записей')
            ->assertSee('https://st.max.ru/js/max-web-app.js', false)
            ->assertDontSee('test-max-token')
            ->assertDontSee('test-spreadsheet');
    }

    public function test_signed_user_can_authenticate(): void
    {
        $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/auth')->assertOk()
            ->assertExactJson(['user' => ['id' => 9000000001, 'first_name' => 'Иван + Пётр']])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_missing_init_data_is_rejected(): void
    {
        $this->postJson('/api/max/mini-app/auth')->assertUnauthorized();
    }

    public function test_another_signed_user_is_denied_access(): void
    {
        $this->withHeader('X-Max-Init-Data', $this->signedData(['user' => '{"id":9000000002}']))
            ->postJson('/api/max/mini-app/auth')->assertForbidden();
    }

    public function test_authentication_requests_are_rate_limited(): void
    {
        $this->withHeader('X-Max-Init-Data', $this->signedData());
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/max/mini-app/auth')->assertOk();
        }
        $this->postJson('/api/max/mini-app/auth')->assertTooManyRequests();
    }

    public function test_missing_token_disables_authentication(): void
    {
        config(['max.bot_token' => '']);
        $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/auth')->assertStatus(503);
    }

    public function test_modified_user_is_rejected(): void
    {
        $raw = str_replace('9000000001', '9000000002', $this->signedData());
        $this->withHeader('X-Max-Init-Data', $raw)
            ->postJson('/api/max/mini-app/auth')->assertUnauthorized();
    }

    public function test_signature_for_another_bot_is_rejected(): void
    {
        $this->withHeader('X-Max-Init-Data', $this->signedData([], 'another-token'))
            ->postJson('/api/max/mini-app/auth')->assertUnauthorized();
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_signed_fields_are_rejected(array $fields): void
    {
        $this->withHeader('X-Max-Init-Data', $this->signedData($fields))
            ->postJson('/api/max/mini-app/auth')->assertUnauthorized();
    }

    public static function invalidFields(): array
    {
        return [
            'expired' => [['auth_date' => '1']],
            'future' => [['auth_date' => '9999999999']],
            'invalid date' => [['auth_date' => 'tomorrow']],
            'invalid json' => [['user' => '{']],
            'missing id' => [['user' => '{"first_name":"Иван"}']],
            'invalid id' => [['user' => '{"id":"9000000001"}']],
        ];
    }

    #[DataProvider('invalidRawData')]
    public function test_malformed_init_data_is_rejected(string $suffix): void
    {
        $this->withHeader('X-Max-Init-Data', $this->signedData().$suffix)
            ->postJson('/api/max/mini-app/auth')->assertUnauthorized();
    }

    public static function invalidRawData(): array
    {
        return [
            'duplicate hash' => ['&hash='.str_repeat('a', 64)],
            'duplicate encoded user' => ['&%75ser=%7B%22id%22%3A1%7D'],
            'array parameter' => ['&user[]=1'],
            'incomplete parameter' => ['&broken'],
        ];
    }

    public function test_empty_allowlist_denies_access_to_search(): void
    {
        config(['max.allowed_user_ids' => []]);
        Sheets::shouldReceive('spreadsheet')->never();
        $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/search', ['number' => '123'])->assertForbidden();
    }

    public function test_search_requires_authentication(): void
    {
        Sheets::shouldReceive('spreadsheet')->never();
        $this->postJson('/api/max/mini-app/search', ['number' => '123'])->assertUnauthorized();
    }

    public function test_search_matches_numbers_without_spaces_and_handles_short_rows(): void
    {
        $this->mockRows([
            ['Дата', 'Имя', 'Номер', 'Описание', 'Согласие', 'Дом'],
            ['', 'Иван', 'а 123 вс 163', 'Синий автомобиль', 'Да', ' 12А '],
            ['', 'Другой', 'В456ОР163', 'Белый автомобиль'],
            ['', 'Пётр', 'А123ВС777'],
            [],
        ]);
        $this->search('а123')->assertOk()->assertExactJson([
            'results' => [
                ['name' => 'Иван', 'number' => 'а 123 вс 163', 'details' => 'Синий автомобиль', 'house' => '12А'],
                ['name' => 'Пётр', 'number' => 'А123ВС777', 'details' => '', 'house' => ''],
            ],
            'total' => 2,
        ]);
    }

    public function test_empty_results_are_returned(): void
    {
        $this->mockRows([['', 'Иван', 'А123ВС163']]);
        $this->search('999')->assertOk()->assertExactJson(['results' => [], 'total' => 0]);
    }

    public function test_result_count_is_limited(): void
    {
        $this->mockRows(array_fill(0, 25, ['', 'Иван', 'А123ВС163']));
        $this->search('123')->assertOk()->assertJsonCount(20, 'results')->assertJsonPath('total', 25);
    }

    public function test_invalid_query_does_not_call_google(): void
    {
        Sheets::shouldReceive('spreadsheet')->never();
        foreach (['12', '---', '<script>', str_repeat('1', 13)] as $number) {
            $this->search($number)->assertUnprocessable();
        }
    }

    public function test_google_failure_returns_a_safe_error(): void
    {
        $this->mockRowsFailure();
        $this->search('123')->assertStatus(502)
            ->assertJsonPath('message', 'Не удалось загрузить данные. Попробуйте позже.')
            ->assertDontSee('private-google-error');
    }

    public function test_missing_spreadsheet_returns_service_unavailable(): void
    {
        config(['max.spreadsheet_id' => '']);
        Sheets::shouldReceive('spreadsheet')->never();
        $this->search('123')->assertStatus(503);
    }

    public function test_records_page_contains_no_private_data_before_authentication(): void
    {
        Sheets::shouldReceive('spreadsheet')->never();
        $this->get('/max/mini-app/records')->assertOk()
            ->assertSee('Все записи')
            ->assertDontSee('test-max-token')
            ->assertDontSee('test-spreadsheet');
    }

    public function test_records_return_only_requested_fields_and_more_than_twenty_rows(): void
    {
        $rows = [
            ['Дата', 'Имя', 'Номер', 'Телефон', 'Согласие', 'Дом'],
            ['10.12.2026', '<script>alert(1)</script>', 'А123ВС163', '+79990000000', 'Не отображать', '18'],
            [],
            ['10.12.2026', 'Иван'],
            ...array_fill(0, 25, ['', 'Пётр', 'В456ОР163']),
        ];
        $this->mockRows($rows);
        $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/records')->assertOk()
            ->assertExactJson(['rows' => [
                ['ФИО', 'Номер машины', 'Номер телефона', 'Номер дома'],
                ['<script>alert(1)</script>', 'А123ВС163', '+79990000000', '18'],
                ['', '', '', ''],
                ['Иван', '', '', ''],
                ...array_fill(0, 25, ['Пётр', 'В456ОР163', '', '']),
            ]])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_records_require_authentication_and_allowed_user(): void
    {
        Sheets::shouldReceive('spreadsheet')->never();
        $this->postJson('/api/max/mini-app/records')->assertUnauthorized();
        config(['max.allowed_user_ids' => []]);
        $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/records')->assertForbidden();
    }

    public function test_empty_table_is_returned_without_error(): void
    {
        $this->mockRows([]);
        $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/records')->assertOk()->assertExactJson(['rows' => []]);
    }

    public function test_records_handle_google_failure_without_exposing_details(): void
    {
        $this->mockRowsFailure();
        $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/records')->assertStatus(502)
            ->assertExactJson(['message' => 'Не удалось загрузить данные. Попробуйте позже.']);
    }

    public function test_records_require_spreadsheet_configuration(): void
    {
        config(['max.spreadsheet_id' => '']);
        Sheets::shouldReceive('spreadsheet')->never();
        $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/records')->assertStatus(503);
    }

    private function search(string $number): TestResponse
    {
        return $this->withHeader('X-Max-Init-Data', $this->signedData())
            ->postJson('/api/max/mini-app/search', ['number' => $number]);
    }

    private function mockRows(array $rows): void
    {
        Sheets::shouldReceive('spreadsheet')->once()->with('test-spreadsheet')->andReturnSelf();
        Sheets::shouldReceive('sheet')->once()->with('Ответы на форму (1)')->andReturnSelf();
        Sheets::shouldReceive('all')->once()->andReturn($rows);
    }

    private function mockRowsFailure(): void
    {
        Sheets::shouldReceive('spreadsheet')->once()->andReturnSelf();
        Sheets::shouldReceive('sheet')->once()->andReturnSelf();
        Sheets::shouldReceive('all')->once()->andThrow(new \RuntimeException('private-google-error'));
    }

    private function signedData(array $overrides = [], string $token = 'test-max-token'): string
    {
        $fields = array_replace([
            'auth_date' => (string) time(),
            'query_id' => 'test-query',
            'user' => json_encode(['id' => 9000000001, 'first_name' => 'Иван + Пётр']),
        ], $overrides);
        ksort($fields);
        $lines = array_map(fn ($key) => $key.'='.$fields[$key], array_keys($fields));
        $fields['hash'] = hash_hmac('sha256', implode("\n", $lines), hash_hmac('sha256', $token, 'WebAppData', true));

        return http_build_query($fields, '', '&', PHP_QUERY_RFC3986);
    }
}
