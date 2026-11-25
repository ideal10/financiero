<?php
/**
 * Keeps the module sidebar folded across pages once the user folds it, so
 * moving between the search, create and edit screens of an option does not
 * reopen it. toggleMenu() in css/programas.js stores the state; this script
 * goes right after the .menu-sidebar element and folds it before the first
 * paint, so the slide transition does not run on every page load.
 */
?>
<script>
    try {
        if (localStorage.getItem('menuSidebarCollapsed') === '1') {
            document.currentScript.previousElementSibling.classList.add('toggle');
        }
    } catch (e) {}
</script>
