<?php

namespace Tests\Unit;

use App\Services\Import\LichessImporter;
use Tests\TestCase;

class LichessImporterSupportsTest extends TestCase
{
    public function test_supports_lichess_game_urls(): void
    {
        $importer = new LichessImporter;

        $this->assertTrue($importer->supports('https://lichess.org/abcd1234'));
        $this->assertTrue($importer->supports('https://lichess.org/abcd1234/black'));
        $this->assertTrue($importer->supports('https://lichess.org/abcd1234#42'));
        $this->assertTrue($importer->supports('https://lichess.org/game/abcd1234'));
        $this->assertTrue($importer->supports('https://lichess.org/game/abcd1234/white'));
        $this->assertTrue($importer->supports('http://www.lichess.org/abcd1234'));
    }

    public function test_rejects_other_hosts_and_malformed_urls(): void
    {
        $importer = new LichessImporter;

        $this->assertFalse($importer->supports('https://evil.example.com/abcd1234'));
        $this->assertFalse($importer->supports('https://lichess.org.evil.com/abcd1234'));
        $this->assertFalse($importer->supports('https://lichess.org/short'));
        $this->assertFalse($importer->supports('ftp://lichess.org/abcd1234'));
        $this->assertFalse($importer->supports('1. e4 e5'));
        $this->assertFalse($importer->supports(''));
    }

    public function test_extracts_the_game_id_from_the_export_url_it_builds(): void
    {
        // The id used for the export request must be the 8 character game id.
        $importer = new LichessImporter;
        $method = new \ReflectionMethod($importer, 'gameId');

        $this->assertSame('abcd1234', $method->invoke($importer, 'https://lichess.org/game/abcd1234/black'));
        $this->assertSame('abcd1234', $method->invoke($importer, 'https://lichess.org/abcd1234'));
    }
}
