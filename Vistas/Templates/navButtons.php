<?php

    $nuevoEvento = $data['botones']['nuevo']['evento'] ?? "onclick";
    $nuevoFuncion = $data['botones']['nuevo']['funcion'] ?? "window.location.href='" . $data['botones']['nuevo']['url'] . "'";

    $guardarEvento = $data['botones']['guardar']['evento'] ?? "@click";
    $guardarFuncion = $data['botones']['guardar']['funcion'] ?? "window.location.href='" . $data['botones']['guardar']['url'] . "'";

    $buscarEvento = $data['botones']['buscar']['evento'] ?? "onclick";
    $buscarFuncion = $data['botones']['buscar']['funcion'] ?? "window.location.href='" . $data['botones']['buscar']['url'] . "'";

    $pdfEvento = $data['botones']['pdf']['evento'] ?? "@click";
    $pdfFuncion = $data['botones']['pdf']['funcion'] ?? "window.location.href='" . $data['botones']['pdf']['url'] . "'";

    $excelEvento = $data['botones']['excel']['evento'] ?? "@click";
    $excelFuncion = $data['botones']['excel']['funcion'] ?? "window.location.href='" . $data['botones']['excel']['url'] . "'";

    $csvEvento = $data['botones']['csv']['evento'] ?? "@click";
    $csvFuncion = $data['botones']['csv']['funcion'] ?? "window.location.href='" . $data['botones']['csv']['url'] . "'";

    $anularEvento = $data['botones']['anular']['evento'] ?? "@click";
    $anularFuncion = $data['botones']['anular']['funcion'] ?? "window.location.href='" . $data['botones']['anular']['url'] . "'";

    $estadoEvento = $data['botones']['estado']['evento'] ?? "@click";
    $estadoFuncion = $data['botones']['estado']['funcion'] ?? "window.location.href='" . $data['botones']['estado']['url'] . "'";

    
    $reflejarEvento = $data['botones']['reflejar']['evento'] ?? "@click";
    $reflejarFuncion = $data['botones']['reflejar']['funcion'] ?? "window.location.href='" . $data['botones']['reflejar']['url'] . "'";

    // The module of the option being shown, which the router stores for this
    // request; else the page's own URL; never an empty URL (a blank window).
    $nuevaVentana = $_SESSION['permisos']['ruta_modulo'] ?? '';
    if($nuevaVentana === ''){
        $nuevaVentana = $data['botones']['ventana']['url'] ?? '';
    }
    if($nuevaVentana === ''){
        $nuevaVentana = URL."/principal/inicio";
    }

    $nuevo = $nuevoEvento."=".'"'.$nuevoFuncion.'"';
    $guardar = $guardarEvento."=".'"'.$guardarFuncion.'"';
    $buscar = $buscarEvento."=".'"'.$buscarFuncion.'"';
    $excel = $excelEvento."=".'"'.$excelFuncion.'"';
    $csv = $csvEvento."=".'"'.$csvFuncion.'"';
    $pdf = $pdfEvento."=".'"'.$pdfFuncion.'"';
    $reflejar = $reflejarEvento."=".'"'.$reflejarFuncion.'"';
    $anular = $anularEvento."=".'"'.$anularFuncion.'"';
    $estado = $estadoEvento."=".'"'.$estadoFuncion.'"';

    $opciones = $_SESSION["opciones"] ?? [];
