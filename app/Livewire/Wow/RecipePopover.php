<?php

namespace App\Livewire\Wow;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class RecipePopover extends Component
{
    #[Renderless]
    public function details(string $profession, string $name, ?int $spell = null): string
    {
        abort_unless(Auth::check(), 403);
        abort_if(mb_strlen($profession) > 80 || mb_strlen($name) > 200, 422);

        $path = resource_path('data/wow-profession-catalog.json');
        $catalog = is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
        $supplementPath = resource_path('data/wow-recipe-supplement.json.gz');
        if (is_file($supplementPath)) {
            $supplement = json_decode(gzdecode(file_get_contents($supplementPath)), true, flags: JSON_THROW_ON_ERROR);
            $catalog['professions'] = ($catalog['professions'] ?? []) + $supplement['professions'];
        }

        $normalize = fn (string $value) => mb_strtolower(trim(str_replace('’', "'", $value)));
        $profession = collect(array_keys($catalog['professions'] ?? []))
            ->first(fn ($key) => $normalize($key) === $normalize($profession), $profession);
        $matches = collect($catalog['professions'][$profession] ?? [])
            ->filter(fn ($recipe) => $spell === null
                ? $normalize($recipe['name']) === $normalize($name)
                : $recipe['id'] === $spell);
        $recipe = $matches->count() === 1 ? $matches->first() : null;

        $legacy = [];
        $legacyPath = resource_path('data/wow-leatherworking.json');
        if ($profession === 'Leatherworking' && is_file($legacyPath)) {
            $legacy = json_decode(file_get_contents($legacyPath), true, flags: JSON_THROW_ON_ERROR)[$name] ?? [];
        }

        return view('wow.recipe-popover-details', compact('profession', 'name', 'recipe', 'legacy'))->render();
    }

    public function render()
    {
        return view('livewire.wow.recipe-popover');
    }
}
