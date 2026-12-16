<?php

namespace Tests\Feature;

use App\Models\Analysis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    private const PGN = '1. e4 e5 2. Nf3 Nc6 1-0';

    public function test_create_endpoint_is_rate_limited_per_ip(): void
    {
        config()->set('chess.rate_limits.create_per_minute', 2);
        Queue::fake();

        $payload = ['input' => self::PGN, 'depth' => 10];

        $this->post('/analyses', $payload)->assertRedirect();
        $this->post('/analyses', $payload)->assertRedirect();
        $this->post('/analyses', $payload)->assertStatus(429);
    }

    public function test_polling_endpoint_has_its_own_limit(): void
    {
        config()->set('chess.rate_limits.poll_per_minute', 1);

        $analysis = Analysis::factory()->create();

        $this->getJson("/api/analyses/{$analysis->id}")->assertOk();
        $this->getJson("/api/analyses/{$analysis->id}")->assertStatus(429);
    }
}
