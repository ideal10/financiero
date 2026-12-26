/**
 * Presupuesto > Herramientas > Clasificadores presupuestales > Clasificadores
 * de ingresos y de gastos: Buscar (utils/buscador.js), Crear y Ver, que edita y
 * anula. Los datos vienen de ClasificadoresController, que dice de cuál de los
 * dos se trata en el campo oculto `clasificador` (ver
 * docs/es/presupuesto/clasificadores-ingresos.md y clasificadores-gastos.md).
 *
 * Un rubro se identifica por `codigo`, con todas sus partes; `visible` es como
 * se muestra según la configuración de rubros, y puede repetirse. Los
 * clasificadores más viejos guardan códigos sin dependencia, vigencia ni medio
 * (completo = false), que cubren todos los rubros que empiezan así; uno de
 * inversión sin meta cubre los que la tienen. `cubierto_por` trae esos códigos.
 */
import Button from "../../Components/button.js";
import { buscador } from "../../utils/buscador.js";
import { EstadoFormulario, huella, permitirSalida, protegerSalida } from "../../utils/cambios_sin_guardar.js";

const CREAR = 1;
const VER = 2;
/** {tipo, ejecucion, rubros, reportes}: ver ClasificadoresController::textos(). */
const CLASIFICADOR = JSON.parse(document.getElementById("clasificador").value);
/** Las clases de rubros de gastos, por el comienzo de la cuenta; la inversión va por programático. */
const CLASES = { "2.1": "Funcionamiento", "2.2": "Servicio de la deuda", "2.3": "Inversión", "2.4": "Comercialización y producción" };

