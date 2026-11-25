<?php require 'comun.inc'; ?>
<body>
    <div>
        <div id="myapp" style="height:inherit;" v-cloak>
            <div id="cargando" v-if="loading" class="loading"></div>
            <div>
                <table>
                    <tr>
                        <script>
                            barra_imagenes("ccpet");
                        </script><?php cuadro_titulos(); ?>
                    </tr>
                    <tr><?php menu_desplegable("ccpet"); ?></tr>
                </table>
                <div class="bg-white group-btn p-1"></div>
            </div>
            <div class="nav-tabs p-1 bg-white"></div>
        </div>
    </div>
</body>
-----
<?php require 'comun.inc'; ?>
<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>
    <div>
        <div id="myapp" style="height:inherit;" v-cloak>
            <div id="cargando" v-if="loading" class="loading"></div>
            <div>
                <div class="bg-white group-btn p-1"></div>
            </div>
            <div class="nav-tabs p-1 bg-white"></div>
        </div>
    </div>
    </div>
    </div>
</body>
