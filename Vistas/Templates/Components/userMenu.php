<?php
/**
 * The list of the user menu that opens from the photo in the header, shared
 * by the Vue screens (infoPerfil() in Librerias/core/Helpers.php), the legacy
 * pages of the new interface (Vistas/Templates/legacyHeader.php) and the old
 * legacy header (cuadro_titulos() in funciones.inc).
 *
 * It starts with when the session started, as a muted note, then the
 * actions: every row is clickable as a whole and has the same font size.
 *
 * @var string $userMenuUrl the app root the links point at
 */
$userMenuStarted = \App\Navigation\UserMenu::sessionStarted($_SESSION[\App\Navigation\UserMenu::SESSION_KEY] ?? null);
$userMenuLink = static fn (string $path): string => htmlspecialchars("location.href='".$userMenuUrl.$path."'", ENT_QUOTES, 'UTF-8');
?>
<ul class="user-menu">
    <?php if ($userMenuStarted !== null) { ?>
    <li class="user-menu-session">
        <span>Sesión iniciada</span>
        <span><?= htmlspecialchars($userMenuStarted, ENT_QUOTES, 'UTF-8') ?></span>
    </li>
    <?php } ?>
    <?php if (($_SESSION['id'] ?? null) == 1) { ?>
    <div class="dropdown-container">
        <button type="button" onclick="showDropdown(this)" class="dropdown-item hover-primary d-flex align-items-center justify-between w-100">
            <span class="text-nowrap">Navegación</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-360 280-560h400L480-360Z"/></svg>
        </button>
        <div class="dropdown-content-submenu d-none w-100">
            <ul class="border-none">
                <li class="dropdown-item" onclick="<?= $userMenuLink('/administracion/sistema/modulos/buscar') ?>">Módulos</li>
                <li class="dropdown-item" onclick="<?= $userMenuLink('/administracion/sistema/menu/buscar') ?>">Menú</li>
                <li class="dropdown-item" onclick="<?= $userMenuLink('/administracion/sistema/seccion/buscar') ?>">Secciones</li>
                <li class="dropdown-item" onclick="<?= $userMenuLink('/administracion/sistema/opcion/buscar') ?>">Opciones</li>
            </ul>
        </div>
    </div>
    <?php } ?>
    <li class="dropdown-item d-flex align-items-center justify-between" onclick="<?= $userMenuLink('/administracion/sistema/usuarios/perfil') ?>">
        <span>Mi perfil</span>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-480q-66 0-113-47t-47-113q0-66 47-113t113-47q66 0 113 47t47 113q0 66-47 113t-113 47ZM160-160v-112q0-34 17.5-62.5T224-378q62-31 126-46.5T480-440q66 0 130 15.5T736-378q29 15 46.5 43.5T800-272v112H160Zm80-80h480v-32q0-11-5.5-20T700-306q-54-27-109-40.5T480-360q-56 0-111 13.5T260-306q-9 5-14.5 14t-5.5 20v32Zm240-320q33 0 56.5-23.5T560-640q0-33-23.5-56.5T480-720q-33 0-56.5 23.5T400-640q0 33 23.5 56.5T480-560Zm0-80Zm0 400Z"/></svg>
    </li>
    <li class="dropdown-item d-flex align-items-center justify-between" onclick="<?= $userMenuLink('/auth/logout') ?>">
        <span>Cerrar sesión</span>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M200-120q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h280v80H200v560h280v80H200Zm440-160-55-58 102-102H360v-80h327L585-622l55-58 200 200-200 200Z"/></svg>
    </li>
</ul>
