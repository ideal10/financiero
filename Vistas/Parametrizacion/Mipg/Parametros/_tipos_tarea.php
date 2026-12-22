                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Tipo de tarea</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="tipo-nombre">Nombre<span class="text-danger">*</span></label>
                            <input id="tipo-nombre" type="text" v-model="objForm.nombre" maxlength="100">
                        </div>
                        <div class="form-control">
                            <span class="form-label">Estado</span>
                            <div class="segmentado" role="radiogroup" aria-label="Estado">
                                <button type="button" role="radio" :aria-checked="objForm.activo === 1" :class="{ 'segmentado--activo': objForm.activo === 1 }" @click="objForm.activo = 1">Activo</button>
                                <button type="button" role="radio" :aria-checked="objForm.activo === 0" :class="{ 'segmentado--activo': objForm.activo === 0 }" @click="objForm.activo = 0">Inactivo</button>
                            </div>
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="tipo-descripcion">Descripción<span class="text-danger">*</span></label>
                            <input id="tipo-descripcion" type="text" v-model="objForm.descripcion" maxlength="100">
                        </div>
                    </div>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Respuesta</h2></header>
                    <p class="nota-ayuda">Al asignar una tarea de este tipo, la fecha límite se sugiere con estos días. Los hábiles solo saltan sábados y domingos.</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <span class="form-label">Pide respuesta</span>
                            <div class="segmentado" role="radiogroup" aria-label="Pide respuesta">
                                <button type="button" role="radio" :aria-checked="objForm.responde === 1" :class="{ 'segmentado--activo': objForm.responde === 1 }" @click="objForm.responde = 1">Sí</button>
                                <button type="button" role="radio" :aria-checked="objForm.responde === 0" :class="{ 'segmentado--activo': objForm.responde === 0 }" @click="objForm.responde = 0">No</button>
                            </div>
                        </div>
                        <div v-if="objForm.responde === 1" class="form-control">
                            <span class="form-label">Días<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Cómo se cuentan los días">
                                <button v-for="(nombre, codigo) in objOpciones.tipos_dias" :key="codigo" type="button" role="radio" :aria-checked="objForm.tipo_dias === codigo"
                                    :class="{ 'segmentado--activo': objForm.tipo_dias === codigo }" @click="objForm.tipo_dias = codigo">{{ nombre }}</button>
                            </div>
                        </div>
                        <div v-if="objForm.responde === 1 && objForm.tipo_dias !== 'N'" class="form-control">
                            <label class="form-label" for="tipo-dias">Tiempo para responder<span class="text-danger">*</span></label>
                            <input id="tipo-dias" type="number" min="1" max="3650" v-model="objForm.dias">
                        </div>
                        <div class="form-control">
                            <span class="form-label">Pide archivo adjunto</span>
                            <div class="segmentado" role="radiogroup" aria-label="Pide archivo adjunto">
                                <button type="button" role="radio" :aria-checked="objForm.adjunto === 1" :class="{ 'segmentado--activo': objForm.adjunto === 1 }" @click="objForm.adjunto = 1">Sí</button>
                                <button type="button" role="radio" :aria-checked="objForm.adjunto === 0" :class="{ 'segmentado--activo': objForm.adjunto === 0 }" @click="objForm.adjunto = 0">No</button>
                            </div>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="tipo-clase">Clase de PQRSDF</label>
                            <select id="tipo-clase" v-model="objForm.clase">
                                <option v-for="(nombre, codigo) in objOpciones.clases" :key="codigo" :value="codigo">{{ nombre }}</option>
                            </select>
                        </div>
                    </div>
                </section>