?>
<div style="height:1px;width:100%;" class="bg-white"></div>
<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow " id="newNavStyle">
    <div class="d-flex">
        <!-- NUEVO -->
        <?php if($data['botones']['nuevo']['mostrar']) { ?>
        <button type="button" <?=$nuevo?> class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['nuevo']['nombre']) ? $data['botones']['nuevo']['nombre'] : "Nuevo")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path></svg>
        </button>
        <?php } ?>
        <!-- CARGAR -->
        <?php if($data['botones']['cargar']['mostrar']) { ?>
        <button type="button" @click="<?=$data['botones']['cargar']['funcion']?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['cargar']['nombre']) ? $data['botones']['cargar']['nombre'] : "Cargar")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#1f1f1f"><path d="M440-320v-326L336-542l-56-58 200-200 200 200-56 58-104-104v326h-80ZM240-160q-33 0-56.5-23.5T160-240v-120h80v120h480v-120h80v120q0 33-23.5 56.5T720-160H240Z"/></svg>
        </button>
        <?php } ?>
        <!-- GUARDAR -->
        <?php if($data['botones']['guardar']['mostrar']) { ?>
        <button type="button" <?=$guardar?> class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['guardar']['nombre']) ? $data['botones']['guardar']['nombre'] : "Guardar")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                </path>
            </svg>
        </button>
        <?php } ?>
    
        <!-- Anular -->
        <?php if($data['botones']['anular']['mostrar']) { ?>
        <button type="button" <?=$anular?> class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['anular']['nombre']) ? $data['botones']['anular']['nombre'] : "Anular")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px"><path d="M480-80q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q54 0 104-17.5t92-50.5L228-676q-33 42-50.5 92T160-480q0 134 93 227t227 93Zm252-124q33-42 50.5-92T800-480q0-134-93-227t-227-93q-54 0-104 17.5T284-732l448 448Z"/></svg>
        </button>
        <?php } ?>
    
        <!-- Activar/Desactivar -->
        <?php if($data['botones']['estado']['mostrar']) { ?>
        <button type="button" <?=$estado?> class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['estado']['nombre']) ? $data['botones']['estado']['nombre'] : "Activar/Desactivar")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.2.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.--><path d="M512 320C512 214 426 128 320 128L320 512C426 512 512 426 512 320zM64 320C64 178.6 178.6 64 320 64C461.4 64 576 178.6 576 320C576 461.4 461.4 576 320 576C178.6 576 64 461.4 64 320z"/></svg>
        </button>
        <?php } ?>
    
        <!-- REFLEJAR -->
        <?php if($data['botones']['reflejar']['mostrar']) { ?>
        <button type="button" <?=$reflejar?> class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['reflejar']['nombre']) ? $data['botones']['reflejar']['nombre'] : "Reflejar")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z">
                </path>
            </svg>
        </button>
        <?php } ?>
    
        <!-- BUSCAR -->
        <?php if($data['botones']['buscar']['mostrar']) { ?>
        <button type="button" <?=$buscar?> class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['buscar']['nombre']) ? $data['botones']['buscar']['nombre'] : "Buscar")?></span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path></svg>
        </button>
        <?php } ?>
        <!-- VENTANA -->
    
        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('<?=$nuevaVentana?>','',''); mypop.focus();">
            <span><?=(!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana")?></span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
        </button>
    
        <!-- DUPLICAR VENTANA -->
        <?php if($data['botones']['duplicar_ventana']['mostrar']) { ?>
        <button type="button" onclick="mypop=window.open('<?=$data['botones']['duplicar_ventana']['url']?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['duplicar_ventana']['nombre']) ? $data['botones']['duplicar_ventana']['nombre'] : "Duplicar ventana")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
        </button>
        <?php } ?>
        <!-- PDF -->
        <?php if($data['botones']['pdf']['mostrar']) { ?>
        <button type="button" <?=$pdf?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['pdf']['nombre']) ? $data['botones']['pdf']['nombre'] : "Exportar PDF")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path></svg>
        </button>
        <?php } ?>
        <!-- EXCEL -->
        <?php if($data['botones']['excel']['mostrar']) { ?>
        <button type="button" <?=$excel?> class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['excel']['nombre']) ? $data['botones']['excel']['nombre'] : "Exportar Excel")?></span>
            <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path></svg>
        </button>
        <?php } ?>
        <!-- CSV -->
        <?php if($data['botones']['csv']['mostrar']) { ?>
        <button type="button" <?=$csv?> class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['csv']['nombre']) ? $data['botones']['csv']['nombre'] : "Exportar a csv")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free v7.3.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2026 Fonticons, Inc.--><path d="M128 64C92.7 64 64 92.7 64 128L64 512C64 547.3 92.7 576 128 576L208 576L208 464C208 428.7 236.7 400 272 400L448 400L448 234.5C448 217.5 441.3 201.2 429.3 189.2L322.7 82.7C310.7 70.7 294.5 64 277.5 64L128 64zM389.5 240L296 240C282.7 240 272 229.3 272 216L272 122.5L389.5 240zM296 444C271.7 444 252 463.7 252 488L252 568C252 592.3 271.7 612 296 612L312 612C336.3 612 356 592.3 356 568L356 560C356 549 347 540 336 540C325 540 316 549 316 560L316 568C316 570.2 314.2 572 312 572L296 572C293.8 572 292 570.2 292 568L292 488C292 485.8 293.8 484 296 484L312 484C314.2 484 316 485.8 316 488L316 496C316 507 325 516 336 516C347 516 356 507 356 496L356 488C356 463.7 336.3 444 312 444L296 444zM432 444C403.3 444 380 467.3 380 496C380 524.7 403.3 548 432 548C438.6 548 444 553.4 444 560C444 566.6 438.6 572 432 572L400 572C389 572 380 581 380 592C380 603 389 612 400 612L432 612C460.7 612 484 588.7 484 560C484 531.3 460.7 508 432 508C425.4 508 420 502.6 420 496C420 489.4 425.4 484 432 484L456 484C467 484 476 475 476 464C476 453 467 444 456 444L432 444zM528 444C517 444 508 453 508 464L508 495.6C508 531.1 518.5 565.9 538.2 595.4L543.3 603.1C547 608.7 553.3 612 559.9 612C566.5 612 572.8 608.7 576.5 603.1L581.6 595.4C601.3 565.8 611.8 531.1 611.8 495.6L611.8 464C611.8 453 602.8 444 591.8 444C580.8 444 571.8 453 571.8 464L571.8 495.6C571.8 515.2 567.7 534.5 559.8 552.3C551.9 534.5 547.8 515.2 547.8 495.6L547.8 464C547.8 453 538.8 444 527.8 444z"/></svg>
        </button>
        <?php } ?>

        <?php foreach($data['botones']['otros_botones'] as $btn) { ?>
            <button type="button" class="btn btn-success btn-success-hover d-flex justify-between align-items-center" <?=$btn['evento']."=".'"'.$btn['funcion'].'"'?>>
                <span><?= $btn['titulo']?></span>
                <?= $btn['icono'] ?>
            </button>
        <?php }?>
        <!-- ATRÁS -->
        <?php if($data['botones']['atras']['mostrar']) { ?>
        <button type="button" onclick="window.location.href='<?=$data['botones']['atras']['url']?>'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span><?=(!empty($data['botones']['atras']['nombre']) ? $data['botones']['atras']['nombre'] : "Atrás")?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path></svg>
        </button>
        <?php } ?>
    </div>

    <div class="form-control w-25 d-flex flex-column menu-search">
        <input type="search" placeholder="Buscar" oninput="searchUserOption()" id="searchInputOption" class="h-100">
        <ul class="menu-search-container w-100 p-1 mt-0 border border-radius d-none">
            <?php /* The star pins the option to the home page favourites. */ $pinnedIds = \App\Home\PinnedOptionCache::ids($_SESSION, static fn (): \App\Home\FavoriteOptionRepository => new \App\Home\FavoriteOptionRepository(\App\Database::mysqli())); ?>
            <?php foreach($opciones as $opcion){ if(!empty($opcion["r"])){?>
            <li class="p-1 border-radius"><a  class="d-block" href="<?= $opcion["url"] ?>"><?= $opcion["nom_opcion"] ?></a><?php if (isset($opcion['id_opcion'])) { $isPinned = in_array((int) $opcion['id_opcion'], $pinnedIds, true); ?><button type="button" class="menu-search-star<?= $isPinned ? ' is-on' : '' ?>" data-option-id="<?= (int) $opcion['id_opcion'] ?>" title="<?= $isPinned ? 'Quitar de favoritos' : 'Agregar a favoritos' ?>" aria-pressed="<?= $isPinned ? 'true' : 'false' ?>" onclick="toggleOptionFavorite(this)"><svg viewBox="0 -960 960 960" aria-hidden="true"><path d="m233-120 65-281L80-590l288-25 112-265 112 265 288 25-218 189 65 281-247-149-247 149Z"/></svg></button><?php } ?></li>
            <?php } }?>
        </ul>
    </div>
</div>
