<?php headerAdmin($data);?>
<div class="bg">
    <div class="overflow-auto d-flex" style="height:70vh; gap: 1rem;">
        <ol class="list-group w-50">
            <li onclick="window.location.href='<?=URL?>/cont-recibocaja-reflejar.php'">Recibos de Caja</li>
            <li onclick="window.location.href='<?=URL?>/contabilidad/herramientas/liquidacion-transferencia/buscar'">Liquidar Recaudo Transferencia</li>
            <li onclick="window.location.href='<?=URL?>/contabilidad/herramientas/comprobante-transferencia/buscar'">Recaudo Transferencia</li>
            <li onclick="window.location.href='<?=URL?>/contabilidad/herramientas/liquidacion-ingresos-internos/buscar'">Liquidaci&oacute;n Ingresos Internos</li>
            <li onclick="window.location.href='<?=URL?>/contabilidad/herramientas/comprobante-ingresos-internos/buscar'">Recaudo Ingresos Internos</li>
            <li onclick="window.location.href='<?=URL?>/cont-pagotercerosvigant-reflejar.php'">Egresos no presupuestal</li>
            <li onclick="window.location.href='<?=URL?>/cont-recaudos-reflejar.php'">Liquidación otros tributos</li>
            <li onclick="window.location.href='<?=URL?>/cont-industriaver-reflejar.php'">Liquidaci&oacute;n Industria y Comercio</li>
            <li onclick="window.location.href='<?=URL?>/contabilidad/herramientas/pago-recaudo-terceros/buscar'">Pago Recaudo Terceros</li>
            <li onclick="window.location.href='<?=URL?>/cont-salidadirecta-reflejar.php'">Salida directa de almacen</li>
        </ol>
        <ol class="list-group w-50" >  
            <li onclick="window.location.href='<?=URL?>/cont-entradacompra-reflejar.php'">Entradas por compra</li>
            <li onclick="window.location.href='<?=URL?>/cont-entradaDonacion-reflejar.php'">Entradas por donacion</li>
            <li onclick="window.location.href='<?=URL?>/cont-ordenactivacion-reflejar.php'">Orden de Activaci&oacute;n</li>
            <li onclick="window.location.href='<?=URL?>/cont-recaudotransferenciasgr-reflejar.php'">Recaudo transferencia SGR</li>
            <li onclick="window.location.href='<?=URL?>/serv-comparacion-cont-serv.php'">Comparar recaudo completo servicios publicos nuevo - Contabilidad</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
