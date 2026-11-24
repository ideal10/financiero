<?php
require 'comun.inc';
?>
<html lang=es>
<body>
    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("acti");
                </script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>

    <section id="myapp" v-cloak>
        <div class="loading-container" v-show="isLoading"></div>
        <nav>
            <table>
                <tr><?php menu_desplegable("acti"); ?></tr>
            </table>
            <div class="bg-white group-btn p-1" id="newNavStyle"></div>
        </nav>
    </section>
</body>
</html>
-----
<?php
require 'comun.inc';
?>
<html lang=es>
<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

    <section id="myapp" v-cloak>
        <div class="loading-container" v-show="isLoading"></div>
        <nav>
            <div class="bg-white group-btn p-1" id="newNavStyle"></div>
        </nav>
    </section>
    </div>
    </div>
</body>
</html>
