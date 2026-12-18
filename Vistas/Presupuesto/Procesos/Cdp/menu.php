<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50">
            <li onclick="window.location.href='<?= URL ?>/presupuesto/procesos/cdp/basico/crear'">CDP básico</li>
            <li onclick="window.location.href='<?= URL ?>/presupuesto/procesos/cdp/solicitud/crear'">Certificado de disponibilidad presupuestal</li>
            <li onclick="window.location.href='<?= URL ?>/presupuesto/procesos/cdp/nomina/crear'">CDP nómina V2</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
