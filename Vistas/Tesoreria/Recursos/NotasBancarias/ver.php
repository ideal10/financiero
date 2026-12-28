<?php
/**
 * Recursos > Notas Bancarias > Ver: con qué se contabiliza el código, a qué
 * rubro va, desde cuándo y en cuántas notas está. Datos y métodos:
 * assets/js/Tesoreria/Recursos/codigos_notas_bancarias.js.
 *
 * @var array{codigo: string, editable: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
require __DIR__.'/_encabezado.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Así se contabiliza y se lleva al presupuesto lo que se registre con este código en Notas DB y CR Bancos.</p>
<?php if ($data['editable']) { ?>
            <span class="d-flex gap-1">
                <button type="button" class="btn btn-white text-nowrap" :disabled="isLoading" @click="cambiarEstado(objCodigo)">{{ objCodigo.active ? 'Desactivar' : 'Activar' }}</button>
                <button type="button" class="btn btn-primary text-nowrap" @click="abrirEditar(strCodigo)">Editar</button>
            </span>
<?php } ?>
        </div>
<?php require __DIR__.'/_advertencias.php'; ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <div class="pantalla-paneles">
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado"><h2>Lo que rige hoy</h2></header>
                            <p v-if="!objCodigo.settings" class="panel-formulario__vacio">Este código no tiene configuración.</p>
                            <dl v-else class="datos-rubro datos-rubro--fondo">
                                <div class="datos-rubro__completo"><dt>Concepto contable</dt><dd>{{ objCodigo.settings.concept }} - {{ objCodigo.settings.concept_name || 'ya no existe' }}</dd></div>
                                <template v-if="objCodigo.settings.account.code">
                                    <div class="datos-rubro__completo"><dt>Rubro de ingresos</dt><dd>{{ conNombre(objCodigo.settings.account) }}</dd></div>
                                    <div class="datos-rubro__completo"><dt>Fuente</dt><dd>{{ conNombre(objCodigo.settings.source) || 'Sin fuente' }}</dd></div>
                                    <div v-if="objCodigo.settings.classifier" class="datos-rubro__completo"><dt>{{ objClasificadores[objCodigo.settings.classifier] }}</dt><dd>{{ conNombre(objCodigo.settings.classifier_account) || 'Sin definir' }}</dd></div>
                                </template>
                                <div v-else class="datos-rubro__completo"><dt>Presupuesto</dt><dd>{{ objCodigo.type === 'G' ? 'No aplica: un gasto del banco solo se contabiliza' : 'No entra al presupuesto' }}</dd></div>
                                <div v-if="objCodigo.settings.concept_name && objCodigo.centers_without_account.length" class="datos-rubro__completo"><dt>Centros de costo donde no se puede usar, porque el concepto no tiene cuenta</dt><dd>{{ objCodigo.centers_without_account.map(conNombre).join(', ') }}</dd></div>
                            </dl>
                        </section>
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>Notas en las que está <span class="panel-formulario__contador">{{ totalNotas }}</span></h2>
                            </header>
                            <p v-if="!arrUsos.length" class="panel-formulario__vacio">Todavía no se ha usado.</p>
                            <div v-else class="overflow-auto">
                                <table class="table fw-normal">
                                    <thead><tr class="text-center"><th>Año</th><th>Notas activas</th><th>Valor</th></tr></thead>
                                    <tbody>
                                        <tr v-for="uso in arrUsos" :key="uso.year">
                                            <td class="text-center">{{ uso.year }}</td>
                                            <td class="text-center">{{ uso.notes }}</td>
                                            <td class="text-right text-nowrap">${{ dinero(uso.value) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                    <conceptos-contables :conceptos="conceptosElegidos" :tipos="['GB']" :programacion="objProgramacion" :consultar="consultarConcepto" @actualizar="cargar(strCodigo)"></conceptos-contables>
                </div>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Configuración por año <span class="panel-formulario__contador">{{ arrHistoria.length }}</span></h2>
                        <span class="panel-formulario__etiqueta">Cada nota usa la de su año o la anterior más cercana</span>
                    </header>
                    <p v-if="!arrHistoria.length" class="panel-formulario__vacio">No tiene ninguna.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%" class="text-nowrap">Desde</th>
                                    <th>Concepto contable</th>
                                    <th>Rubro de ingresos</th>
                                    <th>Fuente</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in arrHistoria" :key="fila.year">
                                    <td class="text-center text-nowrap">{{ fila.year }} <span v-if="fila.current" class="badge badge-success">Rige hoy</span></td>
                                    <td>{{ fila.concept }}<div class="celda-secundaria">{{ fila.concept_name || 'Ya no existe' }}</div></td>
                                    <td>{{ fila.account.code || '—' }}<div class="celda-secundaria">{{ fila.account.name }}</div></td>
                                    <td>{{ fila.source.code || '—' }}<div class="celda-secundaria">{{ fila.source.name }}</div></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
