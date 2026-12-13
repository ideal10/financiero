<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto d-flex" style="height:70vh">
        <div class="w-50">
            <h2 class="titulos m-0">Revisión bancos</h2>
            <ol class="list-group">
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso'">Comparar valor banco - egreso neto</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-banco-egreso-nomina'">Comparar valor banco - egreso nómina neto</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-recibos-caja'">Comparar recibo de ingreso (recibo de caja) - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-ingresos-internos'">Comparar ingresos internos - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-recaudo-por-clasificar'">Comparar recaudo por clasificar - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-recaudo-transferencias'">Comparar recaudo por transferencias - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-recaudo-servicios-publicos'">Comparar recaudo servicios públicos - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-traslados-bancarios'">Comparar traslados bancarios - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-recaudo-terceros'">Comparar pagos recaudos terceros - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-otros-egresos'">Comparar pagos otros egresos - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-retenciones-ica'">Comparar retenciones ICA - contabilidad</li>
            </ol>
        </div>
        <div class="w-50">
            <h2 class="titulos m-0">Revisión otros documentos</h2>
            <ol class="list-group">
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/liquidaciones-sin-recaudo/reporte'">Liquidaciones sin recaudo</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-hasta-2025'">Comparar liquidación de nómina - contabilidad hasta 2025</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-nomina-2026'">Comparar liquidación de nómina - contabilidad 2026</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-egreso-nomina-2026'">Comparar egreso de nómina - contabilidad 2026</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos-hasta-2025'">Comparar nómina - egresos hasta 2025</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-nomina-egresos'">Comparar nómina - egresos 2026</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos'">Comparar ingresos liquidación - recaudo transferencia o ingresos internos</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos-recibos'">Comparar liquidación ingresos - recibos de caja</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-obligacion-egresos'">Comparar obligación - egresos</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-egresos-obligacion'">Comparar egresos - obligación</li>
                <?php if ($data['pagos_por_cxp']) { ?>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-retenciones'">Comparar valor CxP contabilidad - CxP tesorería (retenciones)</li>
                <?php } else { ?>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-retenciones'">Comparar valor egreso contabilidad - egreso tesorería (retenciones)</li>
                <?php } ?>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-otros-recaudos'">Comparar otros recaudos - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-ingresos-internos'">Comparar liquidación ingresos internos - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-recaudo-transferencia'">Comparar liquidación recaudo transferencia - contabilidad</li>
                <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/reporte-predial-recibo-caja/reporte'">Liquidaciones predial pagas sin recibo de caja</li>
            </ol>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
