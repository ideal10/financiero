<?php
/**
 * Presupuesto > Constitución cierre presupuestal > Cuentas por pagar o
 * Reservas de apropiación: los saldos de los RP a 31 de diciembre, los que se
 * eligen y el acto que los constituye. Estilos: "Pantallas en paneles",
 * "Buscar y ver CDP" y "Constitución del cierre" de css/style.css; datos y
 * métodos: assets/js/Presupuesto/Procesos/ConstitucionCierre/constitucion_crear.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
$reservas = (bool) $data['reservas'];
$e = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
<div class="pantalla-paneles">
    <input type="hidden" ref="ruta" value="<?= $e($data['ruta']) ?>">
    <input type="hidden" ref="tipo" value="<?= $reservas ? 'R' : 'C' ?>">
    <p class="nota-ayuda"><?= $e($data['fundamento']) ?> Constituirlas aquí guarda el acta: no adiciona el presupuesto de la vigencia siguiente ni hace comprobantes contables.</p>
    <p v-if="objPlazo && !objPlazo.abierto" class="nota-ayuda nota-ayuda--alerta">La vigencia {{ strVigencia }} no ha terminado: estos saldos son una proyección y todavía pueden cambiar. Se constituyen desde el {{ fecha(objPlazo.corte) }}.</p>
    <p v-if="strAviso" class="nota-ayuda nota-ayuda--alerta">{{ strAviso }}</p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Saldos al cierre</h2>
            <span class="d-flex align-items-center gap-2">
                <label class="form-label m-0" for="cierre-vigencia">Vigencia</label>
                <select id="cierre-vigencia" v-model="strVigencia" class="pasos-proceso__vigencia" @change="cargar()" :disabled="blnCargando">
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                </select>
            </span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Por constituir</span>
                <strong>${{ formato(suma(arrLineas)) }}</strong>
                <span>{{ arrLineas.length }} registros</span>
            </div>
            <div class="resumen-modificacion__cifra resumen-modificacion__cifra--completa">
                <span>Elegido</span>
                <strong>${{ formato(numElegido) }}</strong>
                <span>{{ arrElegidas.length }} registros</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Ya constituido</span>
                <strong>${{ formato(objConstituidas.valor) }}</strong>
                <span>{{ objConstituidas.cantidad }} registros</span>
            </div>
            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': arrFenecen.length }">
                <span>Fenece</span>
                <strong>${{ formato(suma(arrFenecen)) }}</strong>
                <span>{{ arrFenecen.length }} registros que ya eran rezago</span>
            </div>
        </div>
        <?php if ($reservas) { ?>
        <div v-if="arrLimites.length" class="cierre-limites">
            <div v-for="limite in arrLimites" :key="limite.nombre" class="cierre-limites__fila" :class="{ 'cierre-limites__fila--supera': limite.supera }">
                <span>{{ limite.nombre }}: elegido <strong>{{ limite.porcentaje }} %</strong> de la apropiación definitiva (${{ formato(limite.base) }})</span>
                <span>{{ limite.supera ? 'Supera el' : 'Dentro del' }} {{ limite.tope }} %</span>
            </div>
            <span class="celda-secundaria">Referencia: con reservas mayores, el Decreto 111 de 1996 (art. 78) reduce el presupuesto de la Nación en el exceso. Para la entidad, revise su estatuto de presupuesto.</span>
        </div>
        <?php } ?>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Registros <span class="panel-formulario__contador">{{ arrVisibles.length }}</span></h2>
            <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                <button v-for="vista in arrVistas" :key="vista.codigo" type="button" role="radio" :aria-checked="strVista == vista.codigo"
                    :class="{ 'segmentado--activo': strVista == vista.codigo }" @click="strVista = vista.codigo">{{ vista.nombre }}</button>
            </div>
        </header>
        <p v-if="strVista == 'fenecen'" class="nota-ayuda">Son saldos de reservas o cuentas por pagar de un año anterior (vigencia del gasto 2, 3, 5 o 6). Expiran el 31 de diciembre y no se constituyen otra vez (Decreto 1068 de 2015, arts. 2.8.1.7.3.2 y 2.8.1.7.3.3). Si la obligación subsiste, se paga como pasivo exigible de vigencias expiradas.</p>
        <div class="panel-formulario__rejilla cierre-filtros">
            <div class="form-control">
                <label class="form-label" for="cierre-buscar">Buscar</label>
                <input id="cierre-buscar" type="search" v-model="strBuscar" placeholder="RP, tercero, contrato, objeto o rubro">
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-clase">Clase de gasto</label>
                <select id="cierre-clase" v-model="strClase">
                    <option value="">Todas</option>
                    <option v-for="clase in opciones('clase')" :key="clase" :value="clase">{{ clase }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-fuente">Fuente</label>
                <select id="cierre-fuente" v-model="strFuente">
                    <option value="">Todas</option>
                    <option v-for="fuente in opciones('fuente')" :key="fuente" :value="fuente">{{ fuente }}</option>
                </select>
            </div>
        </div>
        <?php if ($reservas) { ?>
        <div v-if="strVista != 'fenecen'" class="cierre-justificar">
            <div class="form-control">
                <label class="form-label" for="cierre-justificacion">Justificación para las elegidas que no la tienen</label>
                <input id="cierre-justificacion" type="text" v-model="strJustificacion" maxlength="500" placeholder="El hecho excepcional que impidió recibir el bien o servicio antes del 31 de diciembre">
            </div>
            <button type="button" class="btn btn-white" :disabled="strJustificacion.trim().length < 10 || !arrSinJustificar.length" @click="aplicarJustificacion()">Aplicar a {{ arrSinJustificar.length }}</button>
        </div>
        <?php } ?>
        <div v-if="!arrVisibles.length" class="panel-formulario__vacio">
            <strong>{{ blnCargando ? 'Leyendo los saldos…' : 'No hay registros' }}</strong>
            <span v-if="!blnCargando">Ningún saldo de {{ strVigencia }} coincide con lo que se muestra.</span>
        </div>
        <div v-else class="cdp-buscar__contenedor">
            <table class="table table-hover fw-normal cdp-tabla">
                <thead>
                    <tr>
                        <th v-if="strVista != 'fenecen'" class="text-center"><input type="checkbox" aria-label="Elegir todos los que se muestran" title="Elegir todos los que se muestran" :checked="blnTodas" @change="elegirTodas($event.target.checked)"></th>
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
                    <tr v-for="linea in arrPagina" :key="linea.llave">
                        <td v-if="strVista != 'fenecen'" class="text-center"><input type="checkbox" v-model="linea.elegida" :aria-label="'Elegir el RP ' + linea.rp"></td>
                        <td class="text-center text-nowrap"><a :href="enlaceRp(linea)" target="_blank" rel="noopener" class="fw-bold">{{ linea.rp }}</a><div class="celda-secundaria">{{ linea.fecha }}</div></td>
                        <td class="cdp-buscar__objeto">{{ linea.tercero || linea.documento }}<div class="celda-secundaria" :title="linea.objeto">{{ linea.contrato ? 'Contrato ' + linea.contrato + '. ' : '' }}{{ recortar(linea.objeto) }}</div></td>
                        <td class="cierre-tabla__rubro">{{ linea.rubro }}<div class="celda-secundaria">{{ linea.descripcion }}</div><div v-if="linea.cpc" class="celda-secundaria">CPC {{ linea.cpc }}</div></td>
                        <td class="text-right text-nowrap">${{ formato(blnReservas ? linea.compromiso : linea.obligacion) }}</td>
                        <td class="text-right text-nowrap">${{ formato(blnReservas ? linea.obligacion : linea.pago) }}</td>
                        <td class="text-right text-nowrap fw-bold">${{ formato(linea.valor) }}</td>
                        <?php if ($reservas) { ?>
                        <td class="cierre-tabla__justificacion"><textarea v-if="linea.elegida" v-model="linea.justificacion" rows="2" maxlength="500" :aria-label="'Justificación del RP ' + linea.rp" :class="{ 'cierre-tabla__falta': linea.justificacion.trim().length < 10 }"></textarea></td>
                        <?php } else { ?>
                        <td>{{ linea.soporte || 'Sin documento pendiente' }}<div v-if="linea.anticipo"><span class="badge badge-warning">Anticipo</span></div></td>
                        <?php } ?>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="intPaginas > 1" class="panel-formulario__pie">
            <span class="celda-secundaria">Página {{ intPagina }} de {{ intPaginas }}</span>
            <ul class="list-pagination p-0">
                <li v-show="intPagina > 1" title="Página anterior" @click="intPagina--">&lt;</li>
                <li v-show="intPagina < intPaginas" title="Página siguiente" @click="intPagina++">&gt;</li>
            </ul>
        </div>
    </section>

    <section v-if="objPlazo && objPlazo.abierto && blnPuedeGuardar" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Acto que las constituye</h2>
            <span class="panel-formulario__etiqueta">Plazo: {{ fecha(objPlazo.limite) }} · Fenecen: {{ fecha(objPlazo.fenece) }}</span>
        </header>
        <div class="panel-formulario__rejilla">
            <div class="form-control">
                <label class="form-label" for="cierre-tipo-acto">Tipo de acto<span class="text-danger">*</span></label>
                <select id="cierre-tipo-acto" v-model="objActo.tipo_acto">
                    <option v-for="tipo in arrTiposActo" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-numero">Número<span class="text-danger">*</span></label>
                <input id="cierre-numero" type="text" v-model="objActo.numero_acto" maxlength="50">
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-fecha">Fecha<span class="text-danger">*</span></label>
                <input id="cierre-fecha" type="date" v-model="objActo.fecha" :min="objPlazo.corte" :max="strFechaMaxima">
            </div>
            <div class="form-control campo-ancho">
                <label class="form-label" for="cierre-concepto">Concepto<span class="text-danger">*</span></label>
                <textarea id="cierre-concepto" class="form-textarea" rows="2" v-model="objActo.concepto" maxlength="1000"></textarea>
            </div>
            <div v-if="blnExtemporanea" class="form-control campo-ancho">
                <label class="form-label" for="cierre-motivo">Motivo de constituirlas después del {{ fecha(objPlazo.limite) }}<span class="text-danger">*</span></label>
                <textarea id="cierre-motivo" class="form-textarea" rows="2" v-model="objActo.motivo_extemporanea" maxlength="500"></textarea>
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-ordenador">Ordenador del gasto<span class="text-danger">*</span></label>
                <input id="cierre-ordenador" type="text" v-model="objActo.ordenador" maxlength="150" placeholder="Nombre completo">
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-ordenador-cargo">Cargo<span class="text-danger">*</span></label>
                <input id="cierre-ordenador-cargo" type="text" v-model="objActo.ordenador_cargo" maxlength="150">
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-responsable"><?= $reservas ? 'Jefe de presupuesto' : 'Tesorero(a)' ?><span class="text-danger">*</span></label>
                <input id="cierre-responsable" type="text" v-model="objActo.responsable" maxlength="150" placeholder="Nombre completo">
            </div>
            <div class="form-control">
                <label class="form-label" for="cierre-responsable-cargo">Cargo<span class="text-danger">*</span></label>
                <input id="cierre-responsable-cargo" type="text" v-model="objActo.responsable_cargo" maxlength="150">
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
