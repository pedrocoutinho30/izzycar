<?php

namespace Tests\Feature\Api\V1;

use App\Models\ApiClient;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class ApiAuthAndErrorsTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private string $key;
    private ApiClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->client, $this->key] = ApiClient::issue('Site X', $this->backofficeUser('angariador', ['referral_code' => 'PARC01']));

        Route::middleware(['api', 'api.locale', 'api.client', 'throttle:partner-api'])->prefix('api/v1/_probe')->group(function () {
            Route::get('ok', fn () => ['ok' => true]);
            Route::post('validate', function (\Illuminate\Http\Request $r) {
                $r->validate(['email' => 'required|email']);
            });
            Route::get('boom', fn () => throw new \RuntimeException('secret db detail'));
        });
    }

    private function auth(?string $key = null): array
    {
        return ['Authorization' => 'Bearer ' . ($key ?? $this->key)];
    }

    public function test_missing_key_returns_401_standard_body(): void
    {
        $this->getJson('/api/v1/_probe/ok')->assertStatus(401)
            ->assertExactJson(['error' => ['code' => 'unauthenticated', 'message' => 'Invalid or missing API key.']]);
    }

    public function test_revoked_key_returns_401(): void
    {
        $this->client->revoke();
        $this->getJson('/api/v1/_probe/ok', $this->auth())->assertStatus(401);
    }

    public function test_valid_key_passes_and_sets_last_used_at(): void
    {
        $this->getJson('/api/v1/_probe/ok', $this->auth())->assertOk()->assertJson(['ok' => true]);
        $this->assertNotNull($this->client->fresh()->last_used_at);
    }

    public function test_validation_error_body_is_english_and_standard(): void
    {
        $this->postJson('/api/v1/_probe/validate', [], $this->auth())->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonPath('error.message', 'The given data was invalid.')
            ->assertJsonPath('error.details.email.0', 'The email field is required.');
    }

    public function test_unknown_route_returns_standard_404(): void
    {
        $this->getJson('/api/v1/nao-existe', $this->auth())->assertStatus(404)->assertJsonPath('error.code', 'not_found');
    }

    public function test_wrong_method_returns_405(): void
    {
        $this->postJson('/api/v1/_probe/ok', [], $this->auth())->assertStatus(405)->assertJsonPath('error.code', 'method_not_allowed');
    }

    public function test_rate_limit_returns_429_with_retry_after(): void
    {
        RateLimiter::for('partner-api', fn () => Limit::perMinute(2)->by('t'));
        $this->getJson('/api/v1/_probe/ok', $this->auth())->assertOk();
        $this->getJson('/api/v1/_probe/ok', $this->auth())->assertOk();
        $this->getJson('/api/v1/_probe/ok', $this->auth())->assertStatus(429)
            ->assertJsonPath('error.code', 'too_many_requests')->assertHeader('Retry-After');
    }

    public function test_unhandled_exception_returns_500_without_message(): void
    {
        config(['app.debug' => true]);
        $r = $this->getJson('/api/v1/_probe/boom', $this->auth())->assertStatus(500)->assertJsonPath('error.code', 'server_error');
        $this->assertStringNotContainsString('secret db detail', $r->getContent());
    }

    public function test_non_api_routes_keep_default_error_rendering(): void
    {
        $this->get('/api/models/999999')->assertStatus(404);
    }
}
