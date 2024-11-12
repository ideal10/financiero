var app = new Vue({
    el: '#myapp',
    components: { Multiselect: window.VueMultiselect.default },
	data:{

        jsonData: [{
            "Nombre": " ",
            "Telfono de contacto": "021-33829544",
            "Direccin de la casa": "1706 Wulian Road, Jinqiao Town, Pudong New Area"
        }],

        mostrarEjecucion: false,
        loading: false,
        seccionesPresupuestales: [],
        selectSeccion: '-1',
        optionsMediosPagos: [
			{ text: 'Todos', value: '-1' },
			{ text: 'CSF', value: 'CSF' },
			{ text: 'SSF', value: 'SSF' }
		],
        selectMedioPago: '-1',
        vigenciasdelgasto: [],
        selectVigenciaGasto: '1',
        years: [],
        vigencia: '',

        clasificadores: [],
        selectClasificador: '-1',

        arbol : [],
        arbolFuncionamiento : [],
        arbolInversion : [],
        presupuestoInicial: [],

        nombreSectores: [],
        nombreProgramas: [],
        nombreSubProgramas: [],
        nombreProductos: [],
        nombreProgramatico: [],

        /*cuentasCcpetUsadas: [],
        cuentasCcpetUsadasProy: [],
        cuentasCcpetUsadasAd: [],
        cuentasCcpetUsadasRed: [],
        cuentasCcpetUsadasCred: [],
        cuentasCcpetUsadasContraCred: [],
        cuentasCcpet: [],
        cuentasCcpetUsadasCdp: [],
        cuentasCcpetUsadasCdpInv: [],
        cuentasCcpetUsadasRpInv: [],
        cuentasCcpetUsadasCxpInv: [],
        cuentasCcpetUsadasEgresoInv: [],
        cuentasCcpetUsadasRp: [],
        cuentasCcpetUsadasCxp: [],
        cuentasCcpetUsadasEgreso: [],
        cuentasCcpetUsadasIniInv: [],
        cuentasCcpetUsadasAdInv: [],
        cuentasCcpetUsadasRedInv: [],
        cuentasCcpetUsadasTrasladoCredInv: [],
        cuentasCcpetUsadasTrasladoContraCredInv: [],*/
        arrArbol:[],

        sumaTotalGastos: [],
        sumaTotalGastosFuncionamiento: [],
        sumaTotalGastosInversion: [],

        indicadorProductoTam: 0,
        productoTam: 0,
        results_det: [],
        cuentaMaxLargo: '',
        fuentes: [],
        valueFuentes: [],
        optionsFuentes: [],
        fuentesUsadas: [],

        tiposDeGasto: [],
        tipoGasto: '-1',

        unidadesEjecutoras: [],
        selectUnidad: '-1',

        basesApp: [],
    },

    computed:{
        /*existeTotalGastosFun(){
            return this.sumaTotalGastosFuncionamiento[0][12] > 0 ? true : false
        },

        existeTotalGastosInv(){
            return this.sumaTotalGastosInversion[0][12] > 0 ? true : false
        },*/
    },

    mounted: async function(){
        await this.cargayears();
        await this.uniEjecutorasSearch();
        this.seccionPresupuestal();
        this.vigenciasDelgasto();
        this.clasificadoresPresupuestales();
        this.fuentesOpciones();
        this.cargarTiposDeGasto();
        document.getElementById('fc_1198971545').value = '01'+'/'+'01'+'/'+this.vigencia;
        let today = new Date();

        // `getDate()` devuelve el día del mes (del 1 al 31)
        let day = today.getDate();

        // `getMonth()` devuelve el mes (de 0 a 11)
        let month = today.getMonth() + 1;


        // `getFullYear()` devuelve el año completo
        let year = today.getFullYear();

        // muestra la fecha de hoy en formato `MM/DD/YYYY`

        let dayFormat = day.toString().padStart(2, '0');
        let monthFormat = month.toString().padStart(2, '0');

        document.getElementById('fc_1198971546').value = `${dayFormat}/${monthFormat}/${year}`;

    },

    methods: {

        cargarTiposDeGasto: async function(){

            await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=cargarTiposDeGasto')
            .then((response) => {
                app.tiposDeGasto = response.data.tiposDeGasto;

                /* if(response.data.tiposDeGasto.length > 0){
                    this.tipoGasto = response.data.tiposDeGasto[0][0];
                } */
            });
        },

        uniEjecutorasSearch: async function(){

            await axios.post('presupuesto_ccpet/adicion/crear/ccp-adicion.php?action=unidades')
            .then(
                (response)=>{

                    this.unidadesEjecutoras = response.data.uniEjecutoras;
                    this.selectUnidad = this.unidadesEjecutoras[0][0];
                }
            );
            this.bases();
        },

        bases(){
            const basesUnidad = this.unidadesEjecutoras.map(uniEjecutora => {
                return  {
                            base: uniEjecutora[2],
                            usuario: uniEjecutora[6],
                            unidad: uniEjecutora[1],
                            nombre: uniEjecutora[3].toLowerCase(),
                            tipo: uniEjecutora[4],
                            id: uniEjecutora[0],
                        };
            });
            this.basesApp = basesUnidad;
        },

        cambiaCriteriosBusqueda: function(){
            this.arbol = [];
            this.arbolFuncionamiento = [];
            this.arbolInversion = [];
            this.presupuestoInicial = [];
            this.cuentasCcpetUsadas = [];
            this.cuentasCcpetUsadasProy = [];
            this.cuentasCcpetUsadasAd = [];
            this.cuentasCcpetUsadasRed = [];
            this.cuentasCcpetUsadasCred = [];
            this.cuentasCcpetUsadasContraCred = [];
            this.cuentasCcpet = [];
            this.cuentasCcpetUsadasCdp = [];
            this.cuentasCcpetUsadasCdpInv = [];
            this.cuentasCcpetUsadasRpInv = [];
            this.cuentasCcpetUsadasCxpInv = [];
            this.cuentasCcpetUsadasEgresoInv = [];
            this.cuentasCcpetUsadasRp = [];
            this.cuentasCcpetUsadasCxp = [];
            this.cuentasCcpetUsadasEgreso = [];
            this.cuentasCcpetUsadasIniInv = [];
            this.cuentasCcpetUsadasAdInv = [];
            this.cuentasCcpetUsadasRedInv = [];
            this.cuentasCcpetUsadasTrasladoCredInv = [];
            this.cuentasCcpetUsadasTrasladoContraCredInv = [];
            this.mostrarEjecucion = false;

            this.sumaTotalGastos = [];
            this.sumaTotalGastosFuncionamiento = [];
            this.sumaTotalGastosInversion = [];

        },

        generarEjecucion: async function(){

            await this.fuentesOpciones();
            this.cargaPresuInicial();

        },

        cargaPresuInicial: async function(){

            this.arbol = [];
            var formData = new FormData();

            this.valueFuentes.forEach((e, i) => {
                formData.append("fuentes["+i+"]", e.fuente);
            });


            formData.append("seccionPresupuestal", this.selectSeccion);
            formData.append("medioDePago", this.selectMedioPago);
            formData.append("vigenciaDelGasto", this.selectVigenciaGasto);
            formData.append("vigencia", this.vigencia);
            formData.append("tipoGasto", this.tipoGasto);
            let fechaIni = document.getElementById('fc_1198971545').value;
            let fechaFin = document.getElementById('fc_1198971546').value;
            let fechaInicial = '';
            let fechaFinal = '';

            if(fechaIni != undefined && fechaIni != '' && fechaFin != undefined && fechaFin != ''){

                this.loading =  true;

                let fecI = fechaIni.split('/');
                let fecF = fechaFin.split('/');
                fechaInicial = `${fecI[2]}-${fecI[1]}-${fecI[0]}`;
                fechaFinal = `${fecF[2]}-${fecF[1]}-${fecF[0]}`;

                formData.append("fechaIni", fechaInicial);
                formData.append("fechaFin", fechaFinal);
                formData.append("vigencia_ini", fecI[2]);
                formData.append("vigencia_fin", fecF[2]);
                formData.append("unidad", this.selectUnidad);
                if(this.selectUnidad == -1){
                    this.basesApp.map((b, i) => {
                        formData.append("basesApp["+i+"][]", Object.values(b));
                    })
                }else{

                    formData.append("basesApp[][]", Object.values(this.basesApp[this.selectUnidad-1]));
                }

                await axios.post('vue/presupuesto_ccp/ccp-ejecucionpresupuestal-nuevo.php?action=presupuestoInicial',
                formData)
                .then(
                    (response)=>{
                        console.log(response.data.arbol)
                        app.arrArbol = response.data.arbol;
                        let html = "";
                        app.arrArbol.forEach(function(e){
                            const arrInfo = e.info;
                            htmlDet ="";
                            arrInfo.forEach(function(info){
                                htmlDet+=`
                                    <tr class="fw-bold">
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td>${info.tipo_nombre == "Subprograma" ? info.codigo_subprograma : info.codigo}</td>
                                        <td>${info.tipo_nombre ? info.tipo_nombre+": "+info.nombre : info.nombre}</td>
                                        <td class="text-center">${info.tipo}</td>
                                        <td></td>
                                        <td></td>
                                        <td></td>
                                        <td class="text-right">${app.formatonumero(info.total_inicial)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_adicion)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_reduccion)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_credito)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_contracredito)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_definitivo)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_disponibilidad)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_compromisos)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_obligacion)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_egreso)}</td>
                                        <td class="text-right">${app.formatonumero(info.total_saldo)}</td>
                                    </tr>
                                `;
                                const arrDet = info.detalle ? info.detalle : [];
                                if(arrDet.length>0){
                                    info.detalle.forEach(function(det){
                                        let bgWarning = "";
                                        if(Math.round(det.saldo) < 0 || Math.round(det.disponibilidad) < Math.round(det.compromisos) || 
                                        Math.round(det.compromisos) < Math.round(det.obligacion) || Math.round(det.obligacion) < Math.round(det.egreso)
                                        ){
                                            bgWarning = "bg-warning fw-bold";
                                        }
                                        htmlDet+=`
                                            <tr class="${bgWarning}">
                                                <td>${det.codigo_unidad+" - "+det.nombre_unidad}</td>
                                                <td class="text-center">${det.codigo_seccion}</td>
                                                <td class="text-center">${det.codigo_vigencia}</td>
                                                <td>${det.codigo_cuenta}</td>
                                                <td>${det.nombre_cuenta}</td>
                                                <td class="text-center">${det.tipo}</td>
                                                <td>${det.codigo_fuente}</td>
                                                <td>${det.nombre_fuente}</td>
                                                <td>${det.codigo_pago}</td>
                                                <td class="text-right">${app.formatonumero(det.inicial)}</td>
                                                <td class="text-right">${app.formatonumero(det.adicion)}</td>
                                                <td class="text-right">${app.formatonumero(det.reduccion)}</td>
                                                <td class="text-right">${app.formatonumero(det.credito)}</td>
                                                <td class="text-right">${app.formatonumero(det.contracredito)}</td>
                                                <td class="text-right">${app.formatonumero(det.definitivo)}</td>
                                                <td class="text-right">${app.formatonumero(det.disponibilidad)}</td>
                                                <td class="text-right">${app.formatonumero(det.compromisos)}</td>
                                                <td class="text-right">${app.formatonumero(det.obligacion)}</td>
                                                <td class="text-right">${app.formatonumero(det.egreso)}</td>
                                                <td class="text-right">${app.formatonumero(det.saldo)}</td>
                                            </tr>
                                        `;
                                    });
                                }
                            })
                            html+=`
                                <table class="table fw-normal">
                                    <thead>
                                        <tr>
                                            <th colspan="20" class="text-center bg-primary text-white">${e.nombre}</th>
                                        </tr>
                                        <tr class="text-center">
                                            <th class="bg-primary text-white">Unidad</th>
                                            <th class="bg-primary text-white">Sec. Presu</th>
                                            <th class="bg-primary text-white">Vig. gasto</th>
                                            <th class="bg-primary text-white">Rubro</th>
                                            <th class="bg-primary text-white">Nombre</th>
                                            <th class="bg-primary text-white">Tipo</th>
                                            <th class="bg-primary text-white">Fuente</th>
                                            <th class="bg-primary text-white">Nombre Fuente</th>
                                            <th class="bg-primary text-white">CSF</th>
                                            <th class="bg-primary text-white">Inicial</th>
                                            <th class="bg-primary text-white">Adici&oacute;n</th>
                                            <th class="bg-primary text-white">Reducci&oacute;n</th>
                                            <th class="bg-primary text-white">Credito</th>
                                            <th class="bg-primary text-white">Contracredito</th>
                                            <th class="bg-primary text-white">Definitivo</th>
                                            <th class="bg-primary text-white">Disponibilidad</th>
                                            <th class="bg-primary text-white">Compromisos</th>
                                            <th class="bg-primary text-white">Oblicaci&oacute;n</th>
                                            <th class="bg-primary text-white">Egreso</th>
                                            <th class="bg-primary text-white">Saldo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="fw-bold bg-secondary">
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td>Total</td>
                                            <td>Total gastos</td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td class="text-right">${app.formatonumero(e.total.total_inicial)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_adicion)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_reduccion)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_credito)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_contracredito)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_definitivo)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_disponibilidad)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_compromisos)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_obligacion)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_egreso)}</td>
                                            <td class="text-right">${app.formatonumero(e.total.total_saldo)}</td>
                                        </tr>
                                        <tr class="fw-bold bg-secondary">
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td>Total</td>
                                            <td>Total Gastos de Funcionamiento, servicio de la deuda</td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_inicial)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_adicion)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_reduccion)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_credito)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_contracredito)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_definitivo)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_disponibilidad)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_compromisos)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_obligacion)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_egreso)}</td>
                                            <td class="text-right">${app.formatonumero(e.funcionamiento.total_saldo)}</td>
                                        </tr>
                                        <tr class="fw-bold bg-secondary">
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td>Total</td>
                                            <td>Total Gastos de Inversion</td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_inicial)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_adicion)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_reduccion)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_credito)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_contracredito)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_definitivo)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_disponibilidad)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_compromisos)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_obligacion)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_egreso)}</td>
                                            <td class="text-right">${app.formatonumero(e.inversion.total_saldo)}</td>
                                        </tr>
                                        ${htmlDet}
                                    </tbody>
                                </table>
                            `;
                        });
                        document.querySelector("#tableId").innerHTML =html;

                    }
                ).finally(() => {
                    this.mostrarEjecucion = true;
                    this.loading =  false;
                });

            }else{

                Swal.fire(
                    'Falta escoger fechas.',
                    'Escoja la fecha inicial y fecha final',
                    'warning'
                    )

            }

        },

        seccionPresupuestal: async function(){
            var formData = new FormData();

            if(this.selectUnidad == -1){
                this.seccionesPresupuestales = [];
            }else{
                formData.append("base", this.unidadesEjecutoras[this.selectUnidad-1][2]);
                formData.append("usuario", this.unidadesEjecutoras[this.selectUnidad-1][6]);

                await axios.post('vue/presupuesto_ccp/ccp-inicialgastosfun.php?action=secciones', formData)
                .then(
                    (response)=>{
                        this.seccionesPresupuestales = response.data.secciones;
                    }
                );
            }

            this.cambiaCriteriosBusqueda();
        },

        vigenciasDelgasto: async function(){
            await axios.post('vue/presupuesto_ccp/ccp-inicialgastosfun.php?action=vigenciasDelGasto')
                .then(
                    (response) => {
                        this.vigenciasdelgasto = response.data.vigenciasDelGasto;
                        /* this.selectVigenciaGasto = this.vigenciasdelgasto[0][0]; */
                    }
                );
        },

        async fuentesOpciones(){
            let formDataDet = new FormData();
            let fechaIni = document.getElementById('fc_1198971545').value;

            let fechaPartes = fechaIni.split("/");
            let vigFuentes = !fechaIni ? this.vigencia : fechaPartes[2];

            formDataDet.append("vigencia", vigFuentes)
            await axios.post('vue/presupuesto_ccp/ccp-ejecucionpresupuestal-nuevo.php?action=fuentes', formDataDet)
                .then(
                    (response) => {
                        this.fuentes = response.data.fuentes;
                        this.fuentesUsadas = response.data.fuentesUsadas;
                        /* this.vigenciasdelgasto = response.data.vigenciasDelGasto; */
                        /* this.selectVigenciaGasto = this.vigenciasdelgasto[0][0]; */
                    }
                );
            const dataArrSet = new Set(this.fuentesUsadas);
            const dataArr = Array.from(dataArrSet);
            const fuentesOrg = await dataArr.map((e) => {
                return {fuente : e, nombre : this.buscarFuente(e)}
            });
            this.optionsFuentes = fuentesOrg;
        },

        fuenteConNombre({ fuente, nombre }){
            return `${fuente} - ${nombre}`
        },

        clasificadoresPresupuestales: async function(){
            await axios.post('presupuesto_ccpet/clasificadores/ccp-buscaclasificadoresgastos.php')
                .then(
                    (response) => {
                        this.clasificadores = response.data.clasificadores;
                        /* this.selectVigenciaGasto = this.vigenciasdelgasto[0][0]; */
                    }
                );
        },

        async cuentasDelClasificador(){

            this.results_det = [];
            let formDataDet = new FormData();
            formDataDet.append("id_clasificador", this.selectClasificador)
            await axios.post('presupuesto_ccpet/clasificadores/ccp-buscaclasificadoresgastos.php?action=search_clasificador_det_aux', formDataDet)
                .then(
                    (response) => {
                        this.results_det = response.data.clasificadores_det;
                        /* this.selectVigenciaGasto = this.vigenciasdelgasto[0][0]; */
                    }
                );
            this.cambiaCriteriosBusqueda();
        },

        cargayears: async function(){
			await axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=years')
			.then(
				(response)=>
				{
					this.years=response.data.anio;
					var idanio=response.data.anio.length -1;
					if (idanio>=0){this.vigencia = response.data.anio[idanio][0];}
					else{this.vigencia ='';}
				}
            );

		},

        buscarCuentas: async function(){

            await axios.post('vue/presupuesto_ccp/ccp-ejecucionpresupuestal-nuevo.php?vigencia='+this.vigencia)
            .then(function(response){


            });

        },

        buscarFuente(fuente){
            const nombFuente = this.fuentes.find(e => e[0] == fuente)
            const nombF = typeof nombFuente == 'object' ? Object.values(nombFuente) : ''

            return typeof nombFuente == 'string' ? '' : nombF[1];
        },

        auxiliarDetalle: function(aux) {
            if (aux[2] == 'C') {

                var fechaIni = document.getElementById('fc_1198971545').value;
                var fechaFin = document.getElementById('fc_1198971546').value;

                var x = "ccp-auxiliarGastosCuenta.php?vig="+aux[5]+"&sec="+aux[4]+"&cuenta="+aux[0]+"&fuente="+aux[3]+"&medio="+aux[6]+"&fechaIni="+fechaIni+"&fechaFin="+fechaFin;
                window.open(x, '_blank');
                window.focus();
            }
        },

        formatNumber: function (value) {

            return numeralIntl.NumberFormat(value);
        },

        downloadExl() {

            if (this.arbol != '') {

                document.form2.action="ccp-ejecucionpresupuestal-nuevo-excel.php";
				document.form2.target="_BLANK";
				document.form2.submit();
            }
            else {
                Swal.fire("Faltan datos", "warning");
            }

        },

        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        auxiliarPorComprobante: function(tipo_comprobante, fuente_f, cuenta_inversion){

            let datos;
            const tipo_comp = tipo_comprobante;
            const fechaini = document.getElementById('fc_1198971545').value;
            const fechafin = document.getElementById('fc_1198971546').value;
            const seccion_presupuestal = this.selectSeccion;
            const medio_pago = this.selectMedioPago;
            const vigencia_gasto = this.selectVigenciaGasto;
            const vigencia_fiscal = this.vigencia;
            const fuente = fuente_f;
            const parts = cuenta_inversion.split('-');
            let bpim_inv = '';
            let programatico_inv = '';
            let cuenta_f = '';
            if(parts.length > 1){
                bpim_inv = parts[1].toString().trim();
                programatico_inv = parts[0].toString().trim();
            }else{
                cuenta_f = cuenta_inversion;
            }

            datos = "tipo_comprobante=" + tipo_comp + "&fechaIni=" + fechaini + "&fechaFin=" + fechafin + "&seccion_presupuestal=" + seccion_presupuestal + "&medio_pago=" + medio_pago + "&vigencia_gasto=" + vigencia_gasto + "&vigencia_fiscal=" + vigencia_fiscal + "&fuente=" + fuente + "&bpim_inv=" + bpim_inv + "&programatico_inv=" + programatico_inv + "&cuenta_f=" + cuenta_f;

            mypop=window.open("ccp-auxiliarporcomprobante.php?" + datos,'','');
            mypop.focus();

		},

        formatonumero: function(valor){
			return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
		},

    }
});
