<?php

namespace App\Services;

class WowRecipeCatalog
{
    public function professions(): array
    {
        $path = resource_path('data/wow-profession-catalog.json');
        $catalog = is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : [];
        $supplementPath = resource_path('data/wow-recipe-supplement.json.gz');
        if (is_file($supplementPath)) {
            $supplement = json_decode(gzdecode(file_get_contents($supplementPath)), true, flags: JSON_THROW_ON_ERROR);
            $catalog['professions'] = ($catalog['professions'] ?? []) + ($supplement['professions'] ?? []);
        }

        return $catalog['professions'] ?? [];
    }
}
