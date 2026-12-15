<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Character lookup · Auction Ledger</title>
    <link rel="stylesheet" href="{{ asset('auction-ledger-assets/ledger.css') }}?v={{ filemtime(public_path('auction-ledger-assets/ledger.css')) }}">
    <script src="{{ asset('auction-ledger-assets/ledger.js') }}?v={{ filemtime(public_path('auction-ledger-assets/ledger.js')) }}" defer></script>
    <link rel="stylesheet" href="{{ asset('auction-ledger-assets/recipe-popover.css') }}?v={{ filemtime(public_path('auction-ledger-assets/recipe-popover.css')) }}">
    <script src="{{ asset('auction-ledger-assets/recipe-popover.js') }}?v={{ filemtime(public_path('auction-ledger-assets/recipe-popover.js')) }}" defer></script>
    @livewireStyles
</head>
<body>
<main>
    <nav aria-label="Dashboard"><a href="{{ route('wow.dashboard') }}">← Auction Ledger</a></nav>
    @if($error)
        <section class="panel"><h1>Character unavailable</h1><p class="loss" role="alert">{{ $error }}</p></section>
    @else
        <section class="panel">
            @include('wow.character-summary', ['profileStats' => $stats, 'professionRecipes' => $recipes, 'profileName' => $name, 'craftOffers' => $craftOffers, 'talentGroups' => $talentGroups, 'balance' => $balance, 'buildOverride' => $buildOverride])
            @if($missing)
                <p class="muted">Battle.net didn’t supply {{ implode(', ', $missing) }} for this character.</p>
            @endif
        </section>
    @endif
    @include('wow.lookup')
</main>
    <livewire:wow.recipe-popover />
    @livewireScripts
</body>
</html>
