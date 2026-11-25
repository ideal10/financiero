<?php
/**
 * Keeps the module sidebar folded while the user moves inside the module
 * where they folded it, so the search, create and edit screens of an option
 * do not reopen it. Entering another module shows it again, since it holds
 * that module's navigation. toggleMenu() in css/programas.js stores the
 * module the sidebar was folded in; this script goes right after the
 * .menu-sidebar element and folds it before the first paint, so the slide
 * transition does not run on every page load.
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
