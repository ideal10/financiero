<?php
/**
 * Menu option search of the toolbar for legacy pages, like the one in
 * navButtons.php. Lists the options the user can read; css/programas.js
 * filters them with searchUserOption().
 */
?>
<div class="form-control w-25 d-flex flex-column menu-search">
    <input type="search" placeholder="Buscar" oninput="searchUserOption()" id="searchInputOption" class="h-100">
    <ul class="menu-search-container w-100 p-1 mt-0 border border-radius d-none">
        <?php foreach ($_SESSION['opciones'] ?? [] as $opcion) { if (empty($opcion['r'])) { continue; } ?>
        <li class="p-1 border-radius"><a class="d-block" href="<?= $opcion['url'] ?>"><?= $opcion['nom_opcion'] ?></a></li>
        <?php } ?>
    </ul>
</div>
