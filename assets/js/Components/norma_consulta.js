/**
 * El botón "Norma" que va junto a un parámetro o un cálculo y abre una ventana
 * con el porqué, el artículo que lo dice y el enlace a la página oficial. Los
 * textos vienen de Modules\GestionHumana\Norma\NormaRepository::catalogo(); aquí no
 * se escribe ninguno. Va junto a la etiqueta, no dentro de ella: un clic en la
 * etiqueta lleva al campo.
 *
 *     <div class="d-flex justify-between align-items-start">
 *         <label class="form-label" for="uvt">UVT</label>
 *         <norma-consulta :norma="objOpciones.normas?.uvt" :vigencia="objForm.vigencia"></norma-consulta>
 *     </div>
 *
 * Con vigencia muestra las normas de ese año y las que rigen siempre; si es de
 * las que cambian cada año y falta la de ese, lo dice. Sin norma no se ve nada.
 */
export const NormaConsulta = {
    props: {
        /** Un concepto de NormaRepository::catalogo(), o nada mientras carga. */
        norma: { type: Object, default: null },
        vigencia: { type: [Number, String], default: "" },
        etiqueta: { type: String, default: "Norma" },
    },
    data: () => ({ isAbierta: false }),
    computed: {
        arrCitas() {
            return this.norma.citas.filter((cita) => cita.vigencia === null || String(cita.vigencia) === String(this.vigencia));
        },
        isSinNormaDelAnio() {
            return this.norma.cambia_cada_anio && !this.arrCitas.some((cita) => cita.vigencia !== null);
        },
    },
    methods: {
        abrir() {
            this.isAbierta = true;
            this.$nextTick(() => this.$refs.cerrar?.focus());
        },
        cerrar() {
            this.isAbierta = false;
            this.$refs.boton.focus();
        },
    },
    template: `
<span v-if="norma">
    <button ref="boton" type="button" class="btn btn-sm btn-white" aria-haspopup="dialog" :aria-label="etiqueta + ': ' + norma.titulo" :title="'Por qué: ' + norma.titulo" @click="abrir()">{{ etiqueta }}</button>
    <Teleport to="body">
        <div v-if="isAbierta" class="modal" style="display: flex;" role="dialog" aria-modal="true" :aria-label="norma.titulo" @click.self="cerrar()" @keydown.esc="cerrar()">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ norma.titulo }}</h5>
                        <button ref="cerrar" type="button" class="btn btn-close" aria-label="Cerrar" @click="cerrar()"><div></div><div></div></button>
                    </div>
                    <div class="modal-body">
                        <p class="nota-ayuda">{{ norma.porque }}</p>
                        <ul v-if="arrCitas.length" class="lista-rubros">
                            <li v-for="cita in arrCitas" :key="cita.id">
                                <div class="lista-rubros__cuerpo">
                                    <strong>{{ cita.norma }}</strong>
                                    <div class="lista-rubros__datos"><span>{{ cita.articulo }}</span><span v-if="cita.vigencia">Vigencia {{ cita.vigencia }}</span></div>
                                    <div>{{ cita.dice }}</div>
                                </div>
                                <a class="btn btn-sm btn-primary text-nowrap" :href="cita.enlace" target="_blank" rel="noopener noreferrer" :aria-label="'Leer ' + cita.norma + ' en la página oficial'" title="Abre la página oficial en otra pestaña">Leer la norma</a>
                            </li>
                        </ul>
                        <p v-if="isSinNormaDelAnio" class="panel-formulario__vacio">La norma de {{ vigencia || 'esta vigencia' }} todavía no está cargada.</p>
                        <p v-else-if="!arrCitas.length" class="panel-formulario__vacio">Todavía no hay normas cargadas para este concepto.</p>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</span>`,
};
