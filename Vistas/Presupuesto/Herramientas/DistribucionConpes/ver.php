<?php headerAdmin($data); ?>
<?php require __DIR__.'/_terceros.php'; ?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '0' ?>" ref="isEditable">
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">
                <template v-if="isEditable">Puede modificar la fecha, el detalle y los ingresos (botón Guardar) o anular el documento y su comprobante (botón Anular).</template>
                <template v-else-if="objDocumento.status != 'S'">El documento está anulado: solo se puede consultar e imprimir.</template>
                <template v-else>Solo puede consultar e imprimir el documento.</template>
            </p>
            <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php ob_start(); ?>
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.previous" title="Documento anterior" @click="irA(objVecinos.previous)">&lt;</button>
                        <span class="encabezado-acto__id">N° {{ objDocumento.number }}</span>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.next" title="Documento siguiente" @click="irA(objVecinos.next)">&gt;</button>
                    </span>
                    <span class="panel-formulario__etiqueta">Vigencia {{ objDocumento.fiscal_year }}</span>
                    <span :class="['badge', objDocumento.status == 'S' ? 'badge-success' : 'badge-danger']">{{ objDocumento.status_label }}</span>
                </div>
<?php $encabezadoVer = ob_get_clean(); ?>
        <?php /* Solo esta parte se desplaza: el título y la nota quedan a la vista. */ ?>
        <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Comprobante contable</h2>
                <span class="panel-formulario__etiqueta">Tipo 24 · CAUSACION CONPES</span>
            </header>
            <div v-if="!objDocumento.entries.length" class="panel-formulario__vacio">
                <strong>Sin comprobante</strong>
                <span>El documento no tiene comprobante contable.</span>
            </div>
            <div v-else class="overflow-auto">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Cuenta</th>
                            <th>Tercero</th>
                            <th>CC</th>
                            <th>Detalle</th>
                            <th>Débito</th>
                            <th>Crédito</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(asiento, index) in objDocumento.entries" :key="index">
                            <td>{{ asiento.account }}<span class="celda-secundaria d-block">{{ asiento.name }}</span></td>
                            <td class="text-center">{{ asiento.third_party }}</td>
                            <td class="text-center">{{ asiento.cost_center }}</td>
                            <td>{{ asiento.detail }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(asiento.debit) }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(asiento.credit) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="4" class="text-right">Total:</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.debit_total) }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.credit_total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
        </div>
        </div>
    </template>
    <div v-else-if="strError" class="panel-formulario__vacio">
        <strong>{{ strError }}</strong>
        <span>
            <button v-if="objVecinos.previous" type="button" class="btn btn-primary btn-sm" @click="irA(objVecinos.previous)">Ir al documento {{ objVecinos.previous }}</button>
            <button v-if="objVecinos.next" type="button" class="btn btn-primary btn-sm" @click="irA(objVecinos.next)">Ir al documento {{ objVecinos.next }}</button>
        </span>
    </div>
<?php footerAdmin($data); ?>
