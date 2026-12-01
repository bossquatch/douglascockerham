<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WowRecipeSnapshotController
{
    public function __invoke(Request $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        $token = config('wow.recipe_report_token');
        $provided = $request->bearerToken();

        if (! is_string($token) || $token === '' || $provided === null || ! hash_equals($token, $provided)) {
            return response()->json(['message' => 'Unauthorized.'], 401, $headers + ['WWW-Authenticate' => 'Bearer']);
        }

        $snapshot = DB::table('wow_character_snapshots as snapshots')
            ->join('wow_imports as imports', 'snapshots.import_id', '=', 'imports.id')
            ->whereRaw('LOWER(snapshots.realm) = ?', ['nightstorm'])
            ->whereRaw('LOWER('.DB::connection()->getQueryGrammar()->wrap('snapshots.character').') = ?', ['darvor'])
            ->orderByDesc('imports.captured_at')
            ->orderByDesc('snapshots.id')
            ->first(['snapshots.id', 'imports.captured_at', 'snapshots.stats']);

        if ($snapshot === null) {
            return response()->json(['message' => 'No Darvor Nightstorm recipe snapshot is available.'], 404, $headers);
        }

        $recipes = DB::table('wow_learned_recipes')->where('snapshot_id', $snapshot->id)
            ->orderBy('profession')->orderBy('name')->get(['profession', 'name'])
            ->groupBy('profession')->map(fn ($entries) => $entries->pluck('name')->unique()->values());

        $payload = [
            'character' => 'Darvor Nightstorm',
            'captured_at' => Carbon::parse($snapshot->captured_at, 'UTC')->toIso8601String(),
            'recipes' => (object) $recipes->all(),
        ];

        if ($request->query('include') === 'gear') {
            $stats = json_decode($snapshot->stats ?? '{}', true) ?? [];
            $payload['stats'] = (object) array_intersect_key($stats, array_flip([
                'level', 'class', 'race', 'faction', 'specialization', 'spell_power',
                'spell_crit', 'spell_penetration', 'intellect', 'spirit', 'stamina',
            ]));
            $payload['equipment'] = (object) ($stats['equipment'] ?? []);
        }

        return response()->json($payload, 200, $headers);
    }
}
