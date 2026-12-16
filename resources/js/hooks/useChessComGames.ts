import { useQuery } from '@tanstack/react-query';
import type { ChessComGamesResponse } from '@/types';

export async function fetchChessComGames(user: string): Promise<ChessComGamesResponse> {
    const response = await fetch(`/api/chesscom/games?user=${encodeURIComponent(user)}`, {
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        let message = `Could not load the games (HTTP ${response.status}).`;

        try {
            const body = (await response.json()) as {
                message?: string;
                errors?: Record<string, string[]>;
            };
            message = body.errors?.user?.[0] ?? body.message ?? message;
        } catch {
            // Keep the generic message.
        }

        throw new Error(message);
    }

    return (await response.json()) as ChessComGamesResponse;
}

/**
 * Loads the recent games of a Chess.com player via the official API.
 * Disabled until a username has been submitted.
 */
export function useChessComGames(user: string | null) {
    return useQuery({
        queryKey: ['chesscom-games', user],
        queryFn: () => fetchChessComGames(user as string),
        enabled: user !== null,
        retry: false,
        staleTime: 60_000,
    });
}
