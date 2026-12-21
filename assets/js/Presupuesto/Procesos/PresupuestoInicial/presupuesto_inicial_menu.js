/**
 * Presupuesto > Captura de presupuesto inicial: el resumen de la vigencia y
 * los pasos para armar el presupuesto inicial. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/PresupuestoInicialController.php
 * (ver docs/es/presupuesto/presupuesto-inicial.md).
 */
const url = (ruta) => base_url + "/" + ruta;

/** Los pasos, en el orden en que se arma el presupuesto (los enlaces del menú legacy, sin "Asignar presupuesto de inversión", y los catálogos). */
const GRUPOS = [
    {
        titulo: "Antes de capturar",
        descripcion: "Las cuentas de los catálogos que la entidad usa",
        pasos: [
            { numero: 1, nombre: "Catálogo de cuentas de ingresos", descripcion: "Marque por dependencia las cuentas de ingresos con las que trabaja la entidad y cree sus auxiliares.", url: url("presupuesto/herramientas/seleccion-cuentas-ingresos/buscar"), boton: "Abrir catálogo" },
            { numero: 2, nombre: "Catálogo de cuentas de gastos", descripcion: "Marque las cuentas de gastos de cada dependencia y cree sus auxiliares (por consecutivo o por CPC).", url: url("presupuesto/herramientas/seleccion-cuentas-gastos/buscar"), boton: "Abrir catálogo" },
        ],
    },
    {
        titulo: "Capturar",
        descripcion: "El valor inicial de cada rubro",
        pasos: [
            { numero: 3, nombre: "Inicial de ingresos", descripcion: "El valor inicial de cada cuenta de ingresos por fuente.", url: url("presupuesto/procesos/captura-presupuesto-inicial-ingresos/buscar"), boton: "Capturar", cifra: "ingresos" },
            { numero: 4, nombre: "Inicial de gastos de funcionamiento y servicio de la deuda", descripcion: "El valor inicial de cada cuenta de gastos por fuente, dependencia y vigencia del gasto.", url: url("presupuesto/procesos/captura-presupuesto-inicial-gastos/buscar"), boton: "Capturar", cifra: "funcionamiento" },
            { numero: 5, nombre: "Inicial de inversión", descripcion: "El valor inicial de cada proyecto por indicador, fuente y medio de pago.", url: url("presupuesto/procesos/captura-presupuesto-inicial-inversion/buscar"), boton: "Capturar", cifra: "inversion" },
        ],
    },
    {
        titulo: "Revisar",
        descripcion: "Que el presupuesto cuadre antes de aprobarlo",
        pasos: [
            { numero: 6, nombre: "Diferencia entre fuentes de financiamiento", descripcion: "Los ingresos y los gastos de cada fuente, para corregir las que no cuadran.", url: url("presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/buscar"), boton: "Revisar" },
            { numero: 7, nombre: "Liquidación del presupuesto inicial", descripcion: "El presupuesto total de ingresos y gastos por dependencia; si cuadra, se finaliza con el acto administrativo que lo liquida y las capturas quedan cerradas.", url: url("presupuesto/procesos/presupuesto-inicial/liquidacion/ver"), boton: "Liquidar", cierre: true },
        ],
    },
];

const resumenVacio = () => ({ ingresos: 0, funcionamiento: 0, inversion: 0, gastos: 0, diferencia: 0, fuentes: [], fuentes_descuadradas: 0, cierre: null });

const app = {
    data() {
        return {
            grupos: GRUPOS,
            arrVigencias: [],
            strVigencia: "",
            objResumen: resumenVacio(),
            arrSinLeer: [],
            blnCargando: false,
        };
    },
    computed: {
        arrDescuadradas() {
            return this.objResumen.fuentes.filter((f) => Math.abs(f.diferencia) >= 0.005);
        },
    },
    mounted() {
        this.cargar();
    },
    methods: {
        formato(valor) {
            return Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },

        valorPaso(paso) {
            if (paso.cierre) {
                return this.objResumen.cierre ? 1 : 0;
            }
            return paso.cifra ? Number(this.objResumen[paso.cifra] || 0) : 0;
        },

        async cargar() {
            this.blnCargando = true;
            const formData = new FormData();
            formData.append("vigencia", this.strVigencia);
            let respuesta;
            try {
                const response = await fetch(url("presupuesto/procesos/presupuesto-inicial/resumen"), { method: "POST", body: formData });
                respuesta = await response.json();
            } catch (error) {
                respuesta = { status: false, msg: "No se pudo comunicar con el servidor." };
            }
            this.blnCargando = false;
            if (!respuesta.status) {
                Swal.fire({ icon: "error", title: "Error!", text: respuesta.msg, confirmButtonText: "Continuar" });
                return;
            }
            this.arrVigencias = respuesta.vigencias;
            this.strVigencia = respuesta.vigencia;
            this.arrSinLeer = respuesta.sin_leer;
            this.objResumen = respuesta;
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
