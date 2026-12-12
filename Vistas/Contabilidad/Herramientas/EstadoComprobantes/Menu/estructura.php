<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50">
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados'">Comprobantes descuadrados</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados-centro-costo'">Comprobantes descuadrados por centros de costo</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-contabilizacion'">Comprobantes sin contabilización</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-cuenta'">Comprobantes sin cuenta contable</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-sin-utilizar'">Comprobantes sin utilizar</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-anulados'">Comprobantes anulados</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-incompletos'">Comprobantes incompletos</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-completos'">Comprobantes completos</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales'">Razonabilidad saldos finales</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/variaciones-relativas'">Variaciones relativas</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/cuentas-no-auxiliares'">Cuentas no auxiliares</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/cuentas-no-existentes'">Cuentas no existentes en el catálogo</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/cabeceras-repetidas'">Cabeceras repetidas</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comprobantes-negativos'">Comprobantes negativos</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
