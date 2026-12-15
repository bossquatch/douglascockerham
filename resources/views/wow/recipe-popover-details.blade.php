<header class="recipe-popover-heading">
    <small>{{ $profession }}@if($recipe['category'] ?? null) · {{ $recipe['category'] }}@endif</small>
    <h2>{{ $recipe['name'] ?? $name }}</h2>
</header>
@if($recipe || $legacy)
    @if($recipe['partial'] ?? false)<p class="muted">Partial catalog data</p>@endif
    @if($legacy['details'] ?? null)<p>{{ implode(' · ', $legacy['details']) }}</p>@endif
    <dl>
        <dt>Learn at</dt>
        <dd>{{ $recipe['skill'] ?? $legacy['skill'] ?? 'Unverified' }}</dd>
        @if($recipe['yellow'] ?? $recipe['green'] ?? $recipe['gray'] ?? null)
            <dt>Skill thresholds</dt>
            <dd>
                @foreach(['yellow', 'green', 'gray'] as $rank)
                    @if(($recipe[$rank] ?? 0) > 0)<span class="recipe-rank-{{ $rank }}">{{ ucfirst($rank) }} {{ $recipe[$rank] }}</span>@endif
                @endforeach
            </dd>
        @elseif($legacy['skill_up'] ?? null)
            <dt>Yellow / gray</dt><dd>{{ $legacy['skill_up'] }}</dd>
        @endif
        <dt>Source</dt><dd>{{ $recipe['source'] ?? 'Unverified' }}</dd>
        @if($recipe['tools'] ?? null)
            <dt>Requires</dt><dd>{{ implode(', ', $recipe['tools']) }}</dd>
        @endif
        @if($recipe['cooldown'] ?? null)
            <dt>Cooldown</dt><dd>{{ number_format($recipe['cooldown'] / 60, 1) }} min</dd>
        @endif
    </dl>
    @if($recipe['outputs'] ?? null)
        <h3>Produces</h3>
        <ul>
            @foreach($recipe['outputs'] as $item)
                <li>{{ $item['name'] }} ×{{ $item['quantity'] }}
                    @if($item['level'] ?? null)<small>Requires level {{ $item['level'] }}</small>@endif
                    @if($item['item_level'] ?? null)<small>Item level {{ $item['item_level'] }}</small>@endif
                </li>
            @endforeach
        </ul>
    @elseif($legacy['item_level'] ?? null)
        <p>Item level {{ $legacy['item_level'] }}@if($legacy['requires_level'] ?? null) · Requires level {{ $legacy['requires_level'] }}@endif</p>
    @endif
    <h3>Materials per craft</h3>
    <ul>
        @forelse($recipe['materials'] ?? $legacy['materials'] ?? [] as $material)
            <li>{{ $material }}</li>
        @empty
            <li>{{ isset($recipe['materials']) ? 'No materials listed' : 'Materials unavailable' }}</li>
        @endforelse
    </ul>
    @if($recipe['recipe_items'] ?? null)
        <h3>Taught by</h3>
        <ul>
            @foreach($recipe['recipe_items'] as $item)
                <li><a href="https://www.wowhead.com/forever/item={{ $item['id'] }}">{{ $item['name'] }}</a>
                    @if($item['level'] ?? null)<small>Requires level {{ $item['level'] }}</small>@endif
                </li>
            @endforeach
        </ul>
    @endif
    @if($recipe)<a href="https://www.wowhead.com/forever/spell={{ $recipe['id'] }}">View recipe on Wowhead</a>@endif
@else
    <p class="muted">No unique catalog match for this recipe.</p>
@endif
