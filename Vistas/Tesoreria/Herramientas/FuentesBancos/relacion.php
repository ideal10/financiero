<?php
/**
 * Relación fuente - banco: la lista, por fuente o por cuenta, y la ventana para
 * editar las de una. Datos y métodos:
 * assets/js/Tesoreria/Herramientas/fuentes_bancos.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Tesorería › Herramientas'] + $data);
$puedeEditar = $data['puede_agregar'] || $data['puede_quitar'];
?>
    <input type="hidden" id="permisos" data-agregar="<?= $data['puede_agregar'] ? '1' : '' ?>" data-quitar="<?= $data['puede_quitar'] ? '1' : '' ?>">
<?php if ($puedeEditar) { ?>
    <div v-if="objEditar" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ lado.otras }} de {{ titulo(objEditar) }}</h5>
                    <button type="button" aria-label="Cerrar" @click="cerrar()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <p class="m-0">{{ detalle(objEditar) }}</p>
                    <div class="form-control">
                        <label class="form-label" for="textoOpciones">Buscar</label>
                        <input type="search" id="textoOpciones" ref="buscarOpciones" v-model="strBuscarOpciones" :placeholder="lado.ayuda">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Elegidas: <strong>{{ arrElegidos.length }}</strong> · Resultados: <strong>{{ opciones.length }}</strong></span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%"></th>
                                    <th>{{ otroLado.nombre }}</th>
                                    <th style="width: 1%" title="Transferencias del año de esta fuente desde esta cuenta">Giros {{ intVigencia }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="opcion in opciones" :key="opcion.code" :class="{ 'fila-seleccionada': arrElegidos.includes(opcion.code) }">
                                    <td class="text-center"><input type="checkbox" :id="'opcion' + opcion.code" :value="opcion.code" v-model="arrElegidos" :disabled="!sePuedeMarcar(opcion)"></td>
                                    <td>
                                        <label :for="'opcion' + opcion.code" class="cursor-pointer"><span class="fw-bold">{{ titulo(opcion) }}</span> <span v-if="!opcion.active" class="badge badge-danger">{{ otroLado.inactiva }}</span></label>
                                        <div class="celda-secundaria">{{ detalle(opcion) }}</div>
                                    </td>
                                    <td class="text-center">{{ girosEntre(objEditar, opcion) || '—' }}</td>
                                </tr>
                                <tr v-if="!opciones.length">
                                    <td colspan="3" class="text-center">Nada coincide con la búsqueda.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-white" @click="cerrar()">Cancelar</button>
                    <button type="button" class="btn btn-primary" :disabled="isLoading || !isCambiado" @click="guardar()">Guardar</button>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
    <p class="nota-ayuda">Al pagar una obligación por transferencia, el egreso solo ofrece las cuentas relacionadas con sus fuentes. Si ninguna de sus fuentes tiene cuentas aquí, ofrece todas. Los pagos con cheque no se limitan.</p>
    <div class="formulario-fila">
        <div class="form-control campo-md">
            <span class="form-label">Ver</span>
            <div class="segmentado" role="radiogroup" aria-label="Ver">
                <button v-for="(lado, clave) in lados" :key="clave" type="button" role="radio" :aria-checked="String(strLado === clave)" :class="{ 'segmentado--activo': strLado === clave }" @click="elegirLado(clave)">{{ lado.boton }}</button>
            </div>
        </div>
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" v-model="strBuscar" placeholder="Código o nombre de la fuente, número de cuenta o banco">
        </div>
        <div class="form-control campo-xl">
            <span class="form-label">Estado</span>
            <div class="segmentado" role="radiogroup" aria-label="Estado">
                <button v-for="(nombre, clave) in estados" :key="clave" type="button" role="radio" :aria-checked="String(strEstado === clave)" :class="{ 'segmentado--activo': strEstado === clave }" @click="strEstado = clave">{{ nombre }} ({{ filasPorEstado[clave].length }})</button>
            </div>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">{{ lado.titulo }} <span class="panel-formulario__contador">{{ filas.length }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>{{ lado.nombre }}</th>
                    <th>{{ lado.otras }}</th>
                    <th style="width: 1%">Giros {{ intVigencia }}</th>
<?php if ($puedeEditar) { ?>
                    <th style="width: 1%"></th>
<?php } ?>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in filas" :key="fila.code"<?php if ($puedeEditar) { ?> class="cursor-pointer" title="Doble clic para editar" @dblclick="editar(fila)"<?php } ?>>
                    <td>
                        <span class="fw-bold text-nowrap">{{ titulo(fila) }}</span> <span v-if="!fila.active" class="badge badge-danger">{{ lado.inactiva }}</span>
                        <div class="celda-secundaria">{{ detalle(fila) }}</div>
                    </td>
                    <td>
                        <span v-if="!fila.relacionadas.length" class="celda-secundaria">{{ lado.vacia }}</span>
                        <div v-for="otra in fila.relacionadas" :key="otra.code"><span class="fw-bold">{{ titulo(otra) }}</span> {{ otra.name }} <span v-if="!otra.active" class="badge badge-danger">{{ otroLado.inactiva }}</span></div>
                        <div v-if="fila.isBloqueada" class="text-danger">Ninguna de sus cuentas se puede usar: hoy no se puede pagar por transferencia.</div>
                    </td>
                    <td class="text-center">{{ fila.giros || '—' }}</td>
<?php if ($puedeEditar) { ?>
                    <td><button type="button" class="btn btn-white" @click="editar(fila)">Editar</button></td>
<?php } ?>
                </tr>
                <tr v-if="!filas.length">
                    <td colspan="<?= $puedeEditar ? 4 : 3 ?>" class="text-center">{{ textoVacio }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
