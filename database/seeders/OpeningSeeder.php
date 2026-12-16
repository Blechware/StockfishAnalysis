<?php

namespace Database\Seeders;

use App\Contracts\ChessRulesInterface;
use App\Models\Opening;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class OpeningSeeder extends Seeder
{
    public function run(ChessRulesInterface $rules): void
    {
        if (Opening::query()->exists()) {
            $this->command?->info('Openings already seeded, skipping.');

            return;
        }

        $path = (string) config('chess.openings.data_path');
        $files = File::glob($path.'/*.tsv');

        if ($files === []) {
            $this->command?->warn('No opening data found in '.$path);

            return;
        }

        $rows = [];

        foreach ($files as $file) {
            $handle = fopen($file, 'r');
            if ($handle === false) {
                continue;
            }

            $header = fgetcsv($handle, separator: "\t");
            if ($header === false) {
                fclose($handle);

                continue;
            }

            while (($line = fgetcsv($handle, separator: "\t")) !== false) {
                if (count($line) < 3) {
                    continue;
                }

                [$eco, $name, $pgn] = $line;

                try {
                    $game = $rules->parsePgn($pgn);
                } catch (\Throwable) {
                    continue;
                }

                $last = $game->positions[count($game->positions) - 1];

                $rows[] = [
                    'eco' => $eco,
                    'name' => $name,
                    'pgn' => $pgn,
                    'epd' => $rules->epd($last->fen),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            fclose($handle);
        }

        Opening::query()->delete();

        foreach (array_chunk($rows, 500) as $chunk) {
            Opening::query()->insert($chunk);
        }

        $this->command?->info(sprintf('Seeded %d openings.', count($rows)));
    }
}
