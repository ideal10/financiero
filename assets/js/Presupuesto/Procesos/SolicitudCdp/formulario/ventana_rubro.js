/**
 * <ventana-rubro v-model :formulario :indice>: adds a budget line, or
 * completes or corrects the one at `indice` (-1 for a new one), whose budget
 * line does not change: its account, its classifiers and its value do. Either
 * way it can be split into parts, one line for each account and CPC.
 */
import { alert, formatMoney, round2, sumOf, toast } from "../../../../stylebook/index.js";
import { FUNCIONAMIENTO, INVERSION, MIXTO, TIPOS_PRESUPUESTO, api } from "../solicitud.js";
import { BuscadorRubros, rubroDe } from "./buscador_rubros.js";
import { disponibleDe, esDeInversion, estaIncompleta, lineaDesdeRubro, mismaLinea, restanteDelCertificado } from "./linea.js";
import { PartesRubro } from "./partes_rubro.js";

const COLUMNAS = [{ key: "code", label: "Código", fit: true }, { key: "name", label: "Nombre" }];
const COLUMNAS_DETALLE = [...COLUMNAS, { key: "group", label: "Grupo" }, { key: "sector", label: "Sector" }];
export const VentanaRubro = {
    components: { BuscadorRubros, PartesRubro },
    props: { modelValue: { type: Boolean, required: true }, formulario: { type: Object, required: true }, indice: { type: Number, default: -1 } },
    emits: ["update:modelValue", "update:indice"],
    data: () => ({ tipoLinea: FUNCIONAMIENTO, rubro: null, linea: null, partes: [], cuentas: [], cpcs: [], error: "", turno: 0, COLUMNAS }),
    computed: {
        /** Which line is open, -1 for a new one; null while closed. */
        abierta() {
            return this.modelValue ? this.indice : null;
        },
        isNuevo() {
            return this.indice < 0;
        },
        esMixta() {
            return this.formulario.datos.budget_type === MIXTO;
        },
        tipo() {
            return this.esMixta ? this.tipoLinea : this.formulario.datos.budget_type;
        },
        /** What the line can be: in a mixed request one of two; in the others, the type of the request. */
        tipos() {
            return TIPOS_PRESUPUESTO.filter(({ value }) => (this.esMixta ? [FUNCIONAMIENTO, INVERSION].includes(value) : value === this.tipo));
        },
        /** What the open line is checked against: the other lines and the parts already split. */
        otras() {
            return [...this.formulario.lineas.filter((_, indice) => indice !== this.indice), ...this.partes];
        },
        /** What the line being edited was worth; null for a new one. */
        valorGuardado() {
            return this.isNuevo ? null : Number(this.formulario.lineas[this.indice]?.value ?? 0);
        },
        /** What is left to split of it. */
        porRepartir() {
            return Math.max(0, round2((this.valorGuardado ?? 0) - sumOf(this.partes)));
        },
        /** A line of expenses whose account takes no CPC cannot be split. */
        puedeRepartir() {
            return this.linea !== null && (esDeInversion(this.linea) || this.cpcs.length > 0);
        },
        /** With parts, the line that is open is not another one until it has a value or all its codes. */
        isSinEmpezar() {
            return this.partes.length > 0 && !this.linea.value && (this.linea.account === "" || this.linea.cpc === "");
        },
        disponible() {
            return disponibleDe(this.linea, this.rubro.saldo, this.otras, this.formulario.certificados);
        },
        certificado() {
            return this.formulario.certificadoDe(this.linea);
        },
        titulo() {
            if (this.isNuevo) {
                return "Agregar rubro";
            }
            const guardada = this.formulario.lineas[this.indice];
            return guardada && estaIncompleta(guardada) ? "Completar el rubro" : "Editar el rubro";
        },
        datosRubro() {
            const { linea } = this;
            return [
                { label: "Fuente", value: `${linea.source} - ${linea.names.source}` },
                { label: "Dependencia", value: `${linea.budget_section} - ${linea.names.budgetSection}` },
                { label: "Vig. del gasto", value: `${linea.expense_validity} - ${linea.names.expenseValidity}` },
                { label: "Medio", value: linea.payment_method },
                { label: "Saldo disponible", value: this.disponible, format: "money", accent: true },
                ...(esDeInversion(linea) ? [{ label: "Indicador", value: `${linea.program} - ${linea.names.program}${linea.goal ? ` · Meta ${linea.goal}` : ""}`, wide: true }] : []),
            ];
        },
        /** The codes the line needs besides its budget line, each with the list it is chosen from. */
        clasificadores() {
            const { detalles_sectoriales, sectoriales_gasto, politicas_publicas } = this.formulario.catalogos;
            const cpc = this.cpcs.length ? [{ campo: "cpc", nombre: "cpc", label: "CPC", isAncho: true, lista: this.cpcs }] : [];
            return !esDeInversion(this.linea) ? cpc : [
                { campo: "account", nombre: "account", label: "Cuenta CCPET", isAncho: true, lista: this.cuentas },
                ...cpc,
                { campo: "sectoral_detail", label: "Detalle sectorial", lista: detalles_sectoriales, columnas: COLUMNAS_DETALLE },
                { campo: "sectoral_expense", label: "Sectorial de gasto", lista: sectoriales_gasto },
                { campo: "public_policy", label: "Política pública", lista: politicas_publicas },
            ];
        },
        /** In a department, health and education need the sectoral detail. */
        exigeDetalle() {
            const { order, entityType } = this.formulario.catalogos.entidad;
            return esDeInversion(this.linea) && ["19", "22"].includes(this.formulario.datos.sector) && order === "Dptal" && entityType === "EG";
        },
    },
    watch: {
        abierta: "abrir",
    },
    methods: {
        cerrar() {
            this.$emit("update:modelValue", false);
        },
        vaciar() {
            Object.assign(this, { rubro: null, linea: null, partes: [], cpcs: [], error: "" });
        },
        async abrir() {
            const turno = ++this.turno;
            this.vaciar();
            if (this.abierta === null || this.isNuevo) {
                return;
            }
            const linea = this.formulario.lineas[this.indice];
            const { rubro, error } = await rubroDe(this.formulario, linea).then((encontrado) => ({ rubro: encontrado }), (fallo) => ({ error: fallo.message }));
            if (turno !== this.turno) {
                return; // It was closed, or another one was opened, while waiting.
            }
            if (error) {
                this.cerrar();
                alert({ title: "No se puede abrir el rubro", message: error, tone: "warning" });
                return;
            }
            this.poner(rubro, { ...linea, names: { ...linea.names } });
        },
        cambiarTipo(tipo) {
            if (tipo !== this.tipoLinea) {
                this.vaciar();
                this.tipoLinea = tipo;
            }
        },
        elegirRubro(rubro) {
            const linea = lineaDesdeRubro(rubro);
            const { certificados } = this.formulario;
            // If one of the certificates of the request has it, it comes from it while it has some left.
            linea.certificate = certificados.find(({ id }) => restanteDelCertificado({ ...linea, certificate: id }, this.formulario.lineas, certificados) > 0)?.id ?? 0;
            this.poner(rubro, linea);
        },
        poner(rubro, linea) {
            Object.assign(this, { rubro, linea, partes: [], cpcs: [], error: "", tipoLinea: esDeInversion(linea) ? INVERSION : FUNCIONAMIENTO });
            if (esDeInversion(linea)) {
                this.formulario.ponerSector(rubro.sector, rubro.nombre_sector);
                this.leerCuentas();
            }
            this.leerCpcs();
        },
        /** The investment accounts, read the first time they are needed. */
        async leerCuentas() {
            if (!this.cuentas.length) {
                const respuesta = await api.post("cuentas", { line_type: INVERSION, expense_type: "" }, { quiet: true });
                this.cuentas = respuesta.data ?? [];
                this.error = respuesta.status ? "" : respuesta.msg;
            }
        },
        /** The CPC codes of the account, none if it takes none. */
        async leerCpcs() {
            const { linea } = this;
            const cuenta = linea.account;
            const respuesta = cuenta ? await api.post("cpc", { account: cuenta }, { quiet: true }) : {};
            if (this.linea === linea && linea.account === cuenta) {
                this.cpcs = respuesta.data ?? [];
            }
        },
        elegido({ campo, nombre, lista }) {
            const codigo = String(this.linea[campo]);
            return codigo === "" ? null : lista.find(({ code }) => String(code) === codigo) ?? { code: codigo, name: this.linea.names[nombre] ?? "" };
        },
        elegir({ campo, nombre }, fila) {
            this.linea[campo] = String(fila.code);
            if (nombre) {
                this.linea.names[nombre] = fila.name;
            }
            if (campo === "account") {
                this.linea.cpc = this.linea.names.cpc = "";
                this.cpcs = [];
                this.leerCpcs();
            }
        },
        /** Why the line cannot be added yet, with the rules of the server; "" if it can. */
        problema(linea) {
            const isSalud = this.formulario.datos.sector === "19";
            const pista = this.partes.length && linea.value > 0 ? ` Escójalo para los ${formatMoney(linea.value)} que faltan, o borre ese valor para dejar solo lo repartido.` : "";
            const reglas = [
                [linea.account === "", `Falta la cuenta CCPET.${pista}`],
                [this.cpcs.length > 0 && linea.cpc === "", `Falta el CPC.${pista}`],
                [this.exigeDetalle && linea.sectoral_detail === "0", "El detalle sectorial debe ser distinto de 0."],
                [this.exigeDetalle && isSalud && linea.sectoral_expense === "0", "El sectorial de gasto debe ser distinto de 0."],
                [!(linea.value > 0), "Falta el valor."],
                [this.otras.some((otra) => mismaLinea(otra, linea)), "Este rubro ya está en la solicitud con los mismos códigos."],
                [linea.value > this.disponible, `El valor no puede ser mayor al disponible: quedan ${formatMoney(this.disponible)}${linea.certificate ? ", entre el saldo del rubro y lo que le falta por solicitar al certificado" : ""}.`],
            ];
            return reglas.find(([falla]) => falla)?.[1] ?? "";
        },
        /** The open line if nothing is wrong with it; null, with the reason in sight, if something is. */
        revisada() {
            const linea = { ...this.linea, names: { ...this.linea.names }, value: round2(this.linea.value) };
            this.error = this.problema(linea);
            return this.error ? null : linea;
        },
        /** Keeps the open line as a part and leaves the window ready for the next: the same account with another CPC, or another account. */
        otraParte() {
            const parte = this.revisada();
            if (!parte) {
                return;
            }
            this.partes.push(parte);
            this.linea.cpc = this.linea.names.cpc = "";
            if (!this.cpcs.length) {
                this.linea.account = this.linea.names.account = "";
            }
            this.linea.value = this.porRepartir || null;
        },
        quitarParte(indice) {
            this.partes.splice(indice, 1);
            if (!this.isNuevo) {
                this.linea.value = this.porRepartir || null;
            }
        },
        /** Takes to the request the parts and the open line, if it was started. */
        aplicar() {
            const ultima = this.isSinEmpezar ? null : this.revisada();
            if (!ultima && !this.isSinEmpezar) {
                return;
            }
            const nuevas = [...this.partes, ...(ultima ? [ultima] : [])];
            if (this.isNuevo) {
                this.formulario.lineas.push(...nuevas);
                this.vaciar();
                toast.success(nuevas.length === 1 ? "Rubro agregado. Puede agregar otro." : `Rubro agregado en ${nuevas.length} partes. Puede agregar otro.`);
                return;
            }
            this.formulario.lineas.splice(this.indice, 1, ...nuevas);
            this.seguir();
        },
        /** After completing one it goes on with the next that lacks something. */
        seguir() {
            const siguiente = this.formulario.lineas.findIndex(estaIncompleta);
            if (siguiente < 0) {
                this.cerrar();
            } else {
                this.$emit("update:indice", siguiente);
            }
        },
    },
    template: `
        <ui-modal :model-value="modelValue" size="xl" :title="titulo" @update:model-value="cerrar">
            <template v-if="isNuevo">
                <ui-step-title :number="1" title="Tipo de gasto" />
                <ui-segmented aria-label="Tipo de gasto" :disabled="partes.length > 0" :model-value="tipo" :options="tipos" :hint="esMixta ? '' : 'Es el de la solicitud' + (formulario.datos.expense_type ? ', con las cuentas ' + formulario.datos.expense_type : '') + '.'" @update:model-value="cambiarTipo" />
                <ui-step-title :number="2" title="Rubro" />
                <buscador-rubros :disabled="partes.length > 0" :formulario="formulario" :tipo="tipo" :model-value="rubro" @update:model-value="elegirRubro" />
            </template>
            <ui-spinner v-else-if="!rubro" />
            <template v-if="linea">
                <ui-step-title v-if="isNuevo" :number="3" title="Clasificadores y valor" />
                <div v-else><strong>{{ rubro.rubro }}</strong> {{ rubro.nombre }}</div>
                <ui-details :items="datosRubro" />
                <span v-if="certificado" class="ui-secondary">Sale del certificado de proyecto {{ certificado.number }}. El disponible es lo menor entre el saldo del rubro y lo que le falta por solicitar al certificado.</span>
                <partes-rubro v-if="partes.length" :partes="partes" :de="valorGuardado" @quitar="quitarParte" />
                <ui-form-grid>
                    <ui-lookup v-for="clasificador in clasificadores" :key="clasificador.campo" required :class="clasificador.isAncho ? 'ui-span-full' : ''" :label="clasificador.label" :columns="clasificador.columnas ?? COLUMNAS" :items="clasificador.lista"
                        :model-value="elegido(clasificador)" @update:model-value="elegir(clasificador, $event)" />
                    <ui-money-input v-model="linea.value" label="Valor" required :hint="'No puede pasar del saldo disponible del rubro.' + (puedeRepartir ? ' Para repartirlo, escriba el valor de esta cuenta y CPC y agregue otra.' : '')" @keydown.enter.prevent="aplicar" />
                </ui-form-grid>
            </template>
            <ui-alert v-if="error" tone="danger">{{ error }}</ui-alert>
            <template #footer>
                <ui-button label="Cerrar" @click="cerrar" />
                <ui-button v-if="isNuevo && linea" label="Quitar" title="Descartar el rubro elegido" @click="vaciar" />
                <ui-button v-if="puedeRepartir" icon="add" :label="rubro.program ? 'Agregar otra cuenta o CPC' : 'Agregar otro CPC'" title="Guarda esta parte y deja escoger otra, con su propio valor" @click="otraParte" />
                <ui-button variant="primary" :disabled="!linea" :label="isNuevo ? 'Agregar a la lista' : 'Aplicar al rubro'" @click="aplicar" />
            </template>
        </ui-modal>`,
};
