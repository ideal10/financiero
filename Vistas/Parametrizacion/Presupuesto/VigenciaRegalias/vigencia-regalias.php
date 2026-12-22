<?php
/**
 * Parametrización > Presupuesto > Vigencia Regalias: a la izquierda se crea un
 * bienio; a la derecha están los registrados, y ahí se activa otro. Sin
 * permiso de crear queda solo la lista. Datos y métodos:
 * assets/js/Parametrizacion/Presupuesto/vigencia_regalias.js.
 */
headerAdmin($data);
$crear = $data['crear'];
?>
    <p class="nota-ayuda"><?= $crear ? 'El presupuesto de regalías va por bienios que empiezan en año impar. La vigencia que se crea queda activa y las demás, inactivas.' : 'Solo hay una vigencia de regalías activa.' ?></p>
    <div class="page-scroll-body"><div class="pantalla-paneles">
        <div class="paneles-formulario<?= $crear ? '' : ' paneles-formulario--uno' ?>">
<?php if ($crear) { ?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Nueva vigencia</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control">
                        <label class="form-label" for="inicial">Año inicial<span class="text-danger">*</span></label>
                        <input type="number" id="inicial" class="text-center" v-model="strInicial" min="2013" max="2099" step="2" @input="strError = ''" @keyup.enter="save()">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="final">Año final</label>
                        <input type="text" id="final" class="text-center" :value="strFinal" disabled>
                    </div>
                </div>
                <span v-if="strError" class="text-danger" role="alert">{{ strError }}</span>
                <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar vigencia</button>
            </section>
<?php } ?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Vigencias registradas <span class="panel-formulario__contador">{{ arrVigencias.length }}</span></h2>
                    <span v-if="strActiva" class="panel-formulario__etiqueta">Activa: {{ strActiva }}</span>
                </header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Vigencia</th>
                                <th style="width: 1%">Estado</th>
<?php if ($data['activar']) { ?>
                                <th style="width: 1%">Opciones</th>
<?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="vigencia in arrVigencias" :key="nombre(vigencia)">
                                <td class="text-center">{{ nombre(vigencia) }}</td>
                                <td class="text-center"><span class="badge" :class="vigencia.activa ? 'badge-success' : 'badge-danger'">{{ vigencia.activa ? 'Activa' : 'Inactiva' }}</span></td>
<?php if ($data['activar']) { ?>
                                <td class="text-center"><button v-if="!vigencia.activa" type="button" class="btn btn-primary btn-sm" :disabled="isLoading" @click="activar(vigencia)">Activar</button></td>
<?php } ?>
                            </tr>
                            <tr v-if="arrVigencias.length === 0">
                                <td colspan="<?= $data['activar'] ? 3 : 2 ?>" class="text-center">{{ isCargado ? 'No hay vigencias registradas.' : 'Cargando…' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div></div>
<?php footerAdmin($data); ?>
