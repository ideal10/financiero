
<?php
headerAdmin($data);

?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL?>/tesoreria/pagos/acuerdo-caja-menor/buscar'">Acuerdo Apertura Caja Menor</li>
            <li @click="window.location.href='<?=URL?>/tesoreria/pagos/egreso-caja-menor/buscar'">Egreso Caja Menor</li>
            <li @click="window.location.href='<?=URL?>/tesoreria/pagos/comprobante-caja-menor/buscar'">Coontabiliza Reintegro Caja Menor</li>
    </div>
</div>
<?php
footerAdmin($data);
?>