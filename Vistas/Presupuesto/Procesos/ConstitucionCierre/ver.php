<?php
/**
 * Presupuesto > Constitución cierre presupuestal > Ver: una constitución con
 * sus registros y sus totales. Datos y métodos:
 * assets/js/Presupuesto/Procesos/ConstitucionCierre/constitucion_ver.js.
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Presupuesto › Procesos',
    'listo' => 'objDatos',
    'numero' => ['texto' => "'N° ' + objDatos.consecutivo"],
    'estado' => ['texto' => "(objDatos.anulada ? 'Anulada' : 'Activa')", 'clase' => "(objDatos.anulada ? 'badge-danger' : 'badge-success')"],
    'datos' => ['Fecha' => 'objDatos.fecha', 'Vigencia' => 'objDatos.vigencia', 'Valor' => "'$' + formato(objDatos.valor)"],
];
$reservas = (bool) $data['reservas'];
$e = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" ref="ruta" value="<?= $e($data['ruta']) ?>">
    <input type="hidden" ref="id" value="<?= (int) $data['id'] ?>">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
<div class="page-scroll-body">
<div class="pantalla-paneles">
    <p class="nota-ayuda"><?= $e($data['fundamento']) ?></p>
    <template v-if="objDatos">
        <p v-if="objDatos.anulada" class="nota-ayuda nota-ayuda--alerta">Anulada: {{ objDatos.motivo_anulacion }}</p>
        <?php if ($reservas) { ?>
        <p v-else class="nota-ayuda">Para ejecutar las reservas, adiciónelas al presupuesto de {{ Number(objDatos.vigencia) + 1 }} con la vigencia del gasto 2 (Reservas) en Modificación a la programación presupuestal. El Excel trae los clasificadores de cada rubro.</p>
        <?php } ?>
        <div class="paneles-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>{{ objDatos.acto }}</h2>
                </header>
                <dl class="datos-rubro datos-rubro--fondo">
                    <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDatos.concepto }}</dd></div>
                    <div v-if="objDatos.motivo_extemporanea" class="datos-rubro__completo"><dt>Constituida fuera de plazo</dt><dd>{{ objDatos.motivo_extemporanea }}</dd></div>
                    <div><dt>Ordenador del gasto</dt><dd>{{ objDatos.ordenador }}<br>{{ objDatos.ordenador_cargo }}</dd></div>
                    <div><dt><?= $reservas ? 'Jefe de presupuesto' : 'Tesorero(a)' ?></dt><dd>{{ objDatos.responsable }}<br>{{ objDatos.responsable_cargo }}</dd></div>
                    <div><dt>Fenece</dt><dd>{{ objDatos.fenece }}</dd></div>
                    <div v-if="objDatos.usuario"><dt>Usuario</dt><dd>{{ objDatos.usuario }}</dd></div>
                </dl>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Resumen</h2>
                </header>
                <div class="resumen-modificacion">
                    <div class="resumen-modificacion__cifra resumen-modificacion__cifra--completa">
                        <span>Total constituido</span>
                        <strong>${{ formato(objDatos.valor) }}</strong>
                        <span>{{ objDatos.lineas.length }} registros</span>
                    </div>
                    <div v-for="clase in arrClases" :key="clase.codigo" class="resumen-modificacion__cifra">
                        <span>{{ clase.codigo }}</span>
                        <strong>${{ formato(clase.valor) }}</strong>
                    </div>
                </div>
            </section>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Por fuente de financiación <span class="panel-formulario__contador">{{ arrFuentes.length }}</span></h2>
            </header>
            <div class="overflow-auto">
                <table class="table fw-normal cdp-tabla">
                    <thead><tr><th>Fuente</th><th>Nombre</th><th class="text-right">Valor</th></tr></thead>
                    <tbody>
                        <tr v-for="fuente in arrFuentes" :key="fuente.codigo">
                            <td class="text-nowrap">{{ fuente.codigo }}</td>
                            <td>{{ fuente.nombre }}</td>
                            <td class="text-right text-nowrap">${{ formato(fuente.valor) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Registros <span class="panel-formulario__contador">{{ objDatos.lineas.length }}</span></h2>
            </header>
            <div class="cdp-buscar__contenedor">
                <table class="table table-hover fw-normal cdp-tabla">
                    <thead>
                        <tr>
                            <th class="text-center">RP</th>
                            <th>Tercero y objeto</th>
                            <th>Rubro</th>
                            <th class="text-right"><?= $reservas ? 'Compromiso' : 'Obligación' ?></th>
                            <th class="text-right"><?= $reservas ? 'Obligado' : 'Pagado' ?></th>
                            <th class="text-right"><?= $reservas ? 'Reserva' : 'Por pagar' ?></th>
                            <th><?= $reservas ? 'Justificación' : 'Soporte' ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="linea in objDatos.lineas" :key="linea.llave">
                            <td class="text-center text-nowrap"><a :href="enlaceRp(linea)" target="_blank" rel="noopener" class="fw-bold">{{ linea.rp }}</a><div class="celda-secundaria">{{ linea.fecha }}</div></td>
                            <td class="cdp-buscar__objeto">{{ linea.tercero || linea.documento }}<div class="celda-secundaria">{{ linea.contrato ? 'Contrato ' + linea.contrato + '. ' : '' }}{{ linea.objeto }}</div></td>
                            <td class="cierre-tabla__rubro">{{ linea.rubro }}<div class="celda-secundaria">{{ linea.descripcion }}</div><div v-if="linea.cpc" class="celda-secundaria">CPC {{ linea.cpc }}</div></td>
                            <td class="text-right text-nowrap">${{ formato(<?= $reservas ? 'linea.compromiso' : 'linea.obligacion' ?>) }}</td>
                            <td class="text-right text-nowrap">${{ formato(<?= $reservas ? 'linea.obligacion' : 'linea.pago' ?>) }}</td>
                            <td class="text-right text-nowrap fw-bold">${{ formato(linea.valor) }}</td>
                            <td><?php if ($reservas) { ?>{{ linea.justificacion }}<?php } else { ?>{{ linea.soporte }}<div v-if="linea.anticipo"><span class="badge badge-warning">Anticipo</span></div><?php } ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </template>
    <div v-else class="panel-formulario__vacio"><strong>{{ strError || 'Cargando…' }}</strong></div>
</div>
</div>
<?php footerAdmin($data); ?>
