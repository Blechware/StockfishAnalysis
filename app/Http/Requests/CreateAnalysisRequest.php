<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $depth = config('chess.depth');

        return [
            'input' => ['required', 'string', 'max:'.config('chess.import.max_pgn_bytes')],
            'depth' => ['required', 'integer', 'min:'.$depth['min'], 'max:'.$depth['max']],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'input.required' => 'Paste a Lichess link or a PGN.',
            'input.max' => 'That game is too large (max 100 KB).',
        ];
    }
}
