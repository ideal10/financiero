<?php
/**
 * Presupuesto > Constitución cierre presupuestal > Buscar, para las cuentas
 * por pagar y las reservas de apropiación. Datos y métodos:
 * assets/js/Presupuesto/Procesos/ConstitucionCierre/constitucion_buscar.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
?>
<div class="pantalla-paneles">
    <input type="hidden" ref="ruta" value="<?= htmlspecialchars($data['ruta'], ENT_QUOTES, 'UTF-8') ?>">
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla cierre-filtros">
            <div class="form-control">
                <label class="form-label" for="cierre-texto">Buscar</label>
                <input id="cierre-texto" type="search" v-model="strTexto" placeholder="Número del acto, concepto, RP o tercero" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-vigencia">Vigencia que se cierra</label>
                <select id="cierre-vigencia" v-model="strVigencia" @change="buscar()">
                    <option value="">Todas</option>
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-estado">Estado</label>
                <select id="cierre-estado" v-model="strEstado" @change="buscar()">
                    <option value="">Todos</option>
                    <option value="S">Activa</option>
                    <option value="N">Anulada</option>
                </select>
            </div>
        </div>
    </section>
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Constituciones <span class="panel-formulario__contador">{{ arrResultados.length }}</span></h2>
        </header>
        <div v-if="!arrResultados.length" class="panel-formulario__vacio">
            <strong>{{ blnCargando ? 'Buscando…' : 'No se encontraron constituciones' }}</strong>
            <span v-if="!blnCargando">Cambie los filtros o cree una con el botón Nuevo.</span>
        </div>
        <div v-else class="cdp-buscar__contenedor">
            <table class="table table-hover fw-normal cdp-tabla">
                <thead>
                    <tr>
                        <th class="text-center">Vigencia</th>
                        <th class="text-center">Número</th>
                        <th>Acto administrativo</th>
                        <th>Concepto</th>
                        <th class="text-right">Valor</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="fila in arrResultados" :key="fila.id" :class="{ 'cdp-buscar__fila--anulada': fila.anulada }" title="Doble clic para verla" @dblclick="ver(fila)">
                        <td class="text-center">{{ fila.vigencia }}</td>
                        <td class="text-center"><a :href="enlace(fila)" class="fw-bold">{{ fila.consecutivo }}</a></td>
                        <td class="text-nowrap">{{ fila.acto }}</td>
                        <td class="cdp-buscar__objeto">{{ fila.concepto }}</td>
                        <td class="text-right text-nowrap">${{ formato(fila.valor) }}</td>
                        <td class="text-center"><span :class="['badge', fila.anulada ? 'badge-danger' : 'badge-success']">{{ fila.anulada ? 'Anulada' : 'Activa' }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
