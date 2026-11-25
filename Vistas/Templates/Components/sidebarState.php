<?php
/**
 * Keeps the module sidebar folded while the user moves inside the module
 * where they folded it, so the search, create and edit screens of an option
 * do not reopen it. Entering another module shows it again, since it holds
 * that module's navigation. toggleMenu() in css/programas.js stores the
 * module the sidebar was folded in; this script goes right after the
 * .menu-sidebar element and folds it before the first paint, so the slide
 * transition does not run on every page load.
 *
 * It also prints the handle on the sidebar's right edge, halfway down, that
 * folds and unfolds it like the menu button in the header. The handle sits
 * in a zero-width column after the sidebar, so it follows the slide and
 * stays visible when the sidebar is folded.
 */
?>
<script>
    try {
        const sidebar = document.currentScript.previousElementSibling;
        const foldedModule = localStorage.getItem('menuSidebarCollapsedModule');
        if (foldedModule !== null && foldedModule !== '' && foldedModule === sidebar.dataset.module) {
            sidebar.classList.add('toggle');
        } else if (foldedModule !== null && sidebar.dataset.module) {
            localStorage.removeItem('menuSidebarCollapsedModule');
        }
    } catch (e) {}
</script>
<div class="menu-sidebar-edge">
    <button type="button" class="menu-sidebar-handle" onclick="toggleMenu()" title="Recoger o mostrar el menú" aria-label="Recoger o mostrar el menú">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M560-240 320-480l240-240 56 56-184 184 184 184-56 56Z"/></svg>
    </button>
</div>
