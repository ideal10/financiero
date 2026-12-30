import { NormaConsulta } from "../../../Components/norma_consulta.js";

const RUTA = "/gestion-humana/procesos/contratos/certificado-laboral/";

/**
 * La pestaña Certificado laboral de un contrato: lo que va a decir, lo que se escoge al
 * expedirlo y los ya expedidos. El texto lo arma el servidor con lo guardado en el contrato
 * (Modules\GestionHumana\Certificado\CertificadoLaboral).
 */
export const CertificadoLaboral = {
    components: { "norma-consulta": NormaConsulta },
    props: { contrato: { type: Number, required: true } },
    data: () => ({ isCargando: true, isGuardando: false, objDatos: {}, isConSalario: false, strDirigidoA: "", strFunciones: "" }),
    computed: {
        arrParrafos() {
            return (this.isConSalario ? this.objDatos.con_salario : this.objDatos.sin_salario) ?? [];
        },
    },
    mounted() {
        this.cargar();
    },
    methods: {
        async leer(peticion) {
            try {
                return await (await peticion).json();
            } catch {
                return { status: false, msg: "No se pudo cargar la información. Inténtelo de nuevo." };
            }
        },
        /** También la llama la pestaña al abrirse: el contrato pudo cambiar. */
        async cargar() {
            this.objDatos = await this.leer(fetch(base_url + RUTA + "datos/" + this.contrato));
            this.isCargando = false;
            this.strFunciones ||= this.objDatos.funciones ?? "";
        },
        async expedir() {
            const formData = new FormData();
            formData.append("contrato", this.contrato);
            formData.append("con_salario", this.isConSalario ? 1 : 0);
            formData.append("dirigido_a", this.strDirigidoA);
            formData.append("funciones", this.strFunciones);
            this.isGuardando = true;
            const objData = await this.leer(fetch(base_url + RUTA + "expedir", { method: "POST", body: formData }));
            this.isGuardando = false;
            if (!objData.status) {
                Swal.fire("Atención", objData.msg, "warning");
                return;
            }
            await this.cargar();
            // El navegador puede impedir abrir otra pestaña después de esperar: el PDF queda en la lista.
            window.open(this.pdf(objData.numero), "_blank");
        },
        pdf: (numero) => base_url + RUTA + "pdf/" + numero,
    },
    template: `
<div class="p-1">
    <p v-if="isCargando" class="panel-formulario__vacio">Cargando…</p>
    <template v-else>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': !objDatos.status }" role="status">{{ objDatos.status ? 'Sale con lo que está guardado en el contrato.' : objDatos.msg }}</p>
            <norma-consulta v-for="(norma, clave) in objDatos.normas" :key="clave" :norma="norma"></norma-consulta>
        </div>
        <template v-if="objDatos.status">
            <h2 class="titulos m-0">El certificado dirá</h2>
            <div class="p-1 mb-3"><p v-for="(texto, i) in arrParrafos" :key="i" class="mb-1">{{ texto }}</p></div>
            <template v-if="objDatos.puede_expedir">
                <div class="d-flex">
                    <div class="form-control w-50">
                        <label class="form-label" for="certificado_dirigido">Dirigido a:</label>
                        <input type="text" id="certificado_dirigido" v-model="strDirigidoA" maxlength="200">
                        <span class="celda-secundaria">Opcional: un banco, otra entidad.</span>
                    </div>
                    <div class="form-control w-50">
                        <label class="form-label">Incluir el salario:</label>
                        <label for="certificado_salario" class="form-switch"><input type="checkbox" id="certificado_salario" v-model="isConSalario"><span></span></label>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label" for="certificado_funciones">Funciones, una por renglón:</label>
                    <textarea id="certificado_funciones" v-model="strFunciones" rows="6" maxlength="6000"></textarea>
                    <span class="celda-secundaria">Son obligatorias solo si es para acreditar experiencia. Quedan para el próximo certificado de este cargo.</span>
                </div>
                <div class="d-flex p-1"><button type="button" class="btn btn-primary" :disabled="isGuardando" @click="expedir()">{{ isGuardando ? 'Expidiendo…' : 'Expedir certificado' }}</button></div>
            </template>
        </template>
        <template v-if="objDatos.expedidos?.length">
            <h2 class="titulos m-0">Certificados expedidos</h2>
            <div class="overflow-auto">
                <table class="table fw-normal">
                    <thead><tr class="text-center"><th>Número</th><th>Fecha</th><th>Cargo</th><th>Dirigido a</th><th>Salario</th><th>Funciones</th><th>PDF</th></tr></thead>
                    <tbody>
                        <tr v-for="certificado in objDatos.expedidos" :key="certificado.numero">
                            <td class="text-center">{{ certificado.numero }}</td>
                            <td class="text-center">{{ certificado.fecha }}</td>
                            <td>{{ certificado.cargo }}</td>
                            <td>{{ certificado.dirigido_a }}</td>
                            <td class="text-center">{{ certificado.con_salario ? 'Sí' : 'No' }}</td>
                            <td class="text-center">{{ certificado.con_funciones ? 'Sí' : 'No' }}</td>
                            <td class="text-center"><a class="btn btn-sm btn-primary" :href="pdf(certificado.numero)" target="_blank" :aria-label="'Ver el certificado ' + certificado.numero">Ver PDF</a></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </template>
</div>`,
};
