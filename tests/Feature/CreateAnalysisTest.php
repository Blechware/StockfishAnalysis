<?php

namespace Tests\Feature;

use App\Enums\AnalysisStatus;
use App\Jobs\AnalyzeGameJob;
use App\Models\Analysis;
use App\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CreateAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private const PGN = "[Event \"Test\"]\n[White \"Alice\"]\n[Black \"Bob\"]\n[Result \"1-0\"]\n\n1. e4 e5 2. Nf3 Nc6 1-0";

    public function test_pgn_submission_creates_a_game_and_a_queued_analysis(): void
    {
        Queue::fake();

        $response = $this->post('/analyses', ['input' => self::PGN, 'depth' => 12]);

        $analysis = Analysis::query()->firstOrFail();
        $response->assertRedirect(route('analysis.show', $analysis));

        $this->assertSame(12, $analysis->depth);
        $this->assertSame(AnalysisStatus::Queued, $analysis->status);
        $this->assertDatabaseHas('games', ['source' => 'pgn', 'white' => 'Alice', 'black' => 'Bob']);
        Queue::assertPushed(AnalyzeGameJob::class, fn (AnalyzeGameJob $job) => $job->analysisId === $analysis->id);
    }

    public function test_lichess_url_is_fetched_from_the_allowlisted_host(): void
    {
        Queue::fake();
        Http::fake(['lichess.org/*' => Http::response(self::PGN, 200)]);

        $this->post('/analyses', ['input' => 'https://lichess.org/abcd1234/black', 'depth' => 10])
            ->assertRedirect();

        $this->assertDatabaseHas('games', ['source' => 'lichess', 'source_id' => 'abcd1234']);

        Http::assertSent(fn ($request) => $request->url() === 'https://lichess.org/game/export/abcd1234?clocks=false&evals=false&opening=true');
    }

    public function test_repeated_lichess_submission_reuses_game_and_analysis(): void
    {
        Queue::fake();
        Http::fake(['lichess.org/*' => Http::response(self::PGN, 200)]);

        $this->post('/analyses', ['input' => 'https://lichess.org/abcd1234', 'depth' => 10])->assertRedirect();
        $this->post('/analyses', ['input' => 'https://lichess.org/abcd1234', 'depth' => 10])->assertRedirect();

        $this->assertSame(1, Game::query()->count());
        $this->assertSame(1, Analysis::query()->count());
    }

    public function test_chess_com_links_are_rejected_with_a_clear_message(): void
    {
        Queue::fake();

        $this->post('/analyses', ['input' => 'https://www.chess.com/game/live/123456', 'depth' => 10])
            ->assertSessionHasErrors(['input' => 'Chess.com links are not supported yet. Please paste the PGN instead.']);
    }

    public function test_licherss_404_is_reported(): void
    {
        Queue::fake();
        Http::fake(['lichess.org/*' => Http::response('Not found', 404)]);

        $this->post('/analyses', ['input' => 'https://lichess.org/abcd1234', 'depth' => 10])
            ->assertSessionHasErrors('input');
    }

    public function test_arbitrary_urls_are_not_fetched(): void
    {
        Queue::fake();

        $this->post('/analyses', ['input' => 'https://evil.example.com/abcd1234', 'depth' => 10])
            ->assertSessionHasErrors('input');
    }

    public function test_invalid_pgn_is_rejected(): void
    {
        Queue::fake();

        $this->post('/analyses', ['input' => '1. e4 e5 2. Qxe5', 'depth' => 10])
            ->assertSessionHasErrors('input');
    }

    public function test_depth_must_be_within_configured_bounds(): void
    {
        Queue::fake();

        $this->post('/analyses', ['input' => self::PGN, 'depth' => 1])->assertSessionHasErrors('depth');
        $this->post('/analyses', ['input' => self::PGN, 'depth' => 99])->assertSessionHasErrors('depth');
    }

    public function test_input_is_required(): void
    {
        $this->post('/analyses', ['depth' => 10])->assertSessionHasErrors('input');
    }
}
