<?php
/**
 * Presupuesto > CDP > Ver: el movimiento (tarjetas, si el CDP tiene
 * reversiones), sus datos a la izquierda y el resumen a la derecha; debajo,
 * los rubros, el panel para agregar uno mientras se editan (_rubro.php) y las
 * vigencias futuras, plegadas. Estilos: "Pantallas en paneles" y "Buscar y
 * ver CDP" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/Cdp/cdp_ver.js.
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$fechaCorta = "String(objGuardado.cdp.date ?? '').split('-').reverse().join('/')";
$identidad = [
    'seccion' => 'Presupuesto › Procesos',
    'listo' => 'objCdp.number',
    'numero' => ['nombre' => 'CDP', 'ir' => 'ir', 'listo' => 'intNumero', 'anterior' => 'intNumero > 1 && intNumero - 1', 'siguiente' => 'intNumero < intUltimo && intNumero + 1', 'modelo' => 'strNumero', 'alEscribir' => 'ir(Number(strNumero))'],
    'estado' => ['texto' => 'objCdp.statusName', 'clase' => "(estados[objCdp.status] ?? 'badge-warning')"],
    'datos' => ['Fecha' => $fechaCorta, 'Vigencia' => 'strVigencia', 'Valor' => "'$' + \$formatNumber(objCdp.total)"],
];
require __DIR__.'/Basico/_modales.php';
?>
    <input type="hidden" ref="vigencia" value="<?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>

    <div v-if="objCdp.number" class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">
            <template v-if="blnPuedeGuardar">Puede modificar la fecha, quién solicita, el objeto y las vigencias futuras (botón Guardar).</template>
            <template v-else>Solo puede consultar e imprimir el CDP.</template>
            <template v-if="objAnulacion && objAnulacion.posible"> También puede anularlo con el botón Anular.</template>
        </p>
        <estado-formulario v-if="blnPuedeGuardar" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>

<div class="page-scroll-body">
<div class="pantalla-paneles">
    <div v-if="arrMovimientos.length > 1" class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Movimiento del CDP">
        <button v-for="tipo in arrMovimientos" :key="tipo" type="button" role="radio" class="opciones-tarjeta__opcion" :title="'Movimiento ' + tipo"
            :class="{ 'opciones-tarjeta__opcion--activa': strMovimiento == tipo }" :aria-checked="strMovimiento == tipo" @click="elegirMovimiento(tipo)"><strong>{{ nombresMovimiento[tipo] ?? tipo }}</strong></button>
    </div>

    <div class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Datos del CDP</h2>
            </header>
            <div class="panel-formulario__rejilla">
                <elegir-fecha v-if="blnEditable" v-model="objCdp.date" campo="cdp-fecha" :minima="strFechaMinima" :maxima="strFechaMaxima"></elegir-fecha>
                <div v-else class="form-control">
                    <label class="form-label" for="cdp-fecha">Fecha<span class="text-danger">*</span></label>
                    <input id="cdp-fecha" type="date" v-model="objCdp.date" disabled>
                </div>
                <div class="form-control" :class="blnEditable ? 'campo-ancho' : 'campo-doble'">
                    <label class="form-label" for="cdp-solicita">Solicita<span class="text-danger">*</span></label>
                    <input id="cdp-solicita" type="text" v-model="objCdp.requestedBy" :disabled="!blnEditable">
                </div>
                <div class="form-control campo-ancho">
                    <label class="form-label" for="cdp-objeto">Objeto</label>
                    <textarea id="cdp-objeto" class="form-textarea" rows="4" v-model="objCdp.purpose" :disabled="!blnEditable"></textarea>
                </div>
            </div>
        </section>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Resumen</h2>
                <span v-if="objCdp.number" class="panel-formulario__etiqueta">{{ nombresMovimiento[objCdp.movementType] ?? objCdp.movementType }}</span>
            </header>
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra" :class="objCdp.movementType == '201' ? 'resumen-modificacion__cifra--completa' : 'resumen-modificacion__cifra--error'">
                    <span>{{ objCdp.movementType == '201' ? 'Valor del CDP' : 'Valor reversado' }}</span>
                    <strong :title="'$' + $formatNumber(objCdp.total)">${{ $formatNumber(objCdp.total) }}</strong>
                </div>
                <div v-if="blnEditandoRubros" class="resumen-modificacion__cifra">
                    <span>Con los cambios</span>
                    <strong :title="'$' + $formatNumber(totalRubros)">${{ $formatNumber(totalRubros) }}</strong>
                </div>
                <div v-if="arrVigenciasFuturas.length" class="resumen-modificacion__cifra">
                    <span>Vigencias futuras</span>
                    <strong :title="'$' + $formatNumber(totalVigenciasFuturas)">${{ $formatNumber(totalVigenciasFuturas) }}</strong>
                </div>
            </div>
            <dl v-if="objCdp.number" class="datos-rubro datos-rubro--fondo">
                <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                <div><dt>Origen</dt>
                    <dd v-if="objSolicitud"><a :href="objSolicitud.url" target="_blank" rel="noopener" title="Abrir la solicitud con la que se creó este CDP">Solicitud Nº {{ objSolicitud.number }} de {{ objSolicitud.fiscalYear }}</a></dd>
                    <dd v-else>CDP básico</dd>
                </div>
                <div v-if="objCdp.user"><dt>Usuario</dt><dd :title="objCdp.user">{{ objCdp.user }}</dd></div>
            </dl>
        </section>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Rubros <span class="panel-formulario__contador">{{ objCdp.lines.length + arrRubrosNuevos.length }}</span></h2>
            <button v-if="objRubros && objRubros.posible && !blnEditandoRubros" type="button" class="btn btn-primary" title="Agregar o quitar rubros, o cambiar sus valores" @click="editarRubros()">Editar rubros</button>
            <span v-else-if="blnEditandoRubros" class="panel-formulario__etiqueta">Editando rubros</span>
        </header>
        <p v-if="objRubros && !objRubros.posible" class="nota-ayuda cdp-ver__motivo">
            {{ objRubros.motivo }}
            <a v-if="objRubros.solicitud" :href="objRubros.solicitud" target="_blank" rel="noopener">Ver la solicitud</a>
        </p>
        <div v-if="!objCdp.lines.length && !arrRubrosNuevos.length" class="panel-formulario__vacio">
            <strong>{{ isLoading ? 'Cargando…' : 'El movimiento no tiene rubros' }}</strong>
        </div>
        <div v-else class="overflow-auto">
            <table class="table fw-normal cdp-tabla rp-basico__tabla">
                <thead>
                    <tr>
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th>Vig. del gasto</th>
                        <th class="text-center">Medio</th>
                        <th>CPC</th>
                        <th v-if="blnEditandoRubros" class="text-right" title="Lo que le queda al rubro presupuestal con los cambios en pantalla">Saldo disponible</th>
                        <th class="text-right">Valor</th>
                        <th v-if="blnEditandoRubros"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objCdp.lines" :key="'l' + index" :class="{ 'cdp-ver__fila--quitada': blnEditandoRubros && linea.quitada }">
                        <td>
                            <div class="fw-bold text-nowrap">{{ linea.account }}</div>
                            <div class="celda-secundaria">{{ linea.accountName }}</div>
                            <div v-if="linea.project" class="celda-secundaria">Proyecto {{ linea.project }}<template v-if="linea.projectName"> - {{ linea.projectName }}</template></div>
                            <div v-if="linea.program" class="celda-secundaria">Programático {{ linea.program }}<template v-if="linea.programName"> - {{ linea.programName }}</template></div>
                        </td>
                        <td>{{ linea.source }}<div class="celda-secundaria">{{ linea.sourceName }}</div></td>
                        <td>{{ linea.budgetSection }}<div class="celda-secundaria">{{ linea.budgetSectionName }}</div></td>
                        <td>{{ linea.expenseValidity }}<div class="celda-secundaria">{{ linea.expenseValidityName }}</div></td>
                        <td class="text-center">{{ linea.paymentMethod }}</td>
                        <td><template v-if="linea.cpc">{{ linea.cpc }}<div class="celda-secundaria">{{ linea.cpcName }}</div></template><span v-else class="celda-secundaria">No lleva</span></td>
                        <td v-if="blnEditandoRubros" class="text-right text-nowrap" :class="{ 'text-danger fw-bold': !linea.quitada && excedeSaldo(index) }">
                            <span v-if="!linea.quitada">${{ $formatNumber(saldoRestante(index)) }}</span>
                        </td>
                        <td class="text-right text-nowrap">
                            <label v-if="blnEditandoRubros && !linea.quitada" class="campo-moneda">
                                <span>$</span>
                                <input type="text" :value="conMiles(linea.nuevoValor)" inputmode="decimal" :aria-label="'Valor de ' + linea.account" @input="escribirMonto($event, linea, 'nuevoValor')" @change="validarValorRubro(index)">
                            </label>
                            <span v-else>${{ $formatNumber(linea.value) }}</span>
                        </td>
                        <td v-if="blnEditandoRubros" class="text-center">
                            <button v-if="!linea.quitada" type="button" class="btn btn-sm btn-danger" title="Quitar el rubro" @click="linea.quitada = true">Quitar</button>
                            <button v-else type="button" class="btn btn-sm btn-white text-nowrap" title="Conservar el rubro" @click="linea.quitada = false">Deshacer</button>
                        </td>
                    </tr>
                    <tr v-for="(linea, index) in arrRubrosNuevos" :key="'n' + index" class="cdp-ver__fila--nueva">
                        <td>
                            <div class="fw-bold text-nowrap">{{ linea.account }} <span class="badge badge-success">Nuevo</span></div>
                            <div class="celda-secundaria">{{ linea.names.cuenta }}</div>
                            <div v-if="linea.project" class="celda-secundaria">Proyecto {{ linea.project }} - {{ linea.names.proyecto }}</div>
                            <div v-if="linea.program" class="celda-secundaria">Programático {{ linea.program }} - {{ linea.names.programatico }}</div>
                        </td>
                        <td>{{ linea.source }}<div class="celda-secundaria">{{ linea.names.fuente }}</div></td>
                        <td>{{ linea.budget_section }}<div class="celda-secundaria">{{ linea.names.budget_section }}</div></td>
                        <td>{{ linea.names.expense_validity }}</td>
                        <td class="text-center">{{ linea.payment_method }}</td>
                        <td><template v-if="linea.cpc">{{ linea.cpc }}</template><span v-else class="celda-secundaria">No lleva</span></td>
                        <td></td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" title="Quitar el rubro nuevo" @click="arrRubrosNuevos.splice(index, 1)">Quitar</button></td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td :colspan="blnEditandoRubros ? 7 : 6" class="text-right">{{ blnEditandoRubros ? 'Total con los cambios' : 'Total' }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(blnEditandoRubros ? totalRubros : objCdp.total) }}</td>
                        <td v-if="blnEditandoRubros"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div v-if="blnEditandoRubros" class="panel-formulario__pie">
            <span class="celda-secundaria">Los cambios se aplican al guardar los rubros.</span>
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-white" @click="cancelarRubros()">Cancelar</button>
                <button type="button" class="btn btn-primary" @click="guardarRubros()">Guardar rubros</button>
            </div>
        </div>
    </section>

    <div v-if="blnEditandoRubros" class="cdp-ver__agregar">
<?php require __DIR__.'/_rubro.php'; ?>
    </div>

    <section v-if="objCdp.number" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Vigencias futuras <span class="panel-formulario__contador">{{ arrVigenciasFuturas.length }}</span></h2>
            <span v-if="strNumeroAcuerdo" class="panel-formulario__etiqueta">Acuerdo {{ strNumeroAcuerdo }}</span>
        </header>
        <div v-show="blnMostrarFormularioVigencia" class="cdp-ver__vigencias">
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="cdp-acuerdo">Número del acuerdo</label>
                    <input id="cdp-acuerdo" type="text" v-model="strNumeroAcuerdo" maxlength="30" :disabled="!blnEditable">
                </div>
                <div class="form-control campo-doble">
                    <label class="form-label" for="cdp-acuerdo-objeto">Objeto del acuerdo</label>
                    <input id="cdp-acuerdo-objeto" type="text" v-model="strObjetoAcuerdo" maxlength="500" :disabled="!blnEditable">
                </div>
            </div>
            <template v-if="blnEditable">
                <p class="panel-formulario__paso panel-formulario__paso--simple">Agregar una vigencia</p>
                <div class="panel-formulario__rejilla">
                    <div class="form-control">
                        <label class="form-label" for="futura-vigencia">Vigencia<span class="text-danger">*</span></label>
                        <input id="futura-vigencia" type="text" v-model="objVigenciaFutura.year" maxlength="4" inputmode="numeric" placeholder="Año">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="futura-sector">Sector<span class="text-danger">*</span></label>
                        <input id="futura-sector" type="text" v-model="objVigenciaFutura.sector" maxlength="100">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="futura-fuente">Fuente<span class="text-danger">*</span></label>
                        <input id="futura-fuente" type="text" v-model="objVigenciaFutura.source" maxlength="100">
                    </div>
                    <div class="form-control campo-doble">
                        <label class="form-label" for="futura-proyecto">Proyecto<span class="text-danger">*</span></label>
                        <input id="futura-proyecto" type="text" v-model="objVigenciaFutura.project" maxlength="500">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="futura-valor">Valor<span class="text-danger">*</span></label>
                        <div class="campo-con-boton">
                            <input id="futura-valor" type="text" class="text-right" v-model="objVigenciaFutura.value" inputmode="decimal" placeholder="0.00" @input="objVigenciaFutura.value = soloDecimal(objVigenciaFutura.value)" @keyup.enter="agregarVigenciaFutura()">
                            <button type="button" class="btn btn-primary" @click="agregarVigenciaFutura()">Agregar</button>
                        </div>
                    </div>
                </div>
            </template>
            <div v-if="!arrVigenciasFuturas.length" class="panel-formulario__vacio"><strong>El CDP no tiene vigencias futuras</strong></div>
            <div v-else class="overflow-auto">
                <table class="table fw-normal cdp-tabla">
                    <thead>
                        <tr>
                            <th class="text-center">Vigencia</th>
                            <th>Sector</th>
                            <th>Fuente</th>
                            <th>Proyecto</th>
                            <th class="text-right">Valor</th>
                            <th v-if="blnEditable"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(linea, index) in arrVigenciasFuturas" :key="index">
                            <td class="text-center">{{ linea.year }}</td>
                            <td>{{ linea.sector }}</td>
                            <td>{{ linea.source }}</td>
                            <td>{{ linea.project }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                            <td v-if="blnEditable" class="text-center"><button type="button" class="btn btn-sm btn-danger" title="Quitar la vigencia futura" @click="eliminarVigenciaFutura(index)">Eliminar</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <button type="button" class="panel-formulario__plegar cdp-ver__plegar" :aria-expanded="blnMostrarFormularioVigencia ? 'true' : 'false'" @click="blnMostrarFormularioVigencia = !blnMostrarFormularioVigencia">
            {{ blnMostrarFormularioVigencia ? 'Ocultar vigencias futuras' : (blnEditable ? 'Ver o agregar vigencias futuras' : 'Ver vigencias futuras') }}
            <svg class="panel-formulario__flecha" :class="{ 'panel-formulario__flecha--abierta': blnMostrarFormularioVigencia }" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </button>
    </section>
</div>
</div>
<?php footerAdmin($data); ?>
