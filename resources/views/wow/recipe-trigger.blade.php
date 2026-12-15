<button type="button" class="recipe-popover-trigger" data-recipe-name="{{ $recipeName }}"
    data-recipe-profession="{{ $recipeProfession }}" @isset($recipeSpell) data-recipe-spell="{{ $recipeSpell }}" @endisset
    aria-haspopup="dialog" aria-controls="wow-recipe-popover" aria-expanded="false">{{ $recipeName }}</button>
