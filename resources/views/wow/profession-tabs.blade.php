@php
    $key = fn (string $name) => mb_strtolower(trim($name));
    $ranks = collect($professionRanks)->keyBy(fn ($rank, $name) => $key($name));
    $recipes = collect($professionRecipes)->keyBy(fn ($names, $name) => $key($name));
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
            @php $names = collect($recipes->get($key($profession), []))->uniqueStrict()->values(); @endphp
            <section class="profession-tab-panel" role="tabpanel" tabindex="0"
                id="{{ $tabGroup }}-panel-{{ $loop->index }}" aria-labelledby="{{ $tabGroup }}-tab-{{ $loop->index }}"
                @unless($loop->first) hidden @endunless>
                <h3>{{ $profession }} <span class="muted">· {{ $names->count() }} known {{ \Illuminate\Support\Str::plural('recipe', $names->count()) }}</span></h3>
                @if($names->isEmpty())
                    <p class="muted">No learned recipes were recorded for this profession.</p>
                @else
                    <ul class="recipe-list">
                        @foreach($names as $name)
                            <li>@include('wow.recipe-trigger', ['recipeName' => $name, 'recipeProfession' => $profession, 'recipeSpell' => null])</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </details>
@endif
