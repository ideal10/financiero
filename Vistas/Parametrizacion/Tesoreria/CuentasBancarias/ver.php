<?php
/**
 * Parametrización > Tesorería > Cuentas Bancarias > Ver: la cuenta, lo que ha
 * movido cada año y lo que depende de ella. Datos y métodos:
 * assets/js/Parametrizacion/Tesoreria/cuentas_bancarias.js.
 *
 * @var array{codigo: string, editable: bool, eliminable: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
require __DIR__.'/_encabezado.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">El saldo es el de contabilidad, el mismo que revisan los pagos antes de guardar.</p>
            <span class="d-flex gap-1">
<?php if ($data['eliminable']) { ?>
                <button v-if="objGuardada.deletable" type="button" class="btn btn-danger text-nowrap" title="Nunca se ha usado: se puede eliminar" :disabled="isLoading" @click="eliminar()">Eliminar</button>
<?php } ?>
<?php if ($data['editable']) { ?>
                <button type="button" class="btn btn-white text-nowrap" :disabled="isLoading" @click="cambiarEstado(objGuardada)">{{ objGuardada.active ? 'Desactivar' : 'Activar' }}</button>
                <button type="button" class="btn btn-primary text-nowrap" @click="abrirEditar(strCodigo)">Editar</button>
<?php } ?>
            </span>
        </div>
<?php require dirname(__DIR__).'/_advertencias.php'; ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Lo que forma el saldo, por año</h2>
                            <span class="panel-formulario__etiqueta">Como en el Balance de prueba</span>
                        </header>
                        <p v-if="!arrMovimientos.length" class="panel-formulario__vacio">Todavía no tiene movimientos contables.</p>
                        <div v-else class="overflow-auto">
                            <table class="table fw-normal">
                                <thead><tr class="text-center"><th>Año</th><th>Comprobantes</th><th>Entró</th><th>Salió</th></tr></thead>
                                <tbody>
                                    <tr v-for="fila in arrMovimientos" :key="fila.year">
                                        <td class="text-center">{{ fila.year }}</td>
                                        <td class="text-center">{{ fila.vouchers }}</td>
                                        <td class="text-right text-nowrap">{{ pesos(fila.debit) }}</td>
                                        <td class="text-right text-nowrap">{{ pesos(fila.credit) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <div class="pantalla-paneles">
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado"><h2>Datos</h2></header>
                            <dl class="datos-rubro datos-rubro--fondo">
                                <div class="datos-rubro__completo"><dt>Banco</dt><dd>{{ objGuardada.bank }} - {{ objGuardada.bank_name || 'No existe' }}</dd></div>
                                <div class="datos-rubro__completo"><dt>Cuenta contable</dt><dd>{{ objGuardada.code }} - {{ objGuardada.name || 'No está en el plan de cuentas' }}</dd></div>
                                <div><dt>Chequeras</dt><dd>{{ objGuardada.checkbooks || 'No tiene' }}</dd></div>
                            </dl>
                        </section>
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>Fuentes que se giran desde ella <span class="panel-formulario__contador">{{ arrFuentes.length }}</span></h2>
                            </header>
                            <p v-if="!arrFuentes.length" class="panel-formulario__vacio">No está en Relación fuente - banco.</p>
                            <div v-else class="overflow-auto">
                                <table class="table fw-normal">
                                    <tbody>
                                        <tr v-for="fuente in arrFuentes" :key="fuente.code"><td>{{ fuente.code }}<div class="celda-secundaria">{{ fuente.name || 'Ya no está en el catálogo' }}</div></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
