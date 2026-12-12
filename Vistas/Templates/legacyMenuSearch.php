<?php
/**
 * Menu option search of the toolbar for legacy pages, like the one in
 * navButtons.php. Lists the options the user can read; css/programas.js
 * filters them with searchUserOption(). The star of each one pins it to the
 * home page favourites (toggleOptionFavorite()).
 */
$pinnedIds = \App\Home\PinnedOptionCache::ids($_SESSION, static fn (): \App\Home\FavoriteOptionRepository => new \App\Home\FavoriteOptionRepository(\App\Database::mysqli()));
?>
<div class="form-control w-25 d-flex flex-column menu-search">
    <input type="search" placeholder="Buscar" oninput="searchUserOption()" id="searchInputOption" class="h-100">
    <ul class="menu-search-container w-100 p-1 mt-0 border border-radius d-none">
        <?php foreach ($_SESSION['opciones'] ?? [] as $opcion) { if (empty($opcion['r'])) { continue; } ?>
        <li class="p-1 border-radius"><a class="d-block" href="<?= $opcion['url'] ?>"><?= $opcion['nom_opcion'] ?></a><?php if (isset($opcion['id_opcion'])) { $isPinned = in_array((int) $opcion['id_opcion'], $pinnedIds, true); ?><button type="button" class="menu-search-star<?= $isPinned ? ' is-on' : '' ?>" data-option-id="<?= (int) $opcion['id_opcion'] ?>" title="<?= $isPinned ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>" aria-pressed="<?= $isPinned ? 'true' : 'false' ?>" onclick="toggleOptionFavorite(this)"><svg viewBox="0 -960 960 960" aria-hidden="true"><path d="m233-120 65-281L80-590l288-25 112-265 112 265 288 25-218 189 65 281-247-149-247 149Z"/></svg></button><?php } ?></li>
        <?php } ?>
    </ul>
</div>
