var app = new Vue({
    el: '#myapp',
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
        selectVigenciaGasto: '-1',
        years: [],
        vigencia: '',

        arbol : [],
        arbolFuncionamiento : [],
        arbolInversion : [],
        presupuestoInicial: [],

        nombreSectores: [],
        nombreProgramas: [],
        nombreSubProgramas: [],
        nombreProductos: [],
        nombreProgramatico: [],

        cuentasCcpetUsadas: [],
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
        cuentasCcpetUsadasTrasladoContraCredInv: []

    },

    

    mounted: async function(){
        await this.cargayears();
        
        this.seccionPresupuestal();
        this.vigenciasDelgasto();
        
    },

    methods: {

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

        },

        generarEjecucion: function(){
            
            this.cargaPresuInicial();
            
        },

        

        cargaPresuInicial: async function(){
            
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

            var formData = new FormData();
            formData.append("seccionPresupuestal", this.selectSeccion);
            formData.append("medioDePago", this.selectMedioPago);
            formData.append("vigenciaDelGasto", this.selectVigenciaGasto);
            formData.append("vigencia", this.vigencia);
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

                await axios.post('vue/presupuesto_ccp/ccp-ejecucionpresupuestal-vue.php?action=presupuestoInicial',
                formData)
                .then(
                    (response)=>{
                        console.log(response.data);
                        app.cuentasCcpet = response.data.cuentasCcpet;
                        app.cuentasCcpetUsadas = response.data.cuentasCcpetUsadas;
                        app.cuentasCcpetUsadasAd = response.data.cuentasCcpetUsadasAd;
                        app.cuentasCcpetUsadasRed = response.data.cuentasCcpetUsadasRed;
                        app.cuentasCcpetUsadasCred = response.data.cuentasCcpetUsadasCred;
                        app.cuentasCcpetUsadasContraCred = response.data.cuentasCcpetUsadasContraCred;
                        app.cuentasCcpetUsadasProy = response.data.cuentasCcpetUsadasProy;
                        app.nombreSectores = response.data.nombreSectores;
                        app.nombreProgramas = response.data.nombreProgramas;
                        app.nombreSubProgramas = response.data.nombreSubProgramas;
                        app.nombreProductos = response.data.nombreProductos;
                        app.nombreProgramatico = response.data.nombreProgramatico;
                        app.cuentasCcpetUsadasCdp = response.data.cuentasCcpetUsadasCdp;
                        app.cuentasCcpetUsadasCdpInv = response.data.cuentasCcpetUsadasCdpInv;
                        app.cuentasCcpetUsadasRpInv = response.data.cuentasCcpetUsadasRpInv;
                        app.cuentasCcpetUsadasCxpInv = response.data.cuentasCcpetUsadasCxpInv;
                        app.cuentasCcpetUsadasEgresoInv = response.data.cuentasCcpetUsadasEgresoInv;
                        app.cuentasCcpetUsadasRp = response.data.cuentasCcpetUsadasRp;
                        app.cuentasCcpetUsadasCxp = response.data.cuentasCcpetUsadasCxp;
                        app.cuentasCcpetUsadasEgreso = response.data.cuentasCcpetUsadasEgreso;
                        app.cuentasCcpetUsadasIniInv = response.data.cuentasCcpetUsadasIniInv;
                        app.cuentasCcpetUsadasAdInv = response.data.cuentasCcpetUsadasAdInv;
                        app.cuentasCcpetUsadasRedInv = response.data.cuentasCcpetUsadasRedInv;
                        app.cuentasCcpetUsadasTrasladoCredInv = response.data.cuentasCcpetUsadasTrasladoCredInv;
                        app.cuentasCcpetUsadasTrasladoContraCredInv = response.data.cuentasCcpetUsadasTrasladoContraCredInv;
                    }
                ).finally(() => {
                    this.mostrarEjecucion = true;
                    this.loading =  false;
                });
                this.cuentasMayoresAux();

            }else{

                Swal.fire(
                    'Falta escoger fechas.',
                    'Escoja la fecha inicial y fecha final',
                    'warning'
                    )

            }
            
        },

        

        seccionPresupuestal: async function(){
            await axios.post('vue/presupuesto_ccp/ccp-inicialgastosfun.php?action=secciones')
                .then(
                    (response)=>{
                        //console.log(response.data.secciones);
                        this.seccionesPresupuestales = response.data.secciones;
                    }
                );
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

            await axios.post('vue/presupuesto_ccp/ccp-ejecucionpresupuestal-vue.php?vigencia='+this.vigencia)
            .then(function(response){
                
                
            });
            
        },

        quitarPesosYComas: function(valor=''){
            
            var valorACambiar = '';
            valorACambiar = valor.replace(/[$]+/g, '');
            valorACambiar = valorACambiar.replace(/[,]+/g, '');
            
            /* if(valorACambiar == '[object Undefined]'){
                valorACambiar = 0;
            } */
            
            return valorACambiar;
        },
       

        cuentasMayoresAux: function(){

            var ordenPorNiveles = [
                { nivel: 10, descontar: 3},
                { nivel: 9, descontar: 3},
                { nivel: 8, descontar: 3},
                { nivel: 7, descontar: 3},
                { nivel: 6, descontar: 4},
                { nivel: 5, descontar: 3},
                { nivel: 4, descontar: 3},
                { nivel: 3, descontar: 2},
                { nivel: 2, descontar: 2},
                { nivel: 1, descontar: 2}
            ];

            
            
            this.cuentasCcpetUsadas.forEach(element => {

                var resultado = this.cuentasCcpet.find( cuenta => cuenta[1] === element[0] );
                //console.log(ordenPorNiveles[0]);
                var niveles = ordenPorNiveles.filter(niv => niv.nivel <= resultado[4]);
                
                var restante = 0;
                var total = 0;
                niveles.forEach(elementNiv => {
                    var resultArbol = [];
                    var largo =  resultado[1].length-restante;
                    
                    var cuentaABuscar = resultado[1].substring(0, largo);
                    
                    var resultadoBusqueda = this.cuentasCcpet.find( cuenta => cuenta[1] === cuentaABuscar );
                    
                    resultArbol = this.arbolFuncionamiento.find(cuentaArbol => cuentaArbol[0] == resultadoBusqueda[1]);

                    if(resultArbol == undefined){
                        var ramas = [];
                        ramas.push(resultadoBusqueda[1]);
                        ramas.push(resultadoBusqueda[2]);
                        ramas.push(resultadoBusqueda[6]);
                        if(resultadoBusqueda[6] == 'C'){
                            ramas.push(element[1]);
                            ramas.push(element[2]);
                            ramas.push(element[3]);
                            ramas.push(element[4]);
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));

                        }else{

                            largoCuenta = resultadoBusqueda[1].length;

                            //Inicial
                            let arregloSum = this.cuentasCcpetUsadas.filter(elementSum => 
                                (elementSum[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );

                            var total = 0;
                            arregloSum.forEach(elementSuma => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                total = parseFloat(total) + parseFloat(elementSuma[5]);
                            });

                            //Traslado Credito

                            let arregloSumCred = this.cuentasCcpetUsadasCred.filter(elementSumCred => 
                                (elementSumCred[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var totalCred = 0;

                            arregloSumCred.forEach(elementSumaCred => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                totalCred = parseFloat(totalCred) + parseFloat(elementSumaCred[5]);
                            });

                            //Traslado ContraCredito
                            
                            let arregloSumContraCred = this.cuentasCcpetUsadasContraCred.filter(elementSumContraCred => 
                                (elementSumContraCred[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var totalContraCred = 0;

                            arregloSumContraCred.forEach(elementSumaContraCred => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                totalContraCred = parseFloat(totalContraCred) + parseFloat(elementSumaContraCred[5]);
                            });
                            
                            //Adicion 
                            let arregloSumAd = this.cuentasCcpetUsadasAd.filter(elementSumAd => 
                                (elementSumAd[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var totalAd = 0;
                            arregloSumAd.forEach(elementSumaAd => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                totalAd = parseFloat(totalAd) + parseFloat(elementSumaAd[5]);
                            });

                            //Reduccion 
                            let arregloSumRed = this.cuentasCcpetUsadasRed.filter(elementSumRed => 
                                (elementSumRed[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var totalRed = 0;
                            arregloSumRed.forEach(elementSumaRed => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                totalRed = parseFloat(totalRed) + parseFloat(elementSumaRed[5]);
                            });

                            //CDPS
                            let arregloSumCdp = this.cuentasCcpetUsadasCdp.filter(elementSumCdp => 
                                (elementSumCdp[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var totalCdp = 0;
                            arregloSumCdp.forEach(elementSumaCdp => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                totalCdp = parseFloat(totalCdp) + parseFloat(elementSumaCdp[5]);
                            });

                            //RPS
                            let arregloSumRp = this.cuentasCcpetUsadasRp.filter(elementSumRp => 
                                (elementSumRp[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var totalRp = 0;
                            arregloSumRp.forEach(elementSumaRp => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                totalRp = parseFloat(totalRp) + parseFloat(elementSumaRp[5]);
                            });

                            //CXPS
                            let arregloSumCxp = this.cuentasCcpetUsadasCxp.filter(elementSumCxp => 
                                (elementSumCxp[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var totalCxp = 0;
                            arregloSumCxp.forEach(elementSumaCxp => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                totalCxp = parseFloat(totalCxp) + parseFloat(elementSumaCxp[5]);
                            });

                            //EGRESOS

                            let arregloSumEgreso = this.cuentasCcpetUsadasEgreso.filter(elementSumEgreso => 
                                (elementSumEgreso[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var totalEgreso = 0;
                            arregloSumEgreso.forEach(elementSumaEgreso => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                totalEgreso = parseFloat(totalEgreso) + parseFloat(elementSumaEgreso[5]);
                            });

                            var def = 0;
                            var Saldo = 0;

                            def = parseFloat(total) + parseFloat(totalAd) - parseFloat(totalRed) + parseFloat(totalCred) - parseFloat(totalContraCred);
                            Saldo = parseFloat(def) - parseFloat(totalCdp);

                            total = Number(total.toFixed(2));
                            totalAd = Number(totalAd.toFixed(2));
                            totalRed = Number(totalRed.toFixed(2));
                            totalCred = Number(totalCred.toFixed(2));
                            totalContraCred = Number(totalContraCred.toFixed(2));
                            def = Number(def.toFixed(2));
                            totalCdp = Number(totalCdp.toFixed(2));
                            totalRp = Number(totalRp.toFixed(2));
                            totalCxp = Number(totalCxp.toFixed(2));
                            

                            totalEgreso = Number(totalEgreso.toFixed(2));
                            Saldo = Number(Saldo.toFixed(2));
                            //total = Math.round10(total, 2);
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(total));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalAd));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRed));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCred));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalContraCred));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(def));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCdp));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRp));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCxp));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalEgreso));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(Saldo));
                            ramas.push(Saldo);
                            
                        }
                        
                        this.arbolFuncionamiento.push(ramas);
                    }else{
                        
                        resultArbolFuente = this.arbolFuncionamiento.find(cuentaArbol => (cuentaArbol[0] == element[0] && cuentaArbol[3] == element[1] && cuentaArbol[4] == element[2] && cuentaArbol[5] == element[3] && cuentaArbol[6] == element[4]));
                        if(resultArbolFuente == undefined){
                            
                            if(resultadoBusqueda[6] == 'C'){
                                var ramas = [];
                                ramas.push(resultadoBusqueda[1]);
                                ramas.push(resultadoBusqueda[2]);
                                ramas.push(resultadoBusqueda[6]);
                                ramas.push(element[1]);
                                ramas.push(element[2]);
                                ramas.push(element[3]);
                                ramas.push(element[4]);
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                

                                this.arbolFuncionamiento.push(ramas);
                            }
                        }
                    }
                    restante += elementNiv.descontar;
                });
                
            });

            
            
            this.cuentasCcpetUsadasAd.forEach(element => {

                var resultado = this.cuentasCcpet.find( cuenta => cuenta[1] === element[0] );
                //console.log(ordenPorNiveles[0]);
                var niveles = ordenPorNiveles.filter(niv => niv.nivel <= resultado[4]);
                
                var restante = 0;
                niveles.forEach(elementNiv => {
                    var resultArbol = [];
                    var largo =  resultado[1].length-restante;
                    
                    var cuentaABuscar = resultado[1].substring(0, largo);
                    
                    var resultadoBusqueda = this.cuentasCcpet.find( cuenta => cuenta[1] === cuentaABuscar );
                    
                    resultArbol = this.arbolFuncionamiento.find(cuentaArbol => cuentaArbol[0] == resultadoBusqueda[1]);

                    if(resultArbol == undefined){
                        var ramas = [];
                        ramas.push(resultadoBusqueda[1]);
                        ramas.push(resultadoBusqueda[2]);
                        ramas.push(resultadoBusqueda[6]);
                        if(resultadoBusqueda[6] == 'C'){
                            ramas.push(element[1]);
                            ramas.push(element[2]);
                            ramas.push(element[3]);
                            ramas.push(element[4]);
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));

                        }else{

                            largoCuenta = resultadoBusqueda[1].length;
                            let arregloSum = this.cuentasCcpetUsadasAd.filter(elementSum => 
                                (elementSum[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var total = 0;
                            arregloSum.forEach(elementSuma => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                total = parseFloat(total) + parseFloat(elementSuma[5]);
                            });
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(total));
                        }
                        
                        this.arbolFuncionamiento.push(ramas);
                    }else{

                        resultArbolFuente = this.arbolFuncionamiento.find(cuentaArbol => (cuentaArbol[0] == element[0] && cuentaArbol[3] == element[1] && cuentaArbol[4] == element[2] && cuentaArbol[5] == element[3] && cuentaArbol[6] == element[4]));
                        if(resultArbolFuente == undefined){
                            
                            if(resultadoBusqueda[6] == 'C'){
                                var ramas = [];
                                ramas.push(resultadoBusqueda[1]);
                                ramas.push(resultadoBusqueda[2]);
                                ramas.push(resultadoBusqueda[6]);
                                ramas.push(element[1]);
                                ramas.push(element[2]);
                                ramas.push(element[3]);
                                ramas.push(element[4]);
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                
                                
                                this.arbolFuncionamiento.push(ramas);
                            }
                        }else{
                            this.arbolFuncionamiento.forEach((elementAd, index) => {

                                if(elementAd[0] == resultadoBusqueda[1] && elementAd[3] == element[1] && elementAd[4] == element[2] && elementAd[5] == element[3] && elementAd[6] == element[4]){
                                    
                                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                }else{
                                    
                                    //this.arbolFuncionamiento[index].push(0);
                                }
                                
                                
                            });
                        }
                    }
                    restante += elementNiv.descontar;
                });
                
            });

            this.arbolFuncionamiento.forEach((elemnt, index) => {
                if(elemnt[2] == 'C'){
                    var cant = 9 - elemnt.length;
                    if(cant>=0){
                        while(cant != 0){
                            this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            cant-=1;
                        }
                    }
                }
            });

            this.cuentasCcpetUsadasRed.forEach(element => {

                var resultado = this.cuentasCcpet.find( cuenta => cuenta[1] === element[0] );
                //console.log(ordenPorNiveles[0]);
                var niveles = ordenPorNiveles.filter(niv => niv.nivel <= resultado[4]);
                
                var restante = 0;
                niveles.forEach(elementNiv => {
                    var resultArbol = [];
                    var largo =  resultado[1].length-restante;
                    
                    var cuentaABuscar = resultado[1].substring(0, largo);
                    
                    var resultadoBusqueda = this.cuentasCcpet.find( cuenta => cuenta[1] === cuentaABuscar );
                    
                    resultArbol = this.arbolFuncionamiento.find(cuentaArbol => cuentaArbol[0] == resultadoBusqueda[1]);

                    if(resultArbol == undefined){
                        var ramas = [];
                        ramas.push(resultadoBusqueda[1]);
                        ramas.push(resultadoBusqueda[2]);
                        ramas.push(resultadoBusqueda[6]);
                        if(resultadoBusqueda[6] == 'C'){
                            ramas.push(element[1]);
                            ramas.push(element[2]);
                            ramas.push(element[3]);
                            ramas.push(element[4]);
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));

                        }else{

                            largoCuenta = resultadoBusqueda[1].length;
                            let arregloSum = this.cuentasCcpetUsadasAd.filter(elementSum => 
                                (elementSum[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var total = 0;
                            arregloSum.forEach(elementSuma => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                total = parseFloat(total) + parseFloat(elementSuma[5]);
                            });
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(total));
                        }
                        
                        this.arbolFuncionamiento.push(ramas);
                    }else{

                        resultArbolFuente = this.arbolFuncionamiento.find(cuentaArbol => (cuentaArbol[0] == element[0] && cuentaArbol[3] == element[1] && cuentaArbol[4] == element[2] && cuentaArbol[5] == element[3] && cuentaArbol[6] == element[4]));
                        if(resultArbolFuente == undefined){
                            
                            if(resultadoBusqueda[6] == 'C'){
                                var ramas = [];
                                ramas.push(resultadoBusqueda[1]);
                                ramas.push(resultadoBusqueda[2]);
                                ramas.push(resultadoBusqueda[6]);
                                ramas.push(element[1]);
                                ramas.push(element[2]);
                                ramas.push(element[3]);
                                ramas.push(element[4]);
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                
                                
                                this.arbolFuncionamiento.push(ramas);
                            }
                        }else{
                            this.arbolFuncionamiento.forEach((elementAd, index) => {

                                if(elementAd[0] == resultadoBusqueda[1] && elementAd[3] == element[1] && elementAd[4] == element[2] && elementAd[5] == element[3] && elementAd[6] == element[4]){
                                    
                                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                }else{
                                    
                                    //this.arbolFuncionamiento[index].push(0);
                                }
                                
                                
                            });
                        }
                    }
                    restante += elementNiv.descontar;
                });
                
            });

            this.arbolFuncionamiento.forEach((elemnt, index) => {
                if(elemnt[2] == 'C'){
                    var cant = 10 - elemnt.length;
                    if(cant>=0){
                        while(cant != 0){
                            this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            cant-=1;
                        }
                    }
                }
            });


            this.cuentasCcpetUsadasCred.forEach(element => {

                var resultado = this.cuentasCcpet.find( cuenta => cuenta[1] === element[0] );
                //console.log(ordenPorNiveles[0]);
                var niveles = ordenPorNiveles.filter(niv => niv.nivel <= resultado[4]);
                
                var restante = 0;
                niveles.forEach(elementNiv => {
                    var resultArbol = [];
                    var largo =  resultado[1].length-restante;
                    
                    var cuentaABuscar = resultado[1].substring(0, largo);
                    
                    var resultadoBusqueda = this.cuentasCcpet.find( cuenta => cuenta[1] === cuentaABuscar );
                    
                    
                    resultArbol = this.arbolFuncionamiento.find(cuentaArbol => cuentaArbol[0] == resultadoBusqueda[1]);
                    //console.log(this.arbolFuncionamiento);
                    if(resultArbol == undefined){
                        var ramas = [];
                        ramas.push(resultadoBusqueda[1]);
                        ramas.push(resultadoBusqueda[2]);
                        ramas.push(resultadoBusqueda[6]);
                        if(resultadoBusqueda[6] == 'C'){
                            ramas.push(element[1]);
                            ramas.push(element[2]);
                            ramas.push(element[3]);
                            ramas.push(element[4]);
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));

                        }else{

                            largoCuenta = resultadoBusqueda[1].length;
                            let arregloSum = this.cuentasCcpetUsadasCred.filter(elementSum => 
                                (elementSum[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var total = 0;
                            arregloSum.forEach(elementSuma => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                total = parseFloat(total) + parseFloat(elementSuma[5]);
                            });
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(total));
                        }
                        
                        this.arbolFuncionamiento.push(ramas);
                    }else{
                        
                        resultArbolFuente = this.arbolFuncionamiento.find(cuentaArbol => (cuentaArbol[0] == element[0] && cuentaArbol[3] == element[1] && cuentaArbol[4] == element[2] && cuentaArbol[5] == element[3] && cuentaArbol[6] == element[4]));
                        if(resultArbolFuente == undefined){
                            
                            if(resultadoBusqueda[6] == 'C'){
                                var ramas = [];
                                ramas.push(resultadoBusqueda[1]);
                                ramas.push(resultadoBusqueda[2]);
                                ramas.push(resultadoBusqueda[6]);
                                ramas.push(element[1]);
                                ramas.push(element[2]);
                                ramas.push(element[3]);
                                ramas.push(element[4]);
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                

                                this.arbolFuncionamiento.push(ramas);
                            }
                        }else{
                            this.arbolFuncionamiento.forEach((elementCred, index) => {

                                if(elementCred[0] == resultadoBusqueda[1] && elementCred[3] == element[1] && elementCred[4] == element[2] && elementCred[5] == element[3] && elementCred[6] == element[4]){
                                    
                                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                }else{
                                    
                                    //this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                }
                                
                                
                            });
                        }
                    }
                    restante += elementNiv.descontar;
                });
                
            });

            this.arbolFuncionamiento.forEach((elemnt, index) => {
                if(elemnt[2] == 'C'){
                    var cant = 11 - elemnt.length;
                    if(cant>=0){
                        while(cant != 0){
                            this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            cant-=1;
                        }
                    }
                }
            });

            this.cuentasCcpetUsadasContraCred.forEach(element => {

                var resultado = this.cuentasCcpet.find( cuenta => cuenta[1] === element[0] );
                //console.log(ordenPorNiveles[0]);
                var niveles = ordenPorNiveles.filter(niv => niv.nivel <= resultado[4]);
                
                var restante = 0;
                niveles.forEach(elementNiv => {
                    var resultArbol = [];
                    var largo =  resultado[1].length-restante;
                    
                    var cuentaABuscar = resultado[1].substring(0, largo);
                    
                    var resultadoBusqueda = this.cuentasCcpet.find( cuenta => cuenta[1] === cuentaABuscar );
                    
                    resultArbol = this.arbolFuncionamiento.find(cuentaArbol => cuentaArbol[0] == resultadoBusqueda[1]);
                    //console.log(this.arbolFuncionamiento);
                    if(resultArbol == undefined){
                        var ramas = [];
                        ramas.push(resultadoBusqueda[1]);
                        ramas.push(resultadoBusqueda[2]);
                        ramas.push(resultadoBusqueda[6]);
                        if(resultadoBusqueda[6] == 'C'){
                            
                            ramas.push(element[1]);
                            ramas.push(element[2]);
                            ramas.push(element[3]);
                            ramas.push(element[4]);
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));

                        }else{

                            largoCuenta = resultadoBusqueda[1].length;
                            let arregloSum = this.cuentasCcpetUsadasContraCred.filter(elementSum => 
                                (elementSum[0].substring(0, largoCuenta) == resultadoBusqueda[1])
                            );
                            var total = 0;
                            arregloSum.forEach(elementSuma => {
                                //total += elementSuma.reduce((a, b) => a + b);
                                total = parseFloat(total) + parseFloat(elementSuma[5]);
                            });
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push('');
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(total));
                        }
                        
                        this.arbolFuncionamiento.push(ramas);
                    }else{
                        
                        resultArbolFuente = this.arbolFuncionamiento.find(cuentaArbol => (cuentaArbol[0] == element[0] && cuentaArbol[3] == element[1] && cuentaArbol[4] == element[2] && cuentaArbol[5] == element[3] && cuentaArbol[6] == element[4]));
                        if(resultArbolFuente == undefined){
                            
                            if(resultadoBusqueda[6] == 'C'){
                                var ramas = [];
                                ramas.push(resultadoBusqueda[1]);
                                ramas.push(resultadoBusqueda[2]);
                                ramas.push(resultadoBusqueda[6]);
                                ramas.push(element[1]);
                                ramas.push(element[2]);
                                ramas.push(element[3]);
                                ramas.push(element[4]);
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                

                                this.arbolFuncionamiento.push(ramas);
                            }
                        }else{
                            this.arbolFuncionamiento.forEach((elementCred, index) => {

                                if(elementCred[0] == resultadoBusqueda[1] && elementCred[3] == element[1] && elementCred[4] == element[2] && elementCred[5] == element[3] && elementCred[6] == element[4]){
                                    
                                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                                }else{
                                    
                                    //this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                }
                                
                                
                            });
                        }
                    }
                    restante += elementNiv.descontar;
                });
                
            });

            this.arbolFuncionamiento.forEach((elemnt, index) => {
                if(elemnt[2] == 'C'){
                    var cant = 12 - elemnt.length;
                    if(cant>=0){
                        while(cant != 0){
                            this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            cant-=1;
                        }
                    }
                }
            });

            /* this.arbolFuncionamiento.forEach((elemnt, index) => {
                if(elemnt.length == 8){
                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                }
                if(elemnt[2] == 'C'){
                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                }
                
            }); */


            this.arbolFuncionamiento.forEach((element, index) => {
                var def = 0;
                if(element[2] == 'C'){

                    if(typeof element[7] == 'string'){
                        
                        var inicial = this.quitarPesosYComas(element[7]);
                    }else{
                        var inicial = this.quitarPesosYComas(element[7].toString());
                    }

                    if(typeof element[8] == 'string'){
                        var adicion = this.quitarPesosYComas(element[8]);
                    }else{
                        var adicion = this.quitarPesosYComas(element[8].toString());
                    }


                    if(typeof element[9] == 'string'){
                        var reduccion = this.quitarPesosYComas(element[9]);
                    }else{
                        var reduccion = this.quitarPesosYComas(element[9].toString());
                    }

                    if(typeof element[10] == 'string'){
                        var credito = this.quitarPesosYComas(element[10]);
                    }else{
                        var credito = this.quitarPesosYComas(element[10]);
                    }

                    
                    if(typeof element[11] == 'string'){
                        var contracredito = this.quitarPesosYComas(element[11]);
                    }else{

                        var contracredito = this.quitarPesosYComas(element[11]);
                    }
                    
                    
                    def = parseFloat(inicial) + parseFloat(adicion) - parseFloat(reduccion) + parseFloat(credito) - parseFloat(contracredito);
                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(def));
                }
                

            });

            //CDPs
            this.cuentasCcpetUsadasCdp.forEach(element => {

                this.arbolFuncionamiento.forEach((elementCdp, index) => {

                    if(elementCdp[0] == element[0] && elementCdp[3] == element[1] && elementCdp[4] == element[2] && elementCdp[5] == element[3] && elementCdp[6] == element[4]){

                        var cant = 13 - this.arbolFuncionamiento[index].length;
                        if(cant>=0){
                            while(cant != 0){
                                this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                cant-=1;
                            }
                            this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                        }
                        
                    }
                });
                
            });
            
            //RPs
            this.cuentasCcpetUsadasRp.forEach(element => {

                this.arbolFuncionamiento.forEach((elementRp, index) => {

                    if(elementRp[0] == element[0] && elementRp[3] == element[1] && elementRp[4] == element[2] && elementRp[5] == element[3] && elementRp[6] == element[4]){

                        var cant = 14 - this.arbolFuncionamiento[index].length;
                        if(cant>=0){
                            while(cant != 0){
                                this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                cant-=1;
                            }
                            this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                        }
                        
                    }
                });
                
            });
            
            //Cxps
            
            const miArraySinDuplicados = this.cuentasCcpetUsadasCxp.reduce((acumulador, valorActual) => {
                const elementoYaExiste = acumulador.find(elemento => (elemento[0] === valorActual[0] && elemento[1] === valorActual[1] && elemento[2] === valorActual[2] && elemento[3] === valorActual[3] && elemento[4] === valorActual[4]));
                if (elementoYaExiste) {
                    return acumulador.map((elemento) => {
                        if (elemento[0] === valorActual[0] && elemento[1] === valorActual[1] && elemento[2] === valorActual[2] && elemento[3] === valorActual[3] && elemento[4] === valorActual[4]) {
                            return {
                            ...elemento,
                            5: Number(elemento[5]) + Number(valorActual[5])
                            }
                        }
                        return elemento;
                    });
                }
        
                return [...acumulador, valorActual];
            }, []);
            
            miArraySinDuplicados.forEach(element => {
                
                this.arbolFuncionamiento.forEach((elementCxp, index) => {
                    
                    if(elementCxp[0] == element[0] && elementCxp[3] == element[1] && elementCxp[4] == element[2] && elementCxp[5] == element[3] && elementCxp[6] == element[4]){
                        var cant = 15 - this.arbolFuncionamiento[index].length;
                        if(cant>=0){
                            while(cant != 0){
                                this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                cant-=1;
                            }
                        }
                        
                        this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                    }
                });
                
            });
            
            //Egresos
            /* console.log(this.cuentasCcpetUsadasEgreso); */
            const miArraySinDuplicadosEgresos = this.cuentasCcpetUsadasEgreso.reduce((acumulador, valorActual) => {
                const elementoYaExiste = acumulador.find(elemento => (elemento[0] === valorActual[0] && elemento[1] === valorActual[1] && elemento[2] === valorActual[2] && elemento[3] === valorActual[3] && elemento[4] === valorActual[4]));
                if (elementoYaExiste) {
                    return acumulador.map((elemento) => {
                        if (elemento[0] === valorActual[0] && elemento[1] === valorActual[1] && elemento[2] === valorActual[2] && elemento[3] === valorActual[3] && elemento[4] === valorActual[4]) {
                            return {
                            ...elemento,
                            5: Number(elemento[5]) + Number(valorActual[5])
                            }
                        }
                        return elemento;
                    });
                }
        
                return [...acumulador, valorActual];
            }, []);
            /* console.log(miArraySinDuplicadosEgresos); */
            miArraySinDuplicadosEgresos.forEach(element => {

                this.arbolFuncionamiento.forEach((elementEgreso, index) => {

                    if(elementEgreso[0] == element[0] && elementEgreso[3] == element[1] && elementEgreso[4] == element[2] && elementEgreso[5] == element[3] && elementEgreso[6] == element[4]){
                        var cant = 16 - this.arbolFuncionamiento[index].length;
                        if(cant>=0){
                            while(cant != 0){
                                this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                                cant-=1;
                            }
                            this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(element[5]));
                        }
                        
                        
                    }
                });
                
            });

            this.arbolFuncionamiento.forEach((elemnt, index) => {
                if(elemnt[2] == 'C'){
                    var cant = 17 - elemnt.length;
                    if(cant>=0){
                        while(cant != 0){
                            this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(0));
                            cant-=1;
                        }
                    }
                }
            });
            
            this.arbolFuncionamiento.forEach((element, index) => {
                var saldo = 0;
                if(element[2] == 'C'){
                    var definitivo = this.quitarPesosYComas(element[12]);
                    var cdps = this.quitarPesosYComas(element[13]);
                    saldo = parseFloat(definitivo) - parseFloat(cdps);
                    this.arbolFuncionamiento[index].push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(saldo));

                    this.arbolFuncionamiento[index].push(saldo);

                }
                

            });

            this.arbolFuncionamiento.sort();


            this.cuentasCcpetUsadasProy.forEach(element => {

                var resultArbol = [];
                resultArbol = this.arbolInversion.find(cuentaArbol => cuentaArbol[0] == element[2]);
                if(resultArbol == undefined){

                    var ramas = [];
                    ramas.push(element[2]);

                    this.nombreSectores.forEach(function logArrayElements(elementSec, index, array) {
                        if(elementSec[0] == element[2]){
                            ramas.push('Sector: ' + elementSec[1].toLowerCase());
                        }
                    });
                    ramas.push('A');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');

                    //Inicial
                    var totalIniInv = 0;
                    this.cuentasCcpetUsadasIniInv.forEach(elementIniInv => {
                        if(elementIniInv[4].substring(0, 2) == element[2]){
                            totalIniInv = parseFloat(totalIniInv) + parseFloat(elementIniInv[5]) + parseFloat(elementIniInv[6]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalIniInv));

                    //Adicion
                    var totalAdInv = 0;
                    this.cuentasCcpetUsadasAdInv.forEach(elementAdInv => {
                        if(elementAdInv[4].substring(0, 2) == element[2]){
                            totalAdInv = parseFloat(totalAdInv) + parseFloat(elementAdInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalAdInv));

                    

                    //Reduccion

                    var totalRedInv = 0;

                    this.cuentasCcpetUsadasRedInv.forEach(elementRedInv => {
                        if(elementRedInv[4].substring(0, 2) == element[2]){
                            totalRedInv = parseFloat(totalRedInv) + parseFloat(elementRedInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRedInv));

                    //Credito

                    //Traslado Cred
                    var totalCredInv = 0;
                    this.cuentasCcpetUsadasTrasladoCredInv.forEach(elementCredInv => {
                        if(elementCredInv[4].substring(0, 2) == element[2]){
                            totalCredInv = parseFloat(totalCredInv) + parseFloat(elementCredInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCredInv));

                    //Contracredito

                    var totalContraInv = 0;

                    this.cuentasCcpetUsadasTrasladoContraCredInv.forEach(elementContraCredInv => {
                        if(elementContraCredInv[4].substring(0, 2) == element[2]){
                            totalContraInv = parseFloat(totalContraInv) + parseFloat(elementContraCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalContraInv));

                    var totalInv = totalIniInv + totalAdInv - totalRedInv + totalCredInv - totalContraInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalInv));

                    //Cdp Inversion
                    var totalCdpInv = 0;
                    this.cuentasCcpetUsadasCdpInv.forEach(elementCdpInv => {
                        if(elementCdpInv[4].substring(0, 2) == element[2]){
                            totalCdpInv = parseFloat(totalCdpInv) + parseFloat(elementCdpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCdpInv));

                    //Rp Inversion
                    var totalRpInv = 0;
                    this.cuentasCcpetUsadasRpInv.forEach(elementRpInv => {
                        if(elementRpInv[4].substring(0, 2) == element[2]){
                            totalRpInv = parseFloat(totalRpInv) + parseFloat(elementRpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRpInv));

                    //Cxp Inversion
                    var totalCxpInv = 0;
                    this.cuentasCcpetUsadasCxpInv.forEach(elementCxpInv => {
                        if(elementCxpInv[4].substring(0, 2) == element[2]){
                            totalCxpInv = parseFloat(totalCxpInv) + parseFloat(elementCxpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCxpInv));

                    //Egreso Inversion
                    var totalEgresoInv = 0;
                    this.cuentasCcpetUsadasEgresoInv.forEach(elementEgresoInv => {
                        if(elementEgresoInv[4].substring(0, 2) == element[2]){
                            totalEgresoInv = parseFloat(totalEgresoInv) + parseFloat(elementEgresoInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalEgresoInv));

                    var saldoInv = totalInv - totalCdpInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(saldoInv));

                    ramas.push(saldoInv);

                    this.arbolInversion.push(ramas);
                }

                var resultArbol = [];
                resultArbol = this.arbolInversion.find(cuentaArbol => cuentaArbol[0] == element[3]);
                if(resultArbol == undefined){

                    var ramas = [];
                    ramas.push(element[3]);
                    this.nombreProgramas.forEach(function logArrayElements(elementProg, index, array) {
                        if(elementProg[0] == element[3]){
                            ramas.push('Programa: ' + elementProg[1].toLowerCase());
                        }
                    });
                    ramas.push('A');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');
                    /* ramas.push(resultadoBusqueda[2]);
                    ramas.push(resultadoBusqueda[6]); */
                    //console.log(this.cuentasCcpetUsadasIniInv);

                    //Inicial
                    var totalIniInv = 0;
                    this.cuentasCcpetUsadasIniInv.forEach(elementIniInv => {
                        if(elementIniInv[4].substring(0, 4) == element[3]){
                            totalIniInv = parseFloat(totalIniInv) + parseFloat(elementIniInv[5]) + parseFloat(elementIniInv[6]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalIniInv));

                    //Adicion
                    var totalAdInv = 0;
                    this.cuentasCcpetUsadasAdInv.forEach(elementAdInv => {
                        if(elementAdInv[4].substring(0, 4) == element[3]){
                            totalAdInv = parseFloat(totalAdInv) + parseFloat(elementAdInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalAdInv));

                    //Reduccion

                    var totalRedInv = 0;

                    this.cuentasCcpetUsadasRedInv.forEach(elementRedInv => {
                        if(elementRedInv[4].substring(0, 4) == element[3]){
                            totalRedInv = parseFloat(totalRedInv) + parseFloat(elementRedInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRedInv));

                    //Credito

                    var totalCredInv = 0;

                    this.cuentasCcpetUsadasTrasladoCredInv.forEach(elementCredInv => {
                        if(elementCredInv[4].substring(0, 4) == element[3]){
                            totalCredInv = parseFloat(totalCredInv) + parseFloat(elementCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCredInv));

                    //Contracredito

                    var totalContraInv = 0;

                    this.cuentasCcpetUsadasTrasladoContraCredInv.forEach(elementContraCredInv => {
                        if(elementContraCredInv[4].substring(0, 4) == element[3]){
                            totalContraInv = parseFloat(totalContraInv) + parseFloat(elementContraCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalContraInv));

                    var totalInv = totalIniInv + totalAdInv - totalRedInv + totalCredInv - totalContraInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalIniInv));


                    //Cdp Inversion
                    var totalCdpInv = 0;
                    this.cuentasCcpetUsadasCdpInv.forEach(elementCdpInv => {
                        if(elementCdpInv[4].substring(0, 4) == element[3]){
                            totalCdpInv = parseFloat(totalCdpInv) + parseFloat(elementCdpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCdpInv));

                    //Rp Inversion
                    var totalRpInv = 0;
                    this.cuentasCcpetUsadasRpInv.forEach(elementRpInv => {
                        if(elementRpInv[4].substring(0, 4) == element[3]){
                            totalRpInv = parseFloat(totalRpInv) + parseFloat(elementRpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRpInv));

                    //Cxp Inversion
                    var totalCxpInv = 0;
                    this.cuentasCcpetUsadasCxpInv.forEach(elementCxpInv => {
                        if(elementCxpInv[4].substring(0, 4) == element[3]){
                            totalCxpInv = parseFloat(totalCxpInv) + parseFloat(elementCxpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCxpInv));

                    //Egreso Inversion
                    var totalEgresoInv = 0;
                    this.cuentasCcpetUsadasEgresoInv.forEach(elementEgresoInv => {
                        if(elementEgresoInv[4].substring(0, 4) == element[3]){
                            totalEgresoInv = parseFloat(totalEgresoInv) + parseFloat(elementEgresoInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalEgresoInv));

                    var saldoInv = totalInv - totalCdpInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(saldoInv));

                    ramas.push(saldoInv);

                    this.arbolInversion.push(ramas);
                }

                var resultArbol = [];
                subprograma = '';
                subprograma = element[3]+''+element[4];
                resultArbol = this.arbolInversion.find(cuentaArbol => cuentaArbol[0] == subprograma);
                if(resultArbol == undefined){
                    var ramas = [];
                    ramas.push(subprograma);
                    this.nombreSubProgramas.forEach(function logArrayElements(elementSubProg, index, array) {
                        if(elementSubProg[0] == element[4]){
                            ramas.push('Subprograma: ' + elementSubProg[1].toLowerCase());
                        }
                    });
                    ramas.push('A');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');

                    var totalIniInv = 0;
                    this.cuentasCcpetUsadasIniInv.forEach(elementIniInv => {
                        if(elementIniInv[4].substring(0, 4) == element[3]){
                            totalIniInv = parseFloat(totalIniInv) + parseFloat(elementIniInv[5]) + parseFloat(elementIniInv[6]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalIniInv));

                    //Adicion
                    var totalAdInv = 0;
                    this.cuentasCcpetUsadasAdInv.forEach(elementAdInv => {
                        if(elementAdInv[4].substring(0, 4) == element[3]){
                            totalAdInv = parseFloat(totalAdInv) + parseFloat(elementAdInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalAdInv));

                    //Reduccion

                    var totalRedInv = 0;

                    this.cuentasCcpetUsadasRedInv.forEach(elementRedInv => {
                        if(elementRedInv[4].substring(0, 4) == element[3]){
                            totalRedInv = parseFloat(totalRedInv) + parseFloat(elementRedInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRedInv));

                    //Credito

                    var totalCredInv = 0;

                    this.cuentasCcpetUsadasTrasladoCredInv.forEach(elementCredInv => {
                        if(elementCredInv[4].substring(0, 4) == element[3]){
                            totalCredInv = parseFloat(totalCredInv) + parseFloat(elementCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCredInv));

                    //Contracredito

                    var totalContraInv = 0;

                    this.cuentasCcpetUsadasTrasladoContraCredInv.forEach(elementContraCredInv => {
                        if(elementContraCredInv[4].substring(0, 4) == element[3]){
                            totalContraInv = parseFloat(totalContraInv) + parseFloat(elementContraCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalContraInv));


                    /* ramas.push(totalContraInv); */

                    var totalInv = totalIniInv + totalAdInv - totalRedInv + totalCredInv - totalContraInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalInv));


                    //Cdp Inversion
                    var totalCdpInv = 0;
                    this.cuentasCcpetUsadasCdpInv.forEach(elementCdpInv => {
                        if(elementCdpInv[4].substring(0, 4) == element[3]){
                            totalCdpInv = parseFloat(totalCdpInv) + parseFloat(elementCdpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCdpInv));

                    //Rp Inversion
                    var totalRpInv = 0;
                    this.cuentasCcpetUsadasRpInv.forEach(elementRpInv => {
                        if(elementRpInv[4].substring(0, 4) == element[3]){
                            totalRpInv = parseFloat(totalRpInv) + parseFloat(elementRpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRpInv));

                    //Cxp Inversion
                    var totalCxpInv = 0;
                    this.cuentasCcpetUsadasCxpInv.forEach(elementCxpInv => {
                        if(elementCxpInv[4].substring(0, 4) == element[3]){
                            totalCxpInv = parseFloat(totalCxpInv) + parseFloat(elementCxpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCxpInv));

                    //Egreso Inversion
                    var totalEgresoInv = 0;
                    this.cuentasCcpetUsadasEgresoInv.forEach(elementEgresoInv => {
                        if(elementEgresoInv[4].substring(0, 4) == element[3]){
                            totalEgresoInv = parseFloat(totalEgresoInv) + parseFloat(elementEgresoInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalEgresoInv));

                    var saldoInv = totalInv - totalCdpInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(saldoInv));

                    ramas.push(saldoInv);

                    this.arbolInversion.push(ramas);
                }

                var resultArbol = [];
                resultArbol = this.arbolInversion.find(cuentaArbol => cuentaArbol[0] == element[5]);
                if(resultArbol == undefined){

                    var ramas = [];
                    ramas.push(element[5]);
                    this.nombreProductos.forEach(function logArrayElements(elementProducto, index, array) {
                        if(elementProducto[0] == element[5]){
                            ramas.push('Producto: ' + elementProducto[1].toLowerCase());
                        }
                    });
                    ramas.push('A');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');

                    //Inicial
                    var totalIniInv = 0;
                    this.cuentasCcpetUsadasIniInv.forEach(elementIniInv => {
                        if(elementIniInv[4].substring(0, 7) == element[5]){
                            totalIniInv = parseFloat(totalIniInv) + parseFloat(elementIniInv[5]) + parseFloat(elementIniInv[6]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalIniInv));

                    //Adicion
                    var totalAdInv = 0;
                    this.cuentasCcpetUsadasAdInv.forEach(elementAdInv => {
                        if(elementAdInv[4].substring(0, 7) == element[5]){
                            totalAdInv = parseFloat(totalAdInv) + parseFloat(elementAdInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalAdInv));

                    //Reduccion

                    var totalRedInv = 0;

                    this.cuentasCcpetUsadasRedInv.forEach(elementRedInv => {
                        if(elementRedInv[4].substring(0, 7) == element[5]){
                            totalRedInv = parseFloat(totalRedInv) + parseFloat(elementRedInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRedInv));

                    //Credito

                    var totalCredInv = 0;
                    //
                    this.cuentasCcpetUsadasTrasladoCredInv.forEach(elementCredInv => {
                        if(elementCredInv[4].substring(0, 7) == element[5]){
                            
                            totalCredInv = parseFloat(totalCredInv) + parseFloat(elementCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCredInv));

                    //Contracredito

                    var totalContraInv = 0;

                    this.cuentasCcpetUsadasTrasladoContraCredInv.forEach(elementContraCredInv => {
                        if(elementContraCredInv[4].substring(0, 7) == element[5]){
                            
                            totalContraInv = parseFloat(totalContraInv) + parseFloat(elementContraCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalContraInv));

                    var totalInv = totalIniInv + totalAdInv - totalRedInv + totalCredInv - totalContraInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalInv));


                    //Cdp Inversion
                    var totalCdpInv = 0;
                    this.cuentasCcpetUsadasCdpInv.forEach(elementCdpInv => {
                        if(elementCdpInv[4].substring(0, 7) == element[5]){
                            totalCdpInv = parseFloat(totalCdpInv) + parseFloat(elementCdpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCdpInv));

                    //Rp Inversion
                    var totalRpInv = 0;
                    this.cuentasCcpetUsadasRpInv.forEach(elementRpInv => {
                        if(elementRpInv[4].substring(0, 7) == element[5]){
                            totalRpInv = parseFloat(totalRpInv) + parseFloat(elementRpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRpInv));

                    //Cxp Inversion
                    var totalCxpInv = 0;
                    this.cuentasCcpetUsadasCxpInv.forEach(elementCxpInv => {
                        if(elementCxpInv[4].substring(0, 7) == element[5]){
                            totalCxpInv = parseFloat(totalCxpInv) + parseFloat(elementCxpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCxpInv));

                    //Egreso Inversion
                    var totalEgresoInv = 0;
                    this.cuentasCcpetUsadasEgresoInv.forEach(elementEgresoInv => {
                        if(elementEgresoInv[4].substring(0, 7) == element[5]){
                            totalEgresoInv = parseFloat(totalEgresoInv) + parseFloat(elementEgresoInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalEgresoInv));

                    var saldoInv = totalInv - totalCdpInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(saldoInv));

                    ramas.push(saldoInv);

                    this.arbolInversion.push(ramas);
                }

                var resultArbol = [];
                resultArbol = this.arbolInversion.find(cuentaArbol => cuentaArbol[0] == element[6]);
                if(resultArbol == undefined){

                    var ramas = [];
                    ramas.push(element[6]);
                    this.nombreProgramatico.forEach(function logArrayElements(elementProgramatico, index, array) {
                        if(elementProgramatico[0] == element[6]){
                            ramas.push('Programatico: ' + elementProgramatico[1].toLowerCase());
                        }
                    });
                    ramas.push('A');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');
                    ramas.push('');

                    //Inicial
                    var totalIniInv = 0;
                    this.cuentasCcpetUsadasIniInv.forEach(elementIniInv => {
                        if(elementIniInv[4] == element[6]){
                            totalIniInv = parseFloat(totalIniInv) + parseFloat(elementIniInv[5]) + parseFloat(elementIniInv[6]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalIniInv));

                    //Adicion
                    var totalAdInv = 0;
                    this.cuentasCcpetUsadasAdInv.forEach(elementAdInv => {
                        if(elementAdInv[4] == element[6]){
                            totalAdInv = parseFloat(totalAdInv) + parseFloat(elementAdInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalAdInv));

                    //Reduccion

                    var totalRedInv = 0;

                    this.cuentasCcpetUsadasRedInv.forEach(elementRedInv => {
                        if(elementRedInv[4] == element[6]){
                            totalRedInv = parseFloat(totalRedInv) + parseFloat(elementRedInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRedInv));

                    //Credito

                    var totalCredInv = 0;

                    this.cuentasCcpetUsadasTrasladoCredInv.forEach(elementCredInv => {
                        if(elementCredInv[4] == element[6]){
                            totalCredInv = parseFloat(totalCredInv) + parseFloat(elementCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCredInv));

                    //Contracredito

                    var totalContraInv = 0;

                    this.cuentasCcpetUsadasTrasladoContraCredInv.forEach(elementContraCredInv => {
                        if(elementContraCredInv[4] == element[6]){
                            totalContraInv = parseFloat(totalContraInv) + parseFloat(elementContraCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalContraInv));

                    var totalInv = totalIniInv + totalAdInv - totalRedInv + totalCredInv - totalContraInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalInv));

                    
                    //Cdp Inversion
                    var totalCdpInv = 0;
                    this.cuentasCcpetUsadasCdpInv.forEach(elementCdpInv => {
                        if(elementCdpInv[4] == element[6]){
                            totalCdpInv = parseFloat(totalCdpInv) + parseFloat(elementCdpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCdpInv));

                    //Rp Inversion
                    var totalRpInv = 0;
                    this.cuentasCcpetUsadasRpInv.forEach(elementRpInv => {
                        if(elementRpInv[4] == element[6]){
                            totalRpInv = parseFloat(totalRpInv) + parseFloat(elementRpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRpInv));

                    //Cxp Inversion
                    var totalCxpInv = 0;
                    this.cuentasCcpetUsadasCxpInv.forEach(elementCxpInv => {
                        if(elementCxpInv[4] == element[6]){
                            totalCxpInv = parseFloat(totalCxpInv) + parseFloat(elementCxpInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCxpInv));

                    //Egreso Inversion
                    var totalEgresoInv = 0;
                    this.cuentasCcpetUsadasEgresoInv.forEach(elementEgresoInv => {
                        if(elementEgresoInv[4] == element[6]){
                            totalEgresoInv = parseFloat(totalEgresoInv) + parseFloat(elementEgresoInv[5]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalEgresoInv));

                    var saldoInv = totalInv - totalCdpInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(saldoInv));

                    ramas.push(saldoInv);

                    this.arbolInversion.push(ramas);
                }

                var resultArbol = [];
                programaticoBpim = '';
                programaticoBpim = element[6]+'-'+element[9];
                programatico_Bpim_Fuente_Sec_Vig_Med = element[6]+'-'+element[9]+'-'+element[11]+'-'+element[12]+'-'+element[13]+'-'+element[14];
                resultArbol = this.arbolInversion.find(cuentaArbol => cuentaArbol[0] == programatico_Bpim_Fuente_Sec_Vig_Med);
                if(resultArbol == undefined){

                    var ramas = [];
                    ramas.push(programatico_Bpim_Fuente_Sec_Vig_Med);
                    ramas.push('Proyecto: ' + element[10]);
                    ramas.push('C');
                    ramas.push(element[11]);
                    ramas.push(element[12]);
                    ramas.push(element[13]);
                    ramas.push(element[14]);
                    
                    /* ramas.push(resultadoBusqueda[2]);
                    ramas.push(resultadoBusqueda[6]); */
                    var totalInv = 0;

                    //Inicial
                    var totalIniInv = 0;
                    this.cuentasCcpetUsadasIniInv.forEach(elementIniInv => {
                        var detProy = elementIniInv[4]+'-'+elementIniInv[1]+'-'+elementIniInv[2]+'-'+elementIniInv[0]+'-'+elementIniInv[7]+'-'+elementIniInv[3]; 
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalIniInv = parseFloat(totalIniInv) + parseFloat(elementIniInv[5]) + parseFloat(elementIniInv[6]);
                        }
                    });
                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalIniInv));

                    //Adicion

                    var totalAdInv = 0;
                    this.cuentasCcpetUsadasAdInv.forEach(elementAdInv => {
                        var detProy = elementAdInv[4]+'-'+elementAdInv[1]+'-'+elementAdInv[2]+'-'+elementAdInv[0]+'-'+elementAdInv[6]+'-'+elementAdInv[3];
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalAdInv = parseFloat(totalAdInv) + parseFloat(elementAdInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalAdInv));

                    //Reduccion

                    var totalRedInv = 0;

                    this.cuentasCcpetUsadasRedInv.forEach(elementRedInv => {
                        var detProy = elementRedInv[4]+'-'+elementRedInv[1]+'-'+elementRedInv[2]+'-'+elementRedInv[0]+'-'+elementRedInv[6]+'-'+elementRedInv[3];
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalRedInv = parseFloat(totalRedInv) + parseFloat(elementRedInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRedInv));

                    //Credito

                    var totalCredInv = 0;

                    this.cuentasCcpetUsadasTrasladoCredInv.forEach(elementCredInv => {
                        var detProy = elementCredInv[4]+'-'+elementCredInv[1]+'-'+elementCredInv[2]+'-'+elementCredInv[0]+'-'+elementCredInv[6]+'-'+elementCredInv[3];
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalCredInv = parseFloat(totalCredInv) + parseFloat(elementCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCredInv));

                    //Contracredito

                    var totalContraInv = 0;

                    this.cuentasCcpetUsadasTrasladoContraCredInv.forEach(elementContraCredInv => {
                        var detProy = elementContraCredInv[4]+'-'+elementContraCredInv[1]+'-'+elementContraCredInv[2]+'-'+elementContraCredInv[0]+'-'+elementContraCredInv[6]+'-'+elementContraCredInv[3];
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalContraInv = parseFloat(totalContraInv) + parseFloat(elementContraCredInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalContraInv));


                    totalInv = totalIniInv + totalAdInv - totalRedInv + totalCredInv - totalContraInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalInv));


                    //Cdp Inversion
                    var totalCdpInv = 0;
                    this.cuentasCcpetUsadasCdpInv.forEach(elementCdpInv => {
                        var detProy = elementCdpInv[4]+'-'+elementCdpInv[1]+'-'+elementCdpInv[2]+'-'+elementCdpInv[0]+'-'+elementCdpInv[6]+'-'+elementCdpInv[3];
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalCdpInv = parseFloat(totalCdpInv) + parseFloat(elementCdpInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCdpInv));

                    //Rp Inversion
                    var totalRpInv = 0;
                    this.cuentasCcpetUsadasRpInv.forEach(elementRpInv => {
                        var detProy = elementRpInv[4]+'-'+elementRpInv[1]+'-'+elementRpInv[2]+'-'+elementRpInv[0]+'-'+elementRpInv[6]+'-'+elementRpInv[3];
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalRpInv = parseFloat(totalRpInv) + parseFloat(elementRpInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalRpInv));

                    //Cxp Inversion
                    var totalCxpInv = 0;
                    this.cuentasCcpetUsadasCxpInv.forEach(elementCxpInv => {
                        var detProy = elementCxpInv[4]+'-'+elementCxpInv[1]+'-'+elementCxpInv[2]+'-'+elementCxpInv[0]+'-'+elementCxpInv[6]+'-'+elementCxpInv[3];
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalCxpInv = parseFloat(totalCxpInv) + parseFloat(elementCxpInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalCxpInv));

                    //Egreso Inversion
                    var totalEgresoInv = 0;
                    this.cuentasCcpetUsadasEgresoInv.forEach(elementEgresoInv => {
                        var detProy = elementEgresoInv[4]+'-'+elementEgresoInv[1]+'-'+elementEgresoInv[2]+'-'+elementEgresoInv[0]+'-'+elementEgresoInv[6]+'-'+elementEgresoInv[3];
                        if(detProy == programatico_Bpim_Fuente_Sec_Vig_Med){
                            totalEgresoInv = parseFloat(totalEgresoInv) + parseFloat(elementEgresoInv[5]);
                        }
                    });

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(totalEgresoInv));

                    var saldoInv = totalInv - totalCdpInv;

                    ramas.push(new Intl.NumberFormat("en-US", {style: "currency", currency: "USD",minimumFractionDigits: 0, maximumFractionDigits: 2,}).format(saldoInv));
                    
                    ramas.push(saldoInv);

                    this.arbolInversion.push(ramas);
                }


            });
            //this.arbolInversion.sort();
            //console.log(this.cuentasCcpetUsadasProy);
            this.arbolFuncionamiento.forEach(element => {
                this.arbol.push(element);
            });

            //console.log(this.arbolInversion);

            this.arbolInversion.forEach(element => {
                this.arbol.push(element);
            });
            
            //console.log(this.arbol);
        },

        formatNumber: function (value) {
            
            return numeralIntl.NumberFormat(value);
        },

        downloadExl() {

            let wb = XLSX.utils.table_to_book(document.getElementById('tableId')),
                wopts = {
                    bookType: 'xls',
                    bookSST: false,
                    type: 'binary'
                },
                wbout = XLSX.write(wb, wopts);

                saveAs(new Blob([this.s2ab(wbout)], {
                type: "application/octet-stream;charset=utf-8"
                            }), "Ejecucion presupuestal de gastos.xls");
        },
        s2ab(s) {
            if (typeof ArrayBuffer !== 'undefind') {
                var buf = new ArrayBuffer(s.length);
                var view = new Uint8Array(buf);
                for (var i = 0; i != s.length; ++i) view[i] = s.charCodeAt(i) & 0xFF;
                return buf;
            } else {
                var buf = new Array(s.length);
                for (var i = 0; i != s.length; ++i) buf[i] = s.charCodeAt(i) & 0xFF;
                return buf;
            }
        },

        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        auxiliarPorComprobante: function(tipo_comprobante){
			let datos;
            let fechaini = document.getElementById('fc_1198971545').value;
            let fechafin = document.getElementById('fc_1198971546').value;
            datos = "idr=" + codigo + "&scrtop=" + scrtop + "&fechaini=" + fechaini + "&fechafin=" + fechafin;
			location.href="hum-aprobarnominaver.php?" + datos;
            mypop=window.open("ccp-cdpVisualizar.php?" + datos,'','');
            mypop.focus();
		},

    }
});