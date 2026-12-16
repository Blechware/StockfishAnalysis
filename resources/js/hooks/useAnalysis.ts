import { useQuery } from '@tanstack/react-query';
import type { Analysis } from '@/types';

async function fetchAnalysis(id: string): Promise<Analysis> {
    const response = await fetch(`/api/analyses/${id}`, {
        headers: { Accept: 'application/json' },
    });

    if (!response.ok) {
        throw new Error(`Failed to load the analysis (HTTP ${response.status}).`);
    }

    return (await response.json()) as Analysis;
}

/**
 * Single data source for the analysis page. Polling is an implementation
 * detail: switching to SSE/WebSockets later only changes this hook.
 */
export function useAnalysis(id: string, initialData?: Analysis) {
    return useQuery({
        queryKey: ['analysis', id],
        queryFn: () => fetchAnalysis(id),
        initialData,
        refetchInterval: (query) => {
            const status = query.state.data?.status;

            return status === 'queued' || status === 'running' ? 1500 : false;
        },
    });
}
