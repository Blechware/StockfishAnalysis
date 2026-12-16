<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneAnalysesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_prunes_games_and_cascades_to_analyses(): void
    {
        $oldGame = Game::factory()->create();
        $oldGame->forceFill(['created_at' => now()->subDays(40)])->save();
        $oldAnalysis = Analysis::factory()->for($oldGame)->create();

        $newGame = Game::factory()->create();

        $this->artisan('chess:prune', ['--days' => 30])->assertSuccessful();

        $this->assertDatabaseMissing('games', ['id' => $oldGame->id]);
        $this->assertDatabaseMissing('analyses', ['id' => $oldAnalysis->id]);
        $this->assertDatabaseHas('games', ['id' => $newGame->id]);
    }

    public function test_uses_configured_retention_by_default(): void
    {
        config()->set('chess.retention.days', 7);

        $oldGame = Game::factory()->create();
        $oldGame->forceFill(['created_at' => now()->subDays(10)])->save();
        $newGame = Game::factory()->create();

        $this->artisan('chess:prune')->assertSuccessful();

        $this->assertDatabaseMissing('games', ['id' => $oldGame->id]);
        $this->assertDatabaseHas('games', ['id' => $newGame->id]);
    }
}
