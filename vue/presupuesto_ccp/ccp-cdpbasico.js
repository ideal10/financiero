var app = new Vue({
    el: '#myapp',
	data:{
        
        tiposDeMovimiento: [],
        tipoMovimiento: '',
        consecutivo: '',
        mostrarCrearCdp : false,
        mostrarReversionCdp : false,
        mostrarInversion : false,
        mostrarFuncionamiento : true,
        vigencia: '',
        solicita: '',
        objeto: '',
        tiposDeGasto: [],
        tipoGasto: '',
        unidadesejecutoras: [],
        selectUnidadEjecutora : '',
        optionsMediosPagos: [
			{ text: 'CSF', value: 'CSF' },
			{ text: 'SSF', value: 'SSF' }
		],
        selectMedioPago: 'CSF',
        vigenciasdelgasto: [],
        selectVigenciaGasto: '',
        cuenta:'',
        nombreCuenta: '',
        showModal_cuentas: false,
        fuente: '',
        nombreFuente: '',
        valor: 0,
        saldo: 0,

        detalles: [],

        cuentasCcpet:[],
        searchCuenta : {keywordCuenta: ''},
        searchProyecto : {keywordProyecto: ''},

        showModal_fuentes: false,
        searchFuente : {keywordFuente: ''},

        fuentesCuipo: [],

        totalCdp : 0,

        codProyecto: '',
        nombreProyecto: '',
        showModal_proyectos: false,
        proyectos: [],

        programatico: '',
        nombreProgramatico: '',
        showModal_programatico: false,
        programaticos: [],

    },

    mounted: function(){

        this.cargarVigencia();
        this.cargarTiposDeMovientoUsuario();
        this.cargarTiposDeGasto();
        
    },

    methods: {

        cargarTiposDeMovientoUsuario: async function(){
            await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php')
            .then((response) => {
                //console.log(response.data);
                app.tiposDeMovimiento = response.data.tiposDeMovimiento;

                if(response.data.tiposDeMovimiento.length > 0){
                    this.tipoMovimiento = response.data.tiposDeMovimiento[0][0];
                }

            });

            this.seleccionarFormulario();
        },

        cargarVigencia: async function(){

            await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=cargarVigencia')
            .then((response) => {
                app.vigencia = response.data.vigencia;
            });

        },

        cargarTiposDeGasto: async function(){

            await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=cargarTiposDeGasto')
            .then((response) => {
                
                app.tiposDeGasto = response.data.tiposDeGasto;

                if(response.data.tiposDeGasto.length > 0){
                    this.tipoGasto = response.data.tiposDeGasto[0][0];
                }
            });
            this.cambiaTipoDeGasto();
        },

        seleccionarFormulario: function(){
            
            if(this.tipoMovimiento == '201'){
                this.mostrarCrearCdp = true;
                this.mostrarReversionCdp = false;
                this.seleccioncarConsecutivo();
                this.seccionPresupuestal();
                this.vigenciasDelgasto();
            }else if(this.tipoMovimiento == '401' || this.tipoMovimiento == '402'){
                this.mostrarReversionCdp = true;
                this.mostrarCrearCdp = false;
            }else{

            }
        },

        seccionPresupuestal: async function(){
            await axios.post('vue/presupuesto_ccp/ccp-inicialgastosfun.php?action=secciones')
                        .then(
                            (response)=>{
                                //console.log(response.data.secciones);
                                this.unidadesejecutoras = response.data.secciones;
                                this.selectUnidadEjecutora = this.unidadesejecutoras[0][0];
                            }
                        );
        },

        vigenciasDelgasto: async function(){
            await axios.post('vue/presupuesto_ccp/ccp-inicialgastosfun.php?action=vigenciasDelGasto')
                        .then(
                            (response) => {
                                this.vigenciasdelgasto = response.data.vigenciasDelGasto;
                                this.selectVigenciaGasto = this.vigenciasdelgasto[0][0];
                            }
                        );
        },

        cambiarParametros: function(){
            //aqui vamos
            var formData = new FormData();
            formData.append("seccionPresupuestal", this.nombre);
            formData.append("tipo", this.tipogf);
            formData.append("codigo", this.numero);
            formData.append("correlacion", this.correlacion);

            axios.post('vue/presupuesto_ccp/ccp-funciones.php?action=saldoCuentaCcpet')
                .then(
                    (response) => {
                        this.saldo = response.data.saldoPorCuenta;
                    }
                );

        },

        buscarCta: async function(){
            if(this.cuenta != ''){
                await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=buscarCuenta&cuenta=' + this.cuenta)
                .then((response) => {
                    //console.log(response.data.resultBusquedaCuenta);
                    if(response.data.resultBusquedaCuenta.length > 0){
                        if(response.data.resultBusquedaCuenta[0][1] == 'C'){
                            app.nombreCuenta = response.data.resultBusquedaCuenta[0][0];
                        }else{
                            Swal.fire(
                            'Tipo de cuenta incorrecto.',
                            'Escoger una cuenta de captura (C)',
                            'warning'
                            ).then((result) => {
                                app.nombreCuenta = '';
                            });
                        }
                        
                    }else{
                        Swal.fire(
                            'Cuenta incorrecta.',
                            'Esta cuenta no existe en el catalogo CCPET.',
                            'warning'
                            ).then((result) => {
                                app.nombreCuenta = '';
                            });
                    }
                    
                });
                
            }else{
                this.nombreCuenta = '';
            }
            this.parametrosCompletos();
        },

        buscarProyecto: async function(){
            if(this.codProyecto != ''){
                await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=buscarProyecto&proyecto=' + this.codProyecto)
                .then((response) => {
                    if(response.data.resultBusquedaProyecto.length > 0){
                            app.nombreProyecto = response.data.resultBusquedaProyecto[0][0];
                    }else{
                        Swal.fire(
                            'Proyecto incorrecto.',
                            'Este proyecto no existe.',
                            'warning'
                            ).then((result) => {
                                app.nombreProyecto = '';
                            });
                    }
                    
                });
                
            }else{
                this.nombreProyecto = '';
            }
            this.parametrosCompletos();
        },

        buscarProgramatico: async function(){
            if(this.programatico != ''){
                if(this.codProyecto != ''){
                    await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=buscarProgramatico&programatico=' + this.programatico)
                    .then((response) => {
                        if(response.data.resultBusquedaProgramatico.length > 0){
                                app.nombreProgramatico = response.data.resultBusquedaProgramatico[0][0];
                        }else{
                            Swal.fire(
                                'Proyecto incorrecto.',
                                'Este proyecto no existe.',
                                'warning'
                                ).then((result) => {
                                    app.nombreProgramatico = '';
                                });
                        }
                        
                    });
                }else{
                    Swal.fire(
                        'Falta escoger un proyecto.',
                        '',
                        'info'
                        );
                }
                
                
            }else{
                this.nombreProgramatico = '';
            }
            this.parametrosCompletos();
        },

        seleccionarFuente: function(fuenteSelec){
            this.fuente = fuenteSelec [0];
            this.nombreFuente = fuenteSelec [1];
            this.showModal_fuentes = false;
            this.parametrosCompletos();
        },

        buscarFuente: async function(){

            if(this.fuente != ''){
                await axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=buscarFuente&fuente=' + this.fuente)
                .then((response) => {
                    //console.log(response.data.resultBusquedaFuente);
                    if(response.data.resultBusquedaFuente.length > 0){
                        
                        app.nombreFuente = response.data.resultBusquedaFuente[0][0];
                        
                    }else{
                        Swal.fire(
                            'Fuente incorrecta.',
                            'Esta Fuente no existe en las fuentes CUIPO del sistema.',
                            'warning'
                            ).then((result) => {
                                app.nombreFuente = '';
                            });
                    }
                    
                });
            }else{
                this.nombreFuente = '';
            }
            this.parametrosCompletos();
        },

        ventanaFuente: function(){

            app.showModal_fuentes = true;
            
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=cargarFuentes')
                .then((response) => {
                    
                    app.fuentesCuipo = response.data.fuentes;
                });
            
        },

        ventanaProyecto: function(){
            app.showModal_proyectos = true;
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=cargarProyecto&vigencia='+this.vigencia)
                .then((response) => {
                    
                    app.proyectos = response.data.proyectosCcpet;
                });
        },

        ventanaCuenta: function(){

            app.showModal_cuentas = true;
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=cargarCuentas&inicioCuenta=' + this.tiposDeGasto[this.tipoGasto-1][2])
                .then((response) => {
                    console.log(response.data);
                    app.cuentasCcpet = response.data.cuentasCcpet;
                });
        
        },

        ventanaProgramatico: function(){
            if(this.codProyecto != ''){
                app.showModal_programatico = true;
                axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=cargarProgramaticos&proyecto=' + this.codProyecto)
                .then((response) => {
                    app.programaticos = response.data.programaticos;
                });
            }else{
                Swal.fire(
                    'Falta escoger el proyecto.',
                    'Antes de seleccionar el program&aacute;tico se debe seleccionar un proyecto.',
                    'warning'
                    ).then((result) => {
                        app.nombreFuente = '';
                    });
            }
            
        
        },

        seleccionarCuenta: function(cuentaSelec){
            if(cuentaSelec[6] == 'C'){

                this.cuenta = cuentaSelec [1];
                this.nombreCuenta = cuentaSelec [2];
                this.showModal_cuentas = false;
                
            }else{
                
                
                this.showModal_cuentas = false;
                Swal.fire(
                'Tipo de cuenta incorrecto.',
                'Escoger una cuenta de captura (C)',
                'warning'
                ).then((result) => {
                    
                    if(result.isConfirmed || result.isDismissed){
                        this.showModal_cuentas = true;
                    }
               
                });
               
                
            }
            this.parametrosCompletos();
        },

        seleccionarProyecto: function(proyectoSelec){
            
            this.codProyecto = proyectoSelec [2];
            this.nombreProyecto = proyectoSelec [4];
            this.showModal_proyectos = false;
            
            this.parametrosCompletos();
        },

        seleccionarProgramatico: function(programaticoSelec){
            
            this.programatico = programaticoSelec [0];
            this.nombreProgramatico = programaticoSelec [1];
            this.showModal_programatico = false;
            
            this.parametrosCompletos();
        },

        agregarDetalle: function(){

            if(this.tipoGasto != ''){

                if(this.selectUnidadEjecutora != ''){

                    if(this.selectMedioPago != ''){

                        if(this.selectVigenciaGasto){

                            if(this.cuenta != '' || this.codProyecto != ''){
                                
                                if(this.fuente != ''){

                                    if(this.valor > 0){

                                        if(this.valor <= this.saldo){

                                            

                                            var detallesAgr = [];
                                            this.tiposDeGasto.forEach(function logArrayElements(element, index, array) {
                                                //console.log("a[" + index + "] = " + element);
                                                if(element[0] == app.tipoGasto){
                                                    detallesAgr.push(element[1]);
                                                }
                                            });
                                            /* detallesAgr.push(this.tipoGasto); */
                                            detallesAgr.push(this.selectUnidadEjecutora);
                                            this.unidadesejecutoras.forEach(function logArrayElements(element, index, array) {
                                                //console.log("a[" + index + "] = " + element);
                                                if(element[0] == app.selectUnidadEjecutora){
                                                    detallesAgr.push(element[1].toLowerCase());
                                                }
                                            });
                                            detallesAgr.push(this.selectMedioPago);
                                            detallesAgr.push(this.selectVigenciaGasto);
                                            this.vigenciasdelgasto.forEach(function logArrayElements(element, index, array) {
                                                if(element[0] == app.selectVigenciaGasto){
                                                    detallesAgr.push(element[2].toLowerCase());
                                                }
                                            });
                                            if(this.tipoGasto == 3){
                                                detallesAgr.push(this.codProyecto);
                                                detallesAgr.push(this.nombreProyecto.toLowerCase().slice(0,30));
                                                detallesAgr.push(this.programatico);
                                                detallesAgr.push(this.nombreProgramatico.toLowerCase().slice(0,30));
                                            }else{
                                                detallesAgr.push(this.cuenta);
                                                detallesAgr.push(this.nombreCuenta.toLowerCase().slice(0,15));
                                                detallesAgr.push('');
                                                detallesAgr.push('');
                                            }
                                            
                                            detallesAgr.push(this.fuente);
                                            detallesAgr.push(this.nombreFuente.toLowerCase().slice(0,30));
                                            //detallesAgr.push(new Intl.NumberFormat().format(this.valor));

                                            detallesAgr.push(this.valor);
                                            
                                            let existeDetalle = 0;
                                            this.detalles.forEach(function(elemento){
                                                result = app.comparaArrays(elemento, detallesAgr);
                                                
                                                if(result){
                                                    existeDetalle = 1;
                                                    return false;
                                                }
                                            });
                                            
                                            if(existeDetalle == 0){

                                                this.detalles.push(detallesAgr);
                                                this.cuenta = '';
                                                this.codProyecto = '';
                                                this.nombreProyecto = '';
                                                this.programatico = '';
                                                this.nombreProgramatico = '';
                                                this.nombreCuenta = '';
                                                this.fuente = '';
                                                this.nombreFuente = '';
                                                this.totalCdp = parseFloat(this.totalCdp) + parseFloat(this.valor);
                                                this.valor = 0;
                                                this.saldo = 0;
                                                this.cargarTiposDeGasto();
                                            }else{

                                                Swal.fire(
                                                    'Detalle repetido.',
                                                    'Debe tener el rubro o alguno de sus clasificadores diferentes a los detalles que se han agregado.',
                                                    'warning'
                                                );

                                            }
                                            

                                            

                                        }else{

                                            Swal.fire(
                                                'No tiene este saldo disponible.',
                                                'El valor no puede ser mayor al saldo disponible.',
                                                'warning'
                                            );
                                        }
                                        

                                    }else{
                                        Swal.fire(
                                            'Falta informaci&oacute;n.',
                                            'Falta digitar el valor.',
                                            'warning'
                                        );
                                    }
                                }else{
                                    Swal.fire(
                                        'Falta informaci&oacute;n.',
                                        'Falta escoger la fuente.',
                                        'warning'
                                    );
                                }
                            }else{
                                Swal.fire(
                                    'Falta informaci&oacute;n.',
                                    'Falta escoger la cuenta presupuestal CCPET.',
                                    'warning'
                                );
                            }
                        }else{
                            Swal.fire(
                                'Falta informaci&oacute;n.',
                                'Falta escoger la vigencia del gasto.',
                                'warning'
                            );
                        }
                    }else{

                        Swal.fire(
                            'Falta informaci&oacute;n.',
                            'Falta escoger el medio de pago.',
                            'warning'
                        );
                    }
                }else{
                    Swal.fire(
                        'Falta informaci&oacute;n.',
                        'Falta escoger la secci&oacute;n presupuestal.',
                        'warning'
                    );
                }
            }else{

                Swal.fire(
                    'Falta informaci&oacute;n.',
                    'Falta escoger el tipo de gasto.',
                    'warning'
                );
            }

            

        },

        comparaArrays: function(array1, array2){
            /* const array1 = [];
            const array2 = [];
            array1.push(a1);
            array2.push(a2); */
            array1 = array1.slice(0,-1);
            array2 = array2.slice(0,-1);
            
            return Array.isArray(array1) &&
                    Array.isArray(array2) &&
                    array1.length === array2.length &&
                    array1.every((val, index) => val === array2[index]);
              
        },

        eliminarDetalle: function(item){
            //console.log(item);
            this.totalCdp = parseFloat(this.totalCdp) - parseFloat(item[12]);
            var i = this.detalles.indexOf( item );
            
            if ( i !== -1 ) {
                this.detalles.splice( i, 1 );
            }
        },

        searchMonitorCuenta: function(){
            var keywordCuenta = app.toFormData(app.searchCuenta);
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=filtrarCuentas&inicioCuenta=' + this.tiposDeGasto[this.tipoGasto][2], keywordCuenta)
            .then((response) => {   
                //console.log(response.data);
                app.cuentasCcpet = response.data.cuentasCcpet;
                
            });
        },

        searchMonitorProyecto: function(){
            var keywordProyecto = app.toFormData(app.searchProyecto);
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=filtrarProyectos&vigencia=' + this.vigencia, keywordProyecto)
            .then((response) => {
                //console.log(response.data);
                app.proyectos = response.data.proyectosCcpet;
            });
        },

        searchMonitorFuente: function(){
            var keywordFuente = app.toFormData(app.searchFuente);
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=filtrarFuentes', keywordFuente)
            .then((response) => {   
                app.fuentesCuipo = response.data.fuentes;
                
            });
        },

        seleccioncarConsecutivo: function(){
            
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=seleccionarConsecutivo&vigencia=' + this.vigencia)
            .then((response) => {
                
                app.consecutivo = response.data.consecutivo;
            });
        },

        cambiaTipoDeGasto: function(){
            this.cuenta = '';
            this.nombreCuenta = '';

            if(this.tiposDeGasto[this.tipoGasto-1][2] == 2.3){
                this.mostrarInversion = true;
                this.mostrarFuncionamiento = false;
            }else{
                this.mostrarFuncionamiento = true;
                this.mostrarInversion = false;
            }

            this.parametrosCompletos();
        },

        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        //Revisar si existen todos los parametros
        parametrosCompletos: function(){
            
            if(this.tipoGasto == 3){
                if(this.codProyecto != '' &&this.programatico != ''  && this.fuente != '' && this.vigencia != '' && this.tipoGasto != '' && this.selectUnidadEjecutora != '' && this.selectMedioPago != '' && this.selectVigenciaGasto != ''){
                    this.calcularSaldoInversion();
                }else{
                    this.saldo = 0;
                }
            }else{
                if(this.cuenta != '' && this.fuente != '' && this.vigencia != '' && this.tipoGasto != '' && this.selectUnidadEjecutora != '' && this.selectMedioPago != '' && this.selectVigenciaGasto != ''){
                    this.calcularSaldo();
                }else{
                    this.saldo = 0;
                }
            }
            
        },

        //Calcular el saldo de la cuenta
        calcularSaldo: function(){
            
            var formData = new FormData();
            //guardar cabecera
            //[rubro, fuente, vigencia, tipo_gasto, seccion_presupuestal, medio_pago, vigencia_gasto]
            formData.append("rubro",this.cuenta);
            formData.append("fuente", this.fuente);
            formData.append("vigencia", this.vigencia);
            formData.append("tipo_gasto", this.tipoGasto);
            formData.append("seccion_presupuestal", this.selectUnidadEjecutora);
            formData.append("medio_pago", this.selectMedioPago);
            formData.append("vigencia_gasto", this.selectVigenciaGasto);
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=saldoPorCuenta', formData)
                 .then((response) => {
                    app.saldo = response.data.saldoPorCuenta;
                 });
        },

        calcularSaldoInversion: function(){
            
            var formData = new FormData();
            //guardar cabecera
            //[rubro, fuente, vigencia, tipo_gasto, seccion_presupuestal, medio_pago, vigencia_gasto]
            formData.append("codProyecto",this.codProyecto);
            formData.append("programatico",this.programatico);
            formData.append("fuente", this.fuente);
            formData.append("vigencia", this.vigencia);
            formData.append("tipo_gasto", this.tipoGasto);
            formData.append("seccion_presupuestal", this.selectUnidadEjecutora);
            formData.append("medio_pago", this.selectMedioPago);
            formData.append("vigencia_gasto", this.selectVigenciaGasto);
            axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=saldoPorCuenta', formData)
                 .then((response) => {
                    console.log(response.data);
                    app.saldo = response.data.saldoPorCuenta;
                 });
        },

        //guardar cdp
        guardarCdp: function(){
            
            if(document.getElementById('fecha').value != '' && this.objeto != '' && this.consecutivo != '' && this.detalles.length > 0){

                Swal.fire({
                        title: 'Esta seguro de guardar?',
                        text: "Se guardar&aacute; el cdp en la base de datos, confirmar campos!",
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Si, guardar!'
                    }).then((result) => {
                    if (result.isConfirmed) {
                        var formData = new FormData();

                        for(let i=0; i <= this.detalles.length-1; i++){
                            const val = Object.values(this.detalles[i]).length;
                            
                            for(let x = 0; x <= val; x++){
                                formData.append("detallesCdp["+i+"][]", Object.values(this.detalles[i])[x]);
                            }
                            
                        }
                        formData.append("consecutivo", this.consecutivo);
                        formData.append("vigencia", this.vigencia);
                        formData.append("fecha", document.getElementById('fecha').value);
                        formData.append("solicita", this.solicita);
                        formData.append("objeto", this.objeto);
                        formData.append("totalCdp", this.totalCdp);
                        formData.append("tipoDeMovimiento", this.tipoMovimiento);
                        
                        axios.post('vue/presupuesto_ccp/ccp-cdpbasico.php?action=guardarCdp', formData)
                        .then((response) => {
                            
                            if(response.data.insertaBien){
                                Swal.fire({
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'El cdp se guard&oacute; con Exito',
                                    showConfirmButton: false,
                                    timer: 1500
                                  }).then((response) => {
                                        app.redireccionar();
                                    });
                            }else{
                                
                                Swal.fire(
                                    'Error!',
                                    'No se pudo guardar.',
                                    'error'
                                );
                            }
                            
                        });
                        
                    }
                });
                
            }else{
                Swal.fire(
                    'Falta informaci&oacute;n para guardar el cdp.',
                    'Verifique que todos los campos esten diligenciados.',
                    'warning'
                );
            }
            
        },

        redireccionar: function(){
            const  cdp = this.consecutivo;
            const  vig = this.vigencia;
            location.href ="ccp-cdpVisualizar.php?is="+cdp+"&vig="+vig;
        },

    }
});