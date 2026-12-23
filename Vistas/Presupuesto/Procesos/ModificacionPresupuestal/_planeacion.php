<?php
/**
 * El acto administrativo de Planeación de la modificación, que comparten
 * Crear y Ver: escogerlo, cambiarlo o quitarlo (con el acto activo), ver si ya quedó enlazado y traer a la lista los
 * rubros suyos que falten. Si Planeación cambió sus rubros después de
 * enlazarlo y el acto no está finalizado, avisa qué cambió y deja traerlo.
 * Se muestra siempre que hay un acto, aunque Planeación no tenga ninguno
 * para enlazar. Los datos y métodos vienen de modificacionMixin
 * (assets/js/Presupuesto/Procesos/ModificacionPresupuestal/modificacion_presupuestal_comun.js).
 */
?>
    <section v-if="objActo" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Acto administrativo de Planeación</h2>
            <span v-if="cambiosPlaneacion.length || objRevisionPlaneacion.problema" class="badge badge-danger">{{ objRevisionPlaneacion.problema ? 'Revisar' : 'Planeación cambió' }}</span>
            <span v-else-if="intActoPlaneacion !== intActoPlaneacionGuardado" class="badge badge-warning">Por guardar</span>
            <span v-else-if="intActoPlaneacion" class="badge badge-success">Enlazado</span>
            <span v-else class="panel-formulario__contador">Sin enlazar</span>
        </header>
        <dl v-if="soloLectura" class="datos-rubro">
            <div class="campo-ancho"><dt>Acto</dt><dd>{{ nombreActoPlaneacion }}</dd></div>
        </dl>
        <template v-else>
            <div class="panel-formulario__rejilla">
                <div class="form-control campo-ancho">
                    <label class="form-label" for="acto-planeacion">Acto de Planeación</label>
                    <select id="acto-planeacion" v-model.number="intActoPlaneacion" @change="elegirActoPlaneacion()" :disabled="blnTrayendoPlaneacion || !intActoPlaneacionGuardado && !arrActosPlaneacion.length">
                        <option :value="0">{{ arrActosPlaneacion.length ? 'Ninguno' : 'No hay actos de Planeación disponibles' }}</option>
                        <option v-for="acto in arrActosPlaneacion" :key="acto.id" :value="acto.id">{{ acto.nombre }} ({{ acto.nombre_estado.toLowerCase() }})</option>
                        <option v-if="intActoPlaneacion && !arrActosPlaneacion.some((a) => a.id === intActoPlaneacion)" :value="intActoPlaneacion">{{ nombreActoPlaneacion }}</option>
                    </select>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <p class="nota-ayuda nota-ayuda--en-linea">{{ blnTrayendoPlaneacion ? 'Trayendo los rubros de Planeación…' : ayudaPlaneacion }}</p>
                <button v-if="faltantesPlaneacion.length && !blnTrayendoPlaneacion && !cambiosPlaneacion.length" type="button" class="btn btn-primary" @click="agregarFaltantes()">Agregar a la lista</button>
            </div>
        </template>
        <p v-if="objRevisionPlaneacion.problema" class="nota-ayuda nota-ayuda--alerta">El acto de Planeación enlazado {{ objRevisionPlaneacion.problema }}. Los rubros de esta modificación no cambian; revise con Planeación si siguen siendo válidos.</p>
        <template v-if="cambiosPlaneacion.length">
            <p class="nota-ayuda nota-ayuda--alerta">
                <template v-if="objRevisionPlaneacion.desde">Planeación modificó este acto después de la última revisión en Presupuesto ({{ objRevisionPlaneacion.desde }}).</template>
                <template v-else>Los rubros de esta modificación no coinciden con los que tiene hoy Planeación.</template>
                <template v-if="!soloLectura"> Puede traer estos cambios a la lista o dejarla como está; en los dos casos, use después Guardar.</template>
            </p>
            <div class="overflow-auto">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th style="width: 1%;">Cambio</th>
                            <th>Rubro</th>
                            <th style="width: 1%;">{{ strTipo == 3 ? 'Lado' : 'Tipo' }}</th>
                            <th class="text-nowrap" style="width: 1%;">En esta modificación</th>
                            <th class="text-nowrap" style="width: 1%;">En Planeación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in cambiosPlaneacion" :key="item.cambio + llave(item.linea)">
                            <td class="text-center text-nowrap"><span class="badge" :class="{ nuevo: 'badge-success', valor: 'badge-warning', quitado: 'badge-danger' }[item.cambio]">{{ { nuevo: 'Agregado', valor: 'Otro valor', quitado: 'Quitado' }[item.cambio] }}</span></td>
                            <td><div class="fw-bold">{{ item.linea.rubro }}</div><div class="celda-secundaria">{{ item.linea.nombre_rubro }}</div></td>
                            <td class="text-center">{{ tiposLinea[item.linea.tipo] ?? item.linea.tipo }}</td>
                            <td class="text-right text-nowrap">{{ item.cambio == 'nuevo' ? '—' : '$' + $formatNumber(item.valor_actual) }}</td>
                            <td class="text-right text-nowrap">{{ item.cambio == 'quitado' ? '—' : '$' + $formatNumber(item.valor_planeacion) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="!soloLectura" class="panel-formulario__pie d-flex gap-2">
                <button type="button" class="btn btn-primary" @click="actualizarConPlaneacion()">Actualizar con Planeación</button>
                <button type="button" class="btn btn-warning" @click="strRevisionPlaneacion = 'descartada'">Dejar como está</button>
            </div>
        </template>
        <div v-else-if="strRevisionPlaneacion" class="d-flex align-items-center gap-2">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ strRevisionPlaneacion == 'actualizada' ? 'Los cambios de Planeación ya están en la lista. Revise los totales y guarde.' : 'La lista queda como está. Al guardar, el aviso no vuelve a salir hasta que Planeación haga otro cambio.' }}</p>
            <button v-if="strRevisionPlaneacion == 'descartada'" type="button" class="btn btn-primary" @click="strRevisionPlaneacion = ''">Ver los cambios</button>
        </div>
    </section>