const normalizar = (texto) => String(texto ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const comparar = (a, b) => (a < b ? -1 : Number(a > b));
const claseDe = (rubro) => (rubro.clase === "inversion" ? "2.3" : rubro.cuenta.slice(0, 3));
/** El orden de la ejecución: por cuenta, y la mayor antes que sus rubros; la inversión, al final. */
const claveOrden = (fila) => (fila.tipo === "A" ? [fila.clase, fila.codigo, "A"] : [fila.clase, fila.cuenta, "C", fila.bpin, fila.meta, fila.fuente, fila.dependencia, fila.vigencia_gasto, fila.medio_pago]);
const ordenar = (a, b) => {
    const [de, contra] = [claveOrden(a), claveOrden(b)];
    return de.reduce((orden, parte, i) => orden || comparar(parte, contra[i] ?? ""), 0);
};
/** Los rubros con sus cuentas mayores, en el orden de la ejecución. */
const enArbol = (rubros, cuentas, isMarcado) => {
    const mayores = new Map();
    rubros.forEach((rubro) => rubro.mayores.forEach((codigo) => {
        const mayor = mayores.get(codigo) ?? { tipo: "A", clase: rubro.clase, codigo, nombre: cuentas[codigo] ?? "", rubros: [], marcados: 0 };
        mayor.rubros.push(rubro);
        mayor.marcados += Number(isMarcado(rubro));
        mayores.set(codigo, mayor);
    }));
    return [...mayores.values(), ...rubros.map((rubro) => ({ tipo: "C", ...rubro }))].sort(ordenar);
};

const app = {
    mixins: [buscador({
        urlBase: `${base_url}/presupuesto/herramientas/clasificadores-${CLASIFICADOR.tipo}/`,
        desde: "",
        articulo: "el clasificador",
        plural: "clasificadores",
    })],
    data() {
        return {
            // Ver
            objDocumento: null,
            objVecinos: { previous: null, next: null },
            strNumero: "",
            strError: "",
            // Crear y Ver
            /** Si ya se puede mostrar la lista: en Ver, cuando llega el clasificador. */
            isListo: false,
            isEditable: false,
            isLeyendo: true,
            strNombre: "",
            /** Los rubros del clasificador: código => rubro. */
            objElegidos: {},
            strGuardado: "",
            /** Los rubros de la ejecución de strVigencia. */
            arrRubros: [],
            /** Nombres de las cuentas mayores, por código. */
            objCuentas: {},
            arrVigencias: [],
            strVigencia: "",
            arrSinLeer: [],
            // Lo que se muestra
            strFiltro: "",
            strDependencia: "",
            strClase: "",
        };
    },
    computed: {
        intElegidos() {
            return Object.keys(this.objElegidos).length;
        },
        strActual() {
            return huella([this.strNombre.trim(), Object.keys(this.objElegidos).sort()]);
        },
        hayCambios() {
            return this.isEditable && this.strActual !== this.strGuardado;
        },
        /** Los tipos de gasto que hay en la lista; en ingresos, ninguno. */
        arrClases() {
            const codigos = CLASIFICADOR.tipo === "gastos" ? [...new Set(this.arrRubros.map(claseDe))].sort() : [];
            return codigos.map((codigo) => ({ codigo, nombre: CLASES[codigo] ?? "Otros" }));
        },
        arrDependencias() {
            const nombres = new Map(this.arrRubros.map((rubro) => [rubro.dependencia, rubro.nombre_dependencia]));
            return [...nombres].map(([codigo, nombre]) => ({ codigo, nombre })).sort((a, b) => comparar(a.codigo, b.codigo));
        },
        arrVisibles() {
            const texto = normalizar(this.strFiltro).trim();
            const codigo = texto.replace(/\s+/g, "");
            return this.arrRubros.filter((rubro) => (this.strClase === "" || claseDe(rubro) === this.strClase)
                && (this.strDependencia === "" || rubro.dependencia === this.strDependencia)
                && (texto === ""
                    || [rubro.codigo, rubro.visible].some((escrito) => normalizar(escrito).includes(codigo))
                    || [rubro.nombre, rubro.nombre_fuente].some((nombre) => normalizar(nombre).includes(texto))));
        },
        arrFilas() {
            return enArbol(this.arrVisibles, this.objCuentas, this.isMarcado);
        },
        arrFilasElegidas() {
            return enArbol(Object.values(this.objElegidos), this.objCuentas, () => true);
        },
        isTodosMarcados() {
            return this.arrVisibles.every((rubro) => this.isMarcado(rubro));
        },
        /** Los códigos que se ven iguales en más de un rubro, por las partes que ocultan los parámetros. */
        objRepetidos() {
            const codigos = new Map();
            [...this.arrRubros, ...Object.values(this.objElegidos)].forEach((rubro) => codigos.set(rubro.visible, (codigos.get(rubro.visible) ?? new Set()).add(rubro.codigo)));
            return new Set([...codigos].filter(([, completos]) => completos.size > 1).map(([visible]) => visible));
        },
        textoVacio() {
            if (this.isLeyendo) {
                return `Leyendo ${CLASIFICADOR.ejecucion}…`;
            }
            if (this.arrRubros.length === 0) {
                return `No hay ejecución de ${CLASIFICADOR.tipo} en ${this.strVigencia}. Elija otra vigencia.`;
            }
            return "Ningún rubro coincide con los filtros.";
        },
    },
    mounted() {
        const pagina = Number(this.$refs.pageType.value);
        if (pagina === CREAR || pagina === VER) {
            protegerSalida(() => this.hayCambios);
        }
        if (pagina === CREAR) {
            this.isListo = true;
            this.isEditable = true;
            this.strGuardado = this.strActual;
            this.getRubros();
        } else if (pagina === VER) {
            this.getDatos(this.$refs.intConsecutivo.value);
        } else {
            this.getBusqueda(this.intPagina);
        }
    },
    methods: {
        claseEstado(estado) {
            return estado === "S" ? "badge-success" : "badge-danger";
        },

        // ---------- Rubros ----------

        async getRubros() {
            this.isLeyendo = true;
            const objData = await this.post("rubros", { vigencia: this.strVigencia });
            this.isLeyendo = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrRubros = objData.rubros;
            this.objCuentas = { ...this.objCuentas, ...objData.cuentas };
            this.arrVigencias = objData.vigencias;
            this.strVigencia = objData.vigencia;
            this.arrSinLeer = objData.sin_leer;
            if (!this.arrDependencias.some((dependencia) => dependencia.codigo === this.strDependencia)) {
                this.strDependencia = "";
            }
            if (!this.arrClases.some((clase) => clase.codigo === this.strClase)) {
                this.strClase = "";
            }
        },

        /** El código elegido que ya lo incluye, si hay uno. */
        cobertura(rubro) {
            return rubro.cubierto_por.find((codigo) => codigo in this.objElegidos);
        },

        isCubierto(rubro) {
            return this.cobertura(rubro) !== undefined;
        },

        isMarcado(rubro) {
            return rubro.codigo in this.objElegidos || this.isCubierto(rubro);
        },

        isRepetido(rubro) {
            return this.objRepetidos.has(rubro.visible);
        },

        /** El clic en una cuenta mayor: agrega los que falten de ella o, si ya están todos, los quita. */
        alternar(rubros) {
            const isMarcar = !rubros.every((rubro) => this.isMarcado(rubro));
            if (!isMarcar && rubros.every((rubro) => this.isCubierto(rubro))) {
                this.avisarCubierto(rubros[0]);
                return;
            }
            this.marcar(rubros, isMarcar);
        },

        alternarRubro(rubro) {
            this.alternar([rubro]);
        },

        avisarCubierto(rubro) {
            this.alerta(`Ya entra por el rubro ${this.cobertura(rubro)}. Para quitarlo, quite ese rubro a la derecha.`, "warning");
        },

        marcar(rubros, isMarcar) {
            const elegidos = { ...this.objElegidos };
            rubros.forEach((rubro) => {
                if (!isMarcar) {
                    delete elegidos[rubro.codigo];
                } else if (!this.isCubierto(rubro)) {
                    elegidos[rubro.codigo] = rubro;
                }
            });
            this.objElegidos = elegidos;
        },

        // ---------- Guardar y anular ----------

        async guardar() {
            if (this.isLoading || this.isLeyendo || !this.isEditable) {
                return;
            }
            if (this.strNombre.trim() === "" || this.intElegidos === 0) {
                this.alerta(this.strNombre.trim() === "" ? "Escriba el nombre del clasificador." : "Elija al menos un rubro.", "warning");
                return;
            }
            if (!this.hayCambios) {
                this.alerta("No hay cambios que guardar.", "warning");
                return;
            }
            const result = await Swal.fire({ icon: "question", title: "¿Está seguro de guardar?", text: `El clasificador queda con ${this.intElegidos} ${this.intElegidos === 1 ? "rubro" : "rubros"}.`, showCancelButton: true, confirmButtonText: "Sí, guardar", cancelButtonText: "Cancelar" });
            if (!result.isConfirmed) {
                return;
            }
            const numero = this.objDocumento?.number;
            const datos = { nombre: this.strNombre.trim(), vigencia: this.strVigencia, rubros: JSON.stringify(Object.keys(this.objElegidos)) };
            this.isLoading = true;
            const objData = await (numero ? this.post("actualizar", { clasificador: numero, ...datos }) : this.post("guardar", datos));
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            if (numero) {
                this.getDatos(numero);
                return;
            }
            permitirSalida();
            this.abrir(objData.consecutivo);
        },

        async anular() {
            if (this.isLoading || !this.objDocumento) {
                return;
            }
            const numero = this.objDocumento.number;
            const result = await Swal.fire({
                icon: "warning",
                title: `¿Está seguro de anular el clasificador ${numero}?`,
                text: `Dejará de salir en ${CLASIFICADOR.reportes} y no se podrá volver a activar.` + (this.hayCambios ? " Los cambios sin guardar se pierden." : ""),
                showCancelButton: true,
                confirmButtonText: "Sí, anular",
                cancelButtonText: "Cancelar",
            });
            if (!result.isConfirmed) {
                return;
            }
            this.isLoading = true;
            const objData = await this.post("anular", { clasificador: numero });
            this.isLoading = false;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            await Swal.fire({ icon: "success", title: objData.msg, showConfirmButton: false, timer: 1500 });
            // Recarga: la barra ya no lleva Guardar ni Anular.
            permitirSalida();
            this.abrir(numero);
        },

        // ---------- Ver ----------

        async getDatos(numero) {
            this.isLoading = true;
            const objData = await this.post("datos", { clasificador: numero });
            this.isLoading = false;
            this.objVecinos = objData.vecinos ?? this.objVecinos;
            this.strNumero = String(numero);
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.objDocumento = objData.documento;
            this.isListo = true;
            this.objCuentas = { ...this.objCuentas, ...objData.cuentas };
            this.isEditable = objData.puede_editar;
            this.strNombre = objData.documento.name;
            this.objElegidos = Object.fromEntries(objData.documento.items.map((rubro) => [rubro.codigo, rubro]));
            this.strGuardado = this.strActual;
            if (this.isEditable && this.arrVigencias.length === 0) {
                this.getRubros();
            }
        },

        /** Las flechas y el número digitado abren otro clasificador. */
        irA(numero) {
            const digitado = String(numero ?? "").trim();
            const actual = String(this.objDocumento?.number ?? this.$refs.intConsecutivo.value);
            if (!/^\d+$/.test(digitado) || digitado === actual) {
                this.strNumero = actual;
                return;
            }
            this.abrir(digitado);
        },
    },
};

const App = Vue.createApp(app);
App.component("app-button", Button);
App.component("estado-formulario", EstadoFormulario);
App.mount("#myapp");
