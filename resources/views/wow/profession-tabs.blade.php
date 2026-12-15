@php
    $key = fn (string $name) => mb_strtolower(trim(str_replace('’', "'", $name)));
    $ranks = collect($professionRanks)->keyBy(fn ($rank, $name) => $key($name));
    $recipes = collect($professionRecipes)->keyBy(fn ($names, $name) => $key($name));
    $catalog = collect(app(\App\Services\WowRecipeCatalog::class)->professions())
        ->keyBy(fn ($entries, $name) => $key($name));
    $professions = collect($professionRanks)->keys()->merge(collect($professionRecipes)->keys())->unique($key)->values();
@endphp
@if($professions->isNotEmpty())
    @php $tabGroup = 'profession-'.\Illuminate\Support\Str::uuid(); @endphp
    <details class="details-panel" open data-profession-tabs>
        <summary>Profession ranks</summary>
        <div class="progress-list profession-tab-list" role="tablist" aria-label="Professions">
            @foreach($professions as $profession)
                @php
                    $rank = $ranks->get($key($profession));
                    $hasProgress = is_string($rank) && preg_match('/^([0-9]+) \/ ([1-9][0-9]*)$/', $rank, $parts)
                        && (int) $parts[1] <= (int) $parts[2];
                @endphp
                <button type="button" class="profession profession-tab" role="tab"
                    id="{{ $tabGroup }}-tab-{{ $loop->index }}" aria-controls="{{ $tabGroup }}-panel-{{ $loop->index }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">
                    <span class="icon-label">@include('wow.icon', ['icon' => match ($key($profession)) {
                        'leatherworking' => 'craft', 'skinning' => 'materials', 'cooking' => 'cooking',
                        'fishing' => 'fishing', 'first aid' => 'first-aid', 'herbalism' => 'herbalism',
                        'alchemy' => 'alchemy', default => 'craft',
                    }]) {{ $profession }}</span>
                    <span class="muted profession-rank">
                        <span>{{ $rank ?? 'Rank unavailable' }}</span>
                        @if($hasProgress)
                            <strong>{{ rtrim(rtrim(number_format($parts[1] / $parts[2] * 100, 1), '0'), '.') }}%</strong>
                        @endif
                    </span>
                    @if($hasProgress)
                        <progress aria-label="{{ $profession }} rank" value="{{ $parts[1] }}" max="{{ $parts[2] }}"></progress>
                    @endif
                </button>
            @endforeach
        </div>
        @foreach($professions as $profession)
            @php
                $names = collect($recipes->get($key($profession), []))->unique($key);
                $entries = collect($catalog->get($key($profession), []));
                $listedNames = $entries->pluck('name')->map($key)->flip();
                $known = $names->map($key)->flip();
                $rows = $entries->concat($names->reject(fn ($name) => $listedNames->has($key($name)))
                    ->map(fn ($name) => ['name' => $name]));
                $rows = $rows->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
            @endphp
            <section class="profession-tab-panel" role="tabpanel" tabindex="0"
                id="{{ $tabGroup }}-panel-{{ $loop->index }}" aria-labelledby="{{ $tabGroup }}-tab-{{ $loop->index }}"
                @unless($loop->first) hidden @endunless data-recipe-browser>
                <h3>{{ $profession }} <span class="muted">· {{ $names->count() }} learned · {{ $rows->count() }} listed</span></h3>
                @if($rows->isEmpty())
                    <p class="muted">No recipe data is available for this profession.</p>
                @else
                    <div class="filters" data-recipe-browser-controls hidden>
                        <label>Search recipes <input type="search" placeholder="Name, category, or reagent"></label>
                        <label>Status <select>
                            <option value="">All recipes</option>
                            <option value="learned">Learned</option>
                            <option value="unrecorded">Not recorded</option>
                        </select></label>
                        <small role="status"></small>
                    </div>
                    <div class="scroll" role="region" aria-label="{{ $profession }} recipe catalog" tabindex="0">
                        <table class="profession-recipes">
                            <thead><tr><th scope="col">Recipe</th><th scope="col">Skill</th><th scope="col">Status</th></tr></thead>
                            <tbody>
                                @foreach($rows as $row)
                                    @php $isLearned = $known->has($key($row['name'])); @endphp
                                    <tr data-browser-status="{{ $isLearned ? 'learned' : 'unrecorded' }}"
                                        data-browser-search="{{ implode(' ', [$row['name'], $row['category'] ?? '', ...($row['materials'] ?? [])]) }}">
                                        <td>
                                            @include('wow.recipe-trigger', ['recipeName' => $row['name'], 'recipeProfession' => $profession, 'recipeSpell' => $row['id'] ?? null])
                                            @if(!empty($row['category']))<small class="muted">{{ $row['category'] }}</small>@endif
                                        </td>
                                        <td>{{ $row['skill'] ?? '—' }}</td>
                                        <td>@if($isLearned)<span class="recipe-learned">✓ Learned</span>@else<span class="muted">Not recorded</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach
    </details>
@endif
