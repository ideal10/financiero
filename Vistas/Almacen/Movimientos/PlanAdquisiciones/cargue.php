<?php
/**
 * Plan anual de adquisiciones > Cargue masivo. Primero se elige el archivo;
 * al leerlo, sus líneas se revisan y corrigen en la tabla antes de guardar.
 * Datos y métodos: assets/js/Almacen/Movimientos/cargue_paa.js. Estilos:
 * "Pantallas en paneles" y "Cargue masivo del PAA" de css/style.css.
 */
headerAdmin($data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p v-if="!arrLineas.length" class="nota-ayuda nota-ayuda--en-linea">Suba el plan en Excel. Antes de guardar podrá revisar cada línea y corregir los errores en esta pantalla.</p>
        <p v-else class="nota-ayuda nota-ayuda--en-linea">Corrija las líneas incorrectas en la tabla o exclúyalas. Nada queda guardado hasta que presione Guardar.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>

    <template v-if="!arrLineas.length">
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Archivo del plan</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="cargue-vigencia">Vigencia<span class="text-danger">*</span></label>
                            <select id="cargue-vigencia" v-model="strVigencia">
                                <option value="" disabled>Seleccione</option>
                                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="cargue-fecha">Fecha de creación<span class="text-danger">*</span></label>
                            <input id="cargue-fecha" type="date" v-model="strFecha">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="cargue-archivo">Archivo de Excel<span class="text-danger">*</span></label>
                            <input id="cargue-archivo" type="file" accept=".xls,.xlsx" @change="elegirArchivo($event)">
                        </div>
                    </div>
                    <footer class="panel-formulario__pie">
                        <span class="celda-secundaria">Se aceptan archivos .xls y .xlsx</span>
                        <button type="button" class="btn btn-primary" :disabled="isLoading" @click="leer()">Revisar archivo</button>
                    </footer>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Plantillas</h2></header>
                    <p class="celda-secundaria m-0">Las dos tienen las mismas columnas en el mismo orden. También puede subir el archivo original de Colombia Compra Eficiente.</p>
                    <div class="cargue-paa__plantillas">
                        <a class="btn btn-primary" :href="urlPlantilla('oficial')">Formato oficial</a>
                        <a class="btn btn-primary" :href="urlPlantilla('sistema')">Plantilla del sistema</a>
                    </div>
                    <p class="celda-secundaria m-0"><strong>Formato oficial:</strong> información de la entidad, adquisiciones planeadas y necesidades adicionales. Solo se cargan las adquisiciones planeadas.</p>
                    <p class="celda-secundaria m-0"><strong>Plantilla del sistema:</strong> solo las adquisiciones planeadas.</p>
                </section>
            </div>
        </div>
    </div>
    </template>

    <template v-else>
    <p v-if="intNecesidades" class="nota-ayuda">El archivo trae {{ intNecesidades }} {{ intNecesidades === 1 ? 'necesidad adicional' : 'necesidades adicionales' }} (sección C) que no se cargarán: solo se cargan las adquisiciones planeadas.</p>
    <div class="cargue-paa__resumen">
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="tablist" aria-label="Líneas que se muestran">
            <button v-for="panel in paneles" :key="panel.id" type="button" role="tab" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strPanel === panel.id }"
                :aria-selected="strPanel === panel.id" @click="strPanel = panel.id"><strong>{{ panel.total }}</strong><span>{{ panel.nombre }}</span></button>
        </div>
        <div class="resumen-modificacion cargue-paa__cifras">
            <div class="resumen-modificacion__cifra"><span>Vigencia</span><strong>{{ strVigencia }}</strong></div>
            <div class="resumen-modificacion__cifra"><span>Total de las filas</span><strong>{{ $formatNumber(sumaFilas) }}</strong></div>
            <div class="resumen-modificacion__cifra"><span>Por cargar</span><strong>{{ $formatNumber(sumaCargar) }}</strong></div>
        </div>
    </div>
    <div class="formulario-fila">
        <div class="form-control campo-xl">
            <input type="search" v-model="strBuscar" aria-label="Buscar en las líneas" placeholder="Buscar por fila, código, descripción o responsable">
        </div>
        <div class="campo-accion"><button type="button" class="btn btn-white" @click="otroArchivo()">Cambiar archivo</button></div>
    </div>
    <div class="table-responsive">
        <table class="table fw-normal cargue-paa__tabla">
            <thead>
                <tr>
                    <th>Fila</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                    <th>Códigos UNSPSC</th>
                    <th>Descripción</th>
                    <th>Inicio</th>
                    <th>Duración</th>
                    <th>Modalidad</th>
                    <th>Fuente</th>
                    <th class="text-right">Valor total</th>
                    <th class="text-right">Valor vigencia</th>
                    <th>Vigencias futuras</th>
                    <th>Responsable</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="linea in lineasVisibles" :key="linea.row" :class="{ 'cargue-paa__excluida': linea.excluded }">
                    <td class="text-center">{{ linea.row }}</td>
                    <td class="text-center">
                        <span v-if="linea.excluded" class="badge badge-warning">Excluida</span>
                        <span v-else-if="tieneErrores(linea)" class="badge badge-danger">Incorrecta</span>
                        <span v-else class="badge badge-success">Correcta</span>
                        <div v-if="linea.existing_number" class="celda-secundaria">Ya existe: PAA {{ linea.existing_number }}</div>
                        <div v-if="linea.warning" class="celda-secundaria">{{ linea.warning }}</div>
                    </td>
                    <td class="cargue-paa__opciones">
                        <div class="d-flex justify-center">
                            <app-button v-if="linea.excluded" btn="incluir" title="Incluir la fila en el cargue" aria-label="Incluir la fila en el cargue" @click="cambiarExclusion(linea)"></app-button>
                            <template v-else>
                                <app-button btn="editar" :title="linea.editing ? 'Terminar de editar la fila' : 'Editar la fila'" :aria-label="linea.editing ? 'Terminar de editar la fila' : 'Editar la fila'" :aria-pressed="linea.editing" @click="linea.editing = !linea.editing"></app-button>
                                <app-button btn="excluir" title="Excluir la fila del cargue" aria-label="Excluir la fila del cargue" @click="cambiarExclusion(linea)"></app-button>
                            </template>
                        </div>
                    </td>
                    <td :class="claseCelda(linea, 'codes')">
                        <textarea v-if="editable(linea, 'codes')" rows="3" v-model="linea.codes" aria-label="Códigos UNSPSC" @change="revisar([linea])"></textarea>
                        <template v-else>{{ linea.codes }}</template>
                        <div v-if="error(linea, 'codes')" class="cargue-paa__error">{{ error(linea, 'codes') }}</div>
                    </td>
                    <td :class="claseCelda(linea, 'description')" class="cargue-paa__descripcion">
                        <textarea v-if="editable(linea, 'description')" rows="3" maxlength="800" v-model="linea.description" aria-label="Descripción" @change="revisar([linea])"></textarea>
                        <template v-else>{{ linea.description }}</template>
                        <div v-if="error(linea, 'description')" class="cargue-paa__error">{{ error(linea, 'description') }}</div>
                    </td>
                    <td :class="claseCelda(linea, 'month')">
                        <select v-if="editable(linea, 'month')" v-model="linea.month" aria-label="Mes de inicio" @change="elegirEquivalente(linea, 'month')">
                            <option value="" disabled>Seleccione</option>
                            <option v-for="(mes, index) in arrMeses" :key="mes" :value="String(index + 1)">{{ mes }}</option>
                        </select>
                        <template v-else>{{ arrMeses[linea.month - 1] }}</template>
                        <div v-if="error(linea, 'month')" class="cargue-paa__error">{{ error(linea, 'month') }}</div>
                    </td>
                    <td :class="claseCelda(linea, 'duration')">
                        <div v-if="editable(linea, 'duration')" class="cargue-paa__duracion">
                            <label>Meses<input type="number" min="0" max="999" v-model="linea.months" @change="revisar([linea])"></label>
                            <label>Días<input type="number" min="0" max="999" v-model="linea.days" @change="revisar([linea])"></label>
                        </div>
                        <template v-else>{{ duracion(linea) }}</template>
                        <div v-if="error(linea, 'duration')" class="cargue-paa__error">{{ error(linea, 'duration') }}</div>
                    </td>
                    <td :class="claseCelda(linea, 'method')">
                        <select v-if="editable(linea, 'method')" v-model="linea.method" aria-label="Modalidad de selección" @change="elegirEquivalente(linea, 'method')">
                            <option value="" disabled>Seleccione</option>
                            <option v-for="modalidad in arrModalidades" :key="modalidad.code" :value="modalidad.code">{{ modalidad.label }}</option>
                        </select>
                        <template v-else>{{ nombre(arrModalidades, linea.method) }}</template>
                        <div v-if="error(linea, 'method')" class="cargue-paa__error">{{ error(linea, 'method') }}</div>
                    </td>
                    <td :class="claseCelda(linea, 'source')">
                        <select v-if="editable(linea, 'source')" v-model="linea.source" aria-label="Fuente de los recursos" @change="elegirEquivalente(linea, 'source')">
                            <option value="" disabled>Seleccione</option>
                            <option v-for="fuente in arrFuentes" :key="fuente.code" :value="fuente.code">{{ fuente.label }}</option>
                        </select>
                        <template v-else>{{ nombre(arrFuentes, linea.source) }}</template>
                        <div v-if="error(linea, 'source')" class="cargue-paa__error">{{ error(linea, 'source') }}</div>
                    </td>
                    <td class="text-right" :class="claseCelda(linea, 'total')">
                        <input v-if="editable(linea, 'total') || error(linea, 'current_year')" type="text" inputmode="decimal" class="text-right" :value="conMiles(linea.total)" aria-label="Valor total estimado" @input="escribirValor(linea, 'total', $event)" @blur="revisar([linea])">
                        <span v-else class="text-nowrap">{{ $formatNumber(linea.total) }}</span>
                        <div v-if="error(linea, 'total')" class="cargue-paa__error">{{ error(linea, 'total') }}</div>
                    </td>
                    <td class="text-right" :class="claseCelda(linea, 'current_year')">
                        <input v-if="editable(linea, 'current_year')" type="text" inputmode="decimal" class="text-right" :value="conMiles(linea.current_year)" aria-label="Valor estimado en la vigencia" @input="escribirValor(linea, 'current_year', $event)" @blur="revisar([linea])">
                        <span v-else class="text-nowrap">{{ $formatNumber(linea.current_year) }}</span>
                        <div v-if="error(linea, 'current_year')" class="cargue-paa__error">{{ error(linea, 'current_year') }}</div>
                    </td>
                    <td :class="claseCelda(linea, 'future')">
                        <template v-if="editable(linea, 'future')">
                            <select v-model="linea.future_years" aria-label="¿Requiere vigencias futuras?" @change="revisar([linea])">
                                <option value="" disabled>¿Requiere?</option>
                                <option value="No">No</option>
                                <option value="Si">Sí</option>
                            </select>
                            <select v-model="linea.future_status" aria-label="Estado de las vigencias futuras" @change="revisar([linea])">
                                <option value="" disabled>Estado</option>
                                <option v-for="estado in arrEstados" :key="estado" :value="estado">{{ estado }}</option>
                            </select>
                        </template>
                        <template v-else>{{ linea.future_years === 'Si' ? 'Sí' : 'No' }}<div class="celda-secundaria">{{ linea.future_status }}</div></template>
                        <div v-if="error(linea, 'future')" class="cargue-paa__error">{{ error(linea, 'future') }}</div>
                    </td>
                    <td :class="claseCelda(linea, 'responsible')">
                        <textarea v-if="editable(linea, 'responsible')" rows="3" maxlength="255" v-model="linea.responsible" aria-label="Responsable" @change="revisar([linea])"></textarea>
                        <template v-else>{{ linea.responsible }}</template>
                        <div v-if="error(linea, 'responsible')" class="cargue-paa__error">{{ error(linea, 'responsible') }}</div>
                    </td>
                </tr>
                <tr v-if="!lineasVisibles.length"><td colspan="13" class="text-center">{{ strPanel === 'incorrectas' && !strBuscar ? 'No quedan líneas por corregir.' : 'Ninguna línea para mostrar.' }}</td></tr>
            </tbody>
        </table>
    </div>
    </template>
<?php footerAdmin($data); ?>
