<?php
/**
 * Toolbar shortcuts of every page, printed by navButtons.php (MVC screens)
 * and legacyMenuSearch.php (legacy screens): the favourite options and the
 * menu option search. Both list only the options the user may open. The
 * search is filtered by searchUserOption() in css/programas.js, and the
 * star of a result pins or unpins it (toggleOptionFavorite(), which also
 * redraws the favourites list).
 */
$shortcutOptions = \App\Home\OptionSearch::visible($_SESSION['opciones'] ?? [], $_SESSION['navegacion'] ?? []);
$pinnedOptionIds = \App\Home\PinnedOptionCache::ids($_SESSION, static fn (): \App\Home\FavoriteOptionRepository => new \App\Home\FavoriteOptionRepository(\App\Database::connection()));
$favoriteOptions = \App\Home\FavoriteOptions::shown($pinnedOptionIds, $shortcutOptions);
$starIcon = '<svg viewBox="0 -960 960 960" aria-hidden="true"><path d="m233-120 65-281L80-590l288-25 112-265 112 265 288 25-218 189 65 281-247-149-247 149Z"/></svg>';
$escape = \App\Html::escape(...);
$starButton = static function (array $option, bool $isPinned) use ($starIcon): string {
    return '<button type="button" class="menu-search-star'.($isPinned ? ' is-on' : '').'" data-option-id="'.$option['id'].'"'
        .' title="'.($isPinned ? 'Quitar de favoritos' : 'Agregar a favoritos').'" aria-pressed="'.($isPinned ? 'true' : 'false').'"'
        .' onclick="toggleOptionFavorite(this)">'.$starIcon.'</button>';
};
?>
<div class="menu-shortcuts d-flex gap-2">
    <div class="dropdown-container menu-favorites">
        <?php /* Laid out like the other toolbar buttons: the label, then the icon. */ ?>
        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center h-100" title="Opciones favoritas" aria-haspopup="true" onclick="this.nextElementSibling.classList.toggle('d-none')">
            <span>Favoritos</span>
            <?= $starIcon ?>
        </button>
        <?php /* Its own classes, not .dropdown-content, which the legacy css2/css3 style as a big menu. */ ?>
        <div class="menu-favorites-panel d-none">
            <div class="menu-favorites-header">Favoritos <span class="menu-favorites-count"><?= count($favoriteOptions) ?></span></div>
            <ul class="menu-favorites-list">
                <?php foreach ($favoriteOptions as $option) { ?>
                <li><a href="<?= $escape($option['url']) ?>"><span class="menu-favorites-name"><?= $escape($option['name']) ?></span><span class="menu-favorites-module"><?= $escape($option['module']) ?></span></a><?= $starButton($option, true) ?></li>
                <?php } ?>
            </ul>
            <p class="menu-favorites-empty<?= $favoriteOptions === [] ? '' : ' d-none' ?>"><?= $starIcon ?>Marque una opción con la estrella del Buscar para tenerla aquí.</p>
        </div>
    </div>
    <div class="form-control d-flex flex-column menu-search">
        <input type="search" placeholder="Buscar" oninput="searchUserOption()" id="searchInputOption" class="h-100">
        <ul class="menu-search-container d-none">
            <?php foreach ($shortcutOptions as $option) { ?>
            <li><a href="<?= $escape($option['url']) ?>"><span class="menu-search-name"><?= $escape($option['name']) ?></span><span class="menu-search-module"><?= $escape($option['module']) ?></span></a><?= $starButton($option, in_array($option['id'], $pinnedOptionIds, true)) ?></li>
            <?php } ?>
            <li class="menu-search-empty d-none">No hay opciones que coincidan.</li>
        </ul>
    </div>
</div>
