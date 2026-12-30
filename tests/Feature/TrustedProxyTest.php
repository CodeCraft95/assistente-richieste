<?php

namespace Tests\Feature;

use App\Models\CustomerRequest;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Request::setTrustedProxies([], -1);

        parent::tearDown();
    }

    public function test_visitors_behind_a_trusted_proxy_have_separate_limits(): void
    {
        config(['trustedproxy.proxies' => '192.0.2.0/24,198.51.100.1']);

        $this->exhaustLimitFrom('192.0.2.10', '203.0.113.1');

        $this->sendFrom('192.0.2.10', '203.0.113.1')->assertTooManyRequests();
        $this->sendFrom('192.0.2.10', '203.0.113.2')->assertRedirect('/richiesta');
    }

    public function test_an_address_invented_by_the_visitor_does_not_bypass_the_limit(): void
    {
        config(['trustedproxy.proxies' => '192.0.2.0/24']);

        $this->exhaustLimitFrom('192.0.2.10', '203.0.113.1');

        $this->sendFrom('192.0.2.10', '203.0.113.99, 203.0.113.1')->assertTooManyRequests();
    }

    public function test_forwarded_addresses_are_ignored_without_a_trusted_proxy(): void
    {
        config(['trustedproxy.proxies' => null]);

        $this->exhaustLimitFrom('192.0.2.10', '203.0.113.1');

        $this->sendFrom('192.0.2.10', '203.0.113.2')->assertTooManyRequests();
    }

    public function test_the_forwarded_host_is_never_used_in_links(): void
    {
        config(['trustedproxy.proxies' => '192.0.2.0/24']);

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->get('/richiesta', ['X-Forwarded-Host' => 'sito-falso.test', 'X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertDontSee('sito-falso.test')
            ->assertSee('https://localhost', false);
    }

    private function exhaustLimitFrom(string $proxy, string $visitor): void
    {
        $this->freezeTime();
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->sendFrom($proxy, $visitor)->assertRedirect('/richiesta');
        }
    }

    private function sendFrom(string $proxy, string $forwardedFor): TestResponse
    {
        $data = [...CustomerRequest::factory()->raw(), 'privacy' => '1'];

        return $this->withServerVariables(['REMOTE_ADDR' => $proxy])
            ->post('/richiesta', $data, ['X-Forwarded-For' => $forwardedFor]);
    }
}
