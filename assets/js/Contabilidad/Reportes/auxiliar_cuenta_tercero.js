/**
 * Contabilidad > Auxiliares > Auxiliar por cuenta y tercero. The report comes
 * from Controladores/Contabilidad/Reportes/AuxiliarCuentaTercero.php, which
 * computes it through App\Accounting\ThirdPartyBalance like the legacy
 * cont-auxiliarcuentatercero.php. Opened with ?cuenta=&cuenta2=&fecha=&fecha2=
 * (as the legacy links do, through cont-auxiliarcuentatercero.php) it
 * generates right away.
 */
const urlControlador = base_url + "/Contabilidad/Reportes/AuxiliarCuentaTercero";
const urlReporte = base_url + "/contabilidad/reportes/auxiliar-cuenta-tercero";

/** Rows rendered at first, and at least as many more each time the table needs them. */
const filasPorTanda = 100;

/** How far below the visible part of the table rows are rendered ahead, in pixels. */
const margenPrevio = 600;

/** Y-m-d of a Date, in local time. */
const ymd = (fecha) => [fecha.getFullYear(), String(fecha.getMonth() + 1).padStart(2, "0"), String(fecha.getDate()).padStart(2, "0")].join("-");

const app = {
    data() {
        const params = new URLSearchParams(window.location.search);
        const hoy = new Date();
        return {
            isLoading: false,
            arrCentros: [],
            objNombres: { cuenta: "", cuenta2: "", tercero: "" },
            objFiltros: {
                cuenta: params.get("cuenta") ?? "",
                cuenta2: params.get("cuenta2") ?? "",
                fecha: params.get("fecha") ?? hoy.getFullYear() + "-01-01",
                fecha2: params.get("fecha2") ?? ymd(hoy),
                tercero: params.get("tercero") ?? "",
                cc: params.get("cc") ?? "",
                consolidado: params.get("consolidado") === "1",
            },
            objGenerado: null,
            arrLineas: [],
            objTotales: null,
            objTotalesExportados: null,
            intFilasVisibles: filasPorTanda,
            floatAltoFila: 0,

            isModalCuentas: false,
            strCampoCuenta: "",
            strBuscarCuenta: "",
            arrCuentas: [],
            intBusquedaCuentas: 0,

            isModalTerceros: false,
            strBuscarTercero: "",
            arrTerceros: [],
            intBusquedaTerceros: 0,
        };
    },
    computed: {
        /** The lines, each account's first one preceded by a row with the account and its name, as on the legacy screen. */
        arrFilas() {
            const filas = [];
            let cuentaAnterior = null;
            this.arrLineas.forEach((linea) => {
                if (linea.account !== cuentaAnterior) {
                    filas.push({ esCuenta: true, account: linea.account, account_name: linea.account_name });
                    cuentaAnterior = linea.account;
                }
                filas.push(linea);
            });
            return filas;
        },
        /** The rows rendered so far: the whole report is loaded, but long ones are drawn in batches. */
        arrFilasVisibles() {
            return this.arrFilas.slice(0, this.intFilasVisibles);
        },
        hayMasFilas() {
            return this.intFilasVisibles < this.arrFilas.length;
        },
        /**
         * Height of the empty row standing in for the rows not rendered yet,
         * so the scrollbar has its final size from the start and does not jump
         * back each time a batch is added.
         */
        altoPendiente() {
            return this.hayMasFilas ? (this.arrFilas.length - this.intFilasVisibles) * this.floatAltoFila : 0;
        },
    },
    async mounted() {
        this.alRedimensionar = () => this.programarAjuste();
        window.addEventListener("resize", this.alRedimensionar);
        await this.getDatos();
        if (new URLSearchParams(window.location.search).has("fecha")) {
            this.generar();
        }
    },
    beforeUnmount() {
        window.removeEventListener("resize", this.alRedimensionar);
    },
    methods: {
        /** Shared text formatters (funciones_generales.js), so the tables do not show everything in capitals. */
        textoOracion,
        textoNombrePropio,

        /** Runs ajustarFilas() once per frame at most, as the table scrolls. */
        programarAjuste() {
            if (this.isAjustePendiente) {
                return;
            }
            this.isAjustePendiente = true;
            requestAnimationFrame(() => {
                this.isAjustePendiente = false;
                this.ajustarFilas();
            });
        },

        /**
         * Renders the rows down to the visible part of the table, plus a
         * margin. The rows already rendered stay, so a jump with the
         * scrollbar renders everything above the new position at once.
         */
        ajustarFilas() {
            const contenedor = this.$refs.contenedor;
            const pendiente = this.$refs.pendiente;
            if (!contenedor || !pendiente || !this.hayMasFilas) {
                return;
            }
            this.medirAltoFila();
            const inicioPendiente = pendiente.getBoundingClientRect().top - contenedor.getBoundingClientRect().top;
            const faltante = contenedor.clientHeight + margenPrevio - inicioPendiente;
            if (faltante <= 0) {
                return;
            }
            const filas = Math.max(filasPorTanda, Math.ceil(faltante / this.floatAltoFila));
            this.intFilasVisibles = Math.min(this.intFilasVisibles + filas, this.arrFilas.length);
            this.$nextTick(() => this.ajustarFilas());
        },

        /** The average height of the rendered rows, used to size the empty row. */
        medirAltoFila() {
            const filas = this.$refs.contenedor.querySelectorAll("tr.fila-movimiento");
            if (filas.length === 0) {
                return;
            }
            const alto = (filas[filas.length - 1].getBoundingClientRect().bottom - filas[0].getBoundingClientRect().top) / filas.length;
            if (alto > 0) {
                this.floatAltoFila = alto;
            }
        },

        /** The cost centers and the names of the accounts and the third party typed in. */
        async getDatos() {
            const formData = new FormData();
            ["cuenta", "cuenta2", "tercero"].forEach((campo) => formData.append(campo, this.objFiltros[campo]));
            const objData = await this.post("/getDatos", formData);
            if (objData?.status) {
                this.arrCentros = objData.centros;
                this.objNombres = { cuenta: objData.nombre_cuenta, cuenta2: objData.nombre_cuenta2, tercero: objData.nombre_tercero };
            }
        },

        /**
         * Looks up the name of the field just typed. As on the legacy screen, an
         * account with no name is warned about, and a final account with one
         * generates the report when the dates are there.
         */
        async buscarNombres(campo) {
            if (this.objFiltros[campo] === "") {
                this.objNombres[campo] = "";
                return;
            }
            await this.getDatos();
            if (campo !== "tercero" && this.objNombres[campo] === "") {
                Swal.fire("Atención!", "Cuenta incorrecta.", "warning");
                return;
            }
            if (campo === "cuenta2" && this.objFiltros.fecha !== "" && this.objFiltros.fecha2 !== "") {
                this.generar();
            }
        },

        /** The filters as the controller reads them (see App\Accounting\ThirdPartyBalance\ThirdPartyBalanceRequest). */
        filtros() {
            return { ...this.objFiltros, consolidado: this.objFiltros.consolidado ? "1" : "0" };
        },

        async generar() {
            const filtros = this.filtros();
            const formData = new FormData();
            Object.entries(filtros).forEach(([clave, valor]) => formData.append(clave, valor));

            this.isLoading = true;
            const objData = await this.post("/getReporte", formData);
            this.isLoading = false;
            if (!objData) {
                return;
            }
            if (!objData.status) {
                Swal.fire("Atención!", objData.msg, "warning");
                return;
            }
            this.objGenerado = { ...filtros, nombre_cuenta: this.objNombres.cuenta, nombre_cuenta2: this.objNombres.cuenta2 };
            this.arrLineas = objData.lines;
            this.objTotales = objData.totals;
            this.objTotalesExportados = objData.exported_totals;
            this.intFilasVisibles = filasPorTanda;
            this.$refs.contenedor.scrollTop = 0;
            this.$nextTick(() => this.ajustarFilas());
            window.history.replaceState(null, "", urlReporte + "?" + new URLSearchParams(filtros).toString());
        },

        /**
         * The Excel and the CSV recompute the report on the server; the PDF is
         * pdfauxiliarcuentacon.php, shared by every auxiliary screen, which
         * reads the rows from the form.
         */
        exportar(formato) {
            if (!this.objGenerado) {
                Swal.fire("Atención!", "Genere el auxiliar primero.", "warning");
                return;
            }
            const { nombre_cuenta, nombre_cuenta2, ...filtros } = this.objGenerado;
            if (formato !== "pdf") {
                this.enviar(urlControlador + "/exportar", { ...filtros, formato });
                return;
            }
            const columna = (campo) => this.arrLineas.map((linea) => linea[campo]);
            this.enviar(base_url + "/pdfauxiliarcuentacon.php", {
                cuenta: filtros.cuenta,
                ncuenta: nombre_cuenta,
                fecha: filtros.fecha,
                fecha2: filtros.fecha2,
                "cuentas[]": columna("account"),
                "ncuentas[]": columna("account_name"),
                "terceros[]": columna("third_party"),
                "nterceros[]": columna("third_party_name"),
                "saldanteriores[]": columna("exported_opening_balance"),
                "debitos[]": columna("exported_debits"),
                "creditos[]": columna("exported_credits"),
                "nuevosaldos[]": columna("exported_closing_balance"),
                totiniciales: this.objTotalesExportados.opening_balance,
                sumadebitos: this.objTotalesExportados.debits,
                sumacreditos: this.objTotalesExportados.credits,
                totnuevosaldos: this.objTotalesExportados.closing_balance,
            });
        },

        /** Posts the fields to a new tab; array values go as repeated fields. */
        enviar(url, campos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = url;
            Object.entries(campos).forEach(([clave, valor]) => {
                (Array.isArray(valor) ? valor : [valor]).forEach((item) => {
                    const input = document.createElement("input");
                    input.type = "hidden";
                    input.name = clave;
                    input.value = item;
                    form.appendChild(input);
                });
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        /** The Auxiliar por tercero y cuenta of the line's account and third party, with the report's period. */
        abrirAuxiliarTercero(linea) {
            const params = new URLSearchParams({
                tercero: linea.third_party,
                cuenta: linea.account,
                cuenta2: linea.account,
                fecha: this.objGenerado.fecha,
                fecha2: this.objGenerado.fecha2,
            });
            window.open(base_url + "/contabilidad/reportes/auxiliar-tercero-cuenta?" + params.toString());
        },

        abrirCuentas(campo) {
            this.strCampoCuenta = campo;
            this.isModalCuentas = true;
            this.buscarCuentas();
        },

        abrirTerceros() {
            this.isModalTerceros = true;
            this.buscarTerceros();
        },

        /** Searches as the user types, once they pause for a moment. */
        buscarAlEscribir(lista) {
            clearTimeout(this.idEsperaBusqueda);
            this.idEsperaBusqueda = setTimeout(() => (lista === "cuentas" ? this.buscarCuentas() : this.buscarTerceros()), 300);
        },

        /** Lists the accounts matching the search; an answer to an older search is dropped. */
        async buscarCuentas() {
            clearTimeout(this.idEsperaBusqueda);
            const intBusqueda = ++this.intBusquedaCuentas;
            const formData = new FormData();
            formData.append("buscar", this.strBuscarCuenta);
            const objData = await this.post("/getCuentas", formData);
            if (intBusqueda !== this.intBusquedaCuentas) {
                return;
            }
            this.arrCuentas = objData?.status ? objData.data : [];
        },

        /** Lists the third parties matching the search; an answer to an older search is dropped. */
        async buscarTerceros() {
            clearTimeout(this.idEsperaBusqueda);
            const intBusqueda = ++this.intBusquedaTerceros;
            const formData = new FormData();
            formData.append("buscar", this.strBuscarTercero);
            const objData = await this.post("/getTerceros", formData);
            if (intBusqueda !== this.intBusquedaTerceros) {
                return;
            }
            this.arrTerceros = objData?.status ? objData.data : [];
        },

        elegirCuenta(cuenta) {
            this.objFiltros[this.strCampoCuenta] = cuenta.code;
            this.objNombres[this.strCampoCuenta] = cuenta.name;
            this.isModalCuentas = false;
        },

        elegirTercero(tercero) {
            this.objFiltros.tercero = tercero.document;
            this.objNombres.tercero = tercero.name;
            this.isModalTerceros = false;
        },

        soloNumeros(valor) {
            return String(valor ?? "").replace(/\D/g, "");
        },

        async post(ruta, formData) {
            try {
                const response = await fetch(urlControlador + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                Swal.fire("Error", "No se pudo consultar el auxiliar.", "error");
                return null;
            }
        },
    },
};

Vue.createApp(app).mount("#myapp");
