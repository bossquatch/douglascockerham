<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('requires a configured reporting token', function () {
    $url = '/wow/api/darvor/recipes';

    config(['wow.recipe_report_token' => null]);
    $this->getJson($url, ['Authorization' => 'Bearer report-secret'])->assertUnauthorized();

    config(['wow.recipe_report_token' => 'report-secret']);
    $this->getJson($url)->assertUnauthorized();
    $this->getJson($url, ['Authorization' => 'Bearer wrong-secret'])->assertUnauthorized();
});

it('returns only Darvor’s latest captured recipes to an authorized caller', function () {
    config(['wow.recipe_report_token' => 'report-secret']);
    $url = '/wow/api/darvor/recipes';
    $headers = ['Authorization' => 'Bearer report-secret'];

    $this->getJson($url, $headers)->assertNotFound();

    foreach ([
        ['Darvor', '2026-11-28 23:26:00', 'Leatherworking', 'Cured Heavy Hide'],
        ['Darvor', '2026-11-27 23:26:00', 'First Aid', 'Linen Bandage'],
        ['Other', '2026-11-29 23:26:00', 'Cooking', 'Spice Bread'],
    ] as [$character, $capturedAt, $profession, $recipe]) {
        $import = DB::table('wow_imports')->insertGetId([
            'sha256' => hash('sha256', $recipe),
            'source' => 'character',
            'captured_at' => $capturedAt,
            'imported_at' => $capturedAt,
        ]);
        $snapshot = DB::table('wow_character_snapshots')->insertGetId([
            'import_id' => $import,
            'character' => $character,
            'realm' => 'Nightstorm',
            'stats' => '{}',
        ]);
        DB::table('wow_learned_recipes')->insert([
            'snapshot_id' => $snapshot,
            'profession' => $profession,
            'name' => $recipe,
        ]);
        if ($recipe === 'Cured Heavy Hide') {
            DB::table('wow_learned_recipes')->insert([
                'snapshot_id' => $snapshot,
                'profession' => 'Cooking',
                'name' => 'Roast Raptor',
            ]);
        }
    }

    $this->getJson($url, $headers)->assertOk()->assertExactJson([
        'character' => 'Darvor Nightstorm',
        'captured_at' => '2026-11-28T23:26:00+00:00',
        'recipes' => ['Cooking' => ['Roast Raptor'], 'Leatherworking' => ['Cured Heavy Hide']],
    ]);
});
