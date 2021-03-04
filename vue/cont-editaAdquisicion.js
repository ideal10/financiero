var app = new Vue({
    el: '#myapp',
    data:{
        id: '',
        idcodigo: '',
        codigoMostrar: '',
        valor: '',
        variable: '',
        _valor: '',
        v: '',
        numero:0,
        vigencia:0,
        nombre: '',
        tipo: 'Gasto',
        tipogf: 'F2',
        correlacion: '',
        conceptos: [],
        conceptoContableHermano: '',
        fecha: '',
        cuenta: '',
        debcred: '',
        nombreCuenta: '',
        showModal_cuentas: false,
        searchCuenta : {keywordCuenta: ''},
        cuentasContables: [],
        debcredOpciones: ['DEBITO', 'CREDITO'],
        centroCostos: [],
        cc: '',
        detalles: [],
        nombreMostrar: '',
        fechaMostrar: '',
        tipoPago1: '',
        tipoPago1: '',
        mostrarTipoPago: '',
        tipoCentroCosto: '',
        mostrarCentroCosto: '',
        detallesFuncionamiento: [],
        detalleEliminar: [],
        numeroMax: 0,
        paginaActual: 0,
        page: 0,
        tieneHijos: false,
        changedCorrelacion: false,
        asociadoa: '',
        cuentasCreditos: [],
    },

    mounted: function(){
        this.inicializaCodigo();
        this.precargacuentas();
    },

    methods: {

        inicializaCodigo: async function(){
            
            this.idcodigo = this.zfill(this.idcodigo, 2);
            //console.log(this.idcodigo);
            await axios.post('vue/cont-editaAdquisicion.php?tipogf=' + this.tipogf + '&codigo=' + this.idcodigo)
            .then((response) => {

                //console.log(response.data.nombreMostrar);
                //console.log(response.data.cuentaCreditoInicial[0]);
                //console.log(response.data.centroCostos);
                //console.log(response.data.datosFuncionamiento);

                app.nombreMostrar           = response.data.nombreMostrar;
                app.numero                  = response.data.codigo;
                app.conceptos               = response.data.conceptos;
                app.centroCostos            = response.data.centroCostos;
                app.fechaMostrar            = response.data.fecha;
                app.tipoPago1               = response.data.tipoPago1;
                app.tipoPago2               = response.data.tipoPago2;
                app.tipoCentroCosto         = response.data.centroCosto;
                app.detallesFuncionamiento  = response.data.datosFuncionamiento;
                app.correlacion             = response.data.correlacion;
                app.conceptoContableHermano = response.data.conceptoContableHermano;
                app.tieneHijos              = response.data.tieneHijos;
                app.asociado                = response.data.asociado;
                app.cuentasCreditos.push(response.data.cuentaCreditoInicial);
                console.log(this.cuentasCreditos);
                for(var j = 0; j < response.data.cuentaCreditoInicial.length; j++)
                {
                    //console.log(response.data.cuentaCreditoInicial[j]);
                    //app.cuentasCreditos.push(response.data.cuentaCreditoInicial[j]);
                    //console.log(response.data.cuentaCreditoInicial[j]);
                }
                
                

                //console.log(this.cuentasCreditos);

                if(app.correlacion == 'asociado' && app.conceptoContableHermano == '')
                    app.correlacion = '';

                //console.log(response.data.numeroMax);

                //console.log(response.data);
                
                app.paginaActual = this.idcodigo;
                app.numeroMax = response.data.numeroMax.length;
                //console.log(this.numeroMax);
                this.codigoMostrar = this.zfill(this.idcodigo, 2);
                //console.log(response.data.conceptos);
                //Sacar el tipo de pago credito o debito
                if(this.tipoPago1 == 'S')
                {
                    this.mostrarTipoPago = 'DEBITO';
                }
                else if(this.tipoPago2 == 'S')
                {
                    this.mostrarTipoPago = 'CREDITO';
                }

                //Sacar el tipo de centro de costo
                if(this.tipoCentroCosto == '01')
                {
                    this.mostrarCentroCosto = "01 - ACUEDUCTO OPERACIONALES";
                }
                else if(this.tipoCentroCosto == '02')
                {
                    this.mostrarCentroCosto = "02 - ASEO OPERACIONAL";
                }
                else if(this.tipoCentroCosto == '03')
                {
                    this.mostrarCentroCosto = "03 - ADMINISTRACIÓN";
                }  
            });
        },
        precargacuentas: function(){
            
            
            axios.post('vue/cont-editaAdquisicion.php?action=buscarCuentas')
            .then((response) => {
                
                app.cuentasContables = response.data.cuentas;
                //console.log(response.data.cuentas);
                
            });
        },

        // Funcion para colocar ceros delante de un numero con un ancho que uno desee
        zfill: function(number, width) {
            var numberOutput = Math.abs(number); /* Valor absoluto del número */
            var length = number.toString().length; /* Largo del número */ 
            var zero = "0"; /* String de cero */  
            
            if (width <= length) {
                if (number < 0) {
                     return ("-" + numberOutput.toString()); 
                } else {
                     return numberOutput.toString(); 
                }
            } else {
                if (number < 0) {
                    return ("-" + (zero.repeat(width - length)) + numberOutput.toString()); 
                } else {
                    return ((zero.repeat(width - length)) + numberOutput.toString()); 
                }
            }
        
        }, 

        despliegamodal2: function()
        {
            app.showModal_cuentas = true

            axios.post('vue/cont-editaAdquisicion.php?action=buscarCuentas')
            .then((response) => {
                
                
            });
        },

        buscarCta: function(){

            if(this.cuenta != '' && this.showModal_cuentas == false){

                if(this.cuenta.length == 9){

                    axios.post('vue/cont-editaAdquisicion.php?action=buscaCta&cuenta=' + this.cuenta)
                    .then((response) => {

                        this.nombreCuenta = response.data.nombreCuenta;
                        this.debcred = response.data.naturalezaCuenta;

                        if(response.data.nombreCuenta == '' || response.data.nombreCuenta == null){
                            alert('Esta cuenta no esta creada en el catalogo.');
                            document.getElementById("cuenta").focus();
                        }

                    });

                }else{

                    alert('Cuenta incorrecta.');
                    document.getElementById("cuenta").focus();
                }

            }else{
                this.nombreCuenta = '';
            }
        },

        agregarDetalle: function(){
            //console.log('hola');
            var fec = document.getElementById('fecha').value;
            if(this.cuenta != '' && fec != '' && this.debcred != ''  && this.cc != '' && this.nombreCuenta != '')
            {
                var detallesAgr = [];
                var cuentaCredito = [];
                
                if(this.detalles.length > 0 || this.detallesFuncionamiento > 0)
                {
                    if(this.debcred == 'DEBITO')
                    {   
                        if(this.asociadoa != '')
                        {
                            detallesAgr.push(fec);
                            detallesAgr.push(this.cuenta);
                            detallesAgr.push(this.nombreCuenta);
                            detallesAgr.push(this.cc);
                            detallesAgr.push(this.debcred);
                            detallesAgr.push(this.asociadoa);
                            this.detalles.push(detallesAgr);
                        
                            this.nombreCuenta = '';
                            this.cuenta = '';
                            this.searchCuenta.keywordCuenta = '';
                            this.asociadoa = '';
                            
                            this.detallesFuncionamiento.push(detallesAgr);
                        }
                        else
                        {
                            alert('No tiene cuenta asociada seleccionada');
                        }
                    }
                    
                    if(this.debcred == 'CREDITO')
                    {
                        detallesAgr.push(fec);
                        detallesAgr.push(this.cuenta);
                        detallesAgr.push(this.nombreCuenta);
                        detallesAgr.push(this.cc);
                        detallesAgr.push(this.debcred);
                        cuentaCredito.push(this.cuenta);
                        //console.log(cuentaCredito);
                        
                    
                        //this.nombreCuenta = '';
                        this.cuenta = '';
                        this.searchCuenta.keywordCuenta = '';
                        this.asociadoa = '';
                        
                        this.detalles.push(detallesAgr);
                        
                        this.detallesFuncionamiento.push(detallesAgr);
                       
                        this.cuentasCreditos.push(cuentaCredito);
                        
                    }
                    else
                    {
                        console.log('ERROR 102');
                    }
                }

                if(this.detalles.length == 0 || this.detallesFuncionamiento > 0)
                {
                    if(this.debcred == 'DEBITO')
                    {   
                        if(this.asociadoa != '')
                        {
                            detallesAgr.push(fec);
                            detallesAgr.push(this.cuenta);
                            detallesAgr.push(this.nombreCuenta);
                            detallesAgr.push(this.cc);
                            detallesAgr.push(this.debcred);
                            detallesAgr.push(this.asociadoa);
                            this.detalles.push(detallesAgr);
                        
                            this.nombreCuenta = '';
                            this.cuenta = '';
                            this.searchCuenta.keywordCuenta = '';
                            this.asociadoa = '';
                            
                            this.detallesFuncionamiento.push(detallesAgr);
                        }
                        else
                        {
                            alert('No tiene cuenta asociada seleccionada');
                        }
                    }
                    
                    if(this.debcred == 'CREDITO')
                    {
                        detallesAgr.push(fec);
                        detallesAgr.push(this.cuenta);
                        detallesAgr.push(this.nombreCuenta);
                        detallesAgr.push(this.cc);
                        detallesAgr.push(this.debcred);
                        cuentaCredito.push(this.cuenta);                     
                        //console.log(cuentaCredito);

                        this.detalles.push(detallesAgr);
                        //console.log(this.cuentasCreditos);
                        this.cuentasCreditos.push(cuentaCredito);
                        this.detallesFuncionamiento.push(detallesAgr);

                        this.nombreCuenta = '';
                        this.cuenta = '';
                        this.searchCuenta.keywordCuenta = '';
                        this.asociadoa = '';
                        
                        
                        //console.log(this.cuentasCreditos);
                    }
                }

                if(this.detalles.length == 0 || this.detallesFuncionamiento == 0)
                {
                    if(this.debcred == 'CREDITO')
                    {
                        detallesAgr.push(fec);
                        detallesAgr.push(this.cuenta);
                        detallesAgr.push(this.nombreCuenta);
                        detallesAgr.push(this.cc);
                        detallesAgr.push(this.debcred);
                        cuentaCredito.push(this.cuenta);
                        //console.log(cuentaCredito);
                        
                    
                        this.nombreCuenta = '';
                        this.cuenta = '';
                        this.searchCuenta.keywordCuenta = '';
                        this.asociadoa = '';
                        
                        this.detalles.push(detallesAgr);
                        this.cuentasCreditos.push(cuentaCredito);
                        this.detallesFuncionamiento.push(detallesAgr);
                    }

                    else
                    {
                        alert('Debe agregar primero una cuenta CREDITO');
                    }
                }                
            }
            else
            {
                alert('Falta informacion para agregar');
            }
        },

        searchMonitorCuenta: function(){
            var keywordCuenta = app.toFormData(app.searchCuenta);
            axios.post('vue/cont-editaAdquisicion.php?action=filtrarCuentas', keywordCuenta)
            .then((response) => {
                app.cuentasContables = response.data.cuentas;
                //console.log(response.data.cuentas);
                
            });
        },

        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        //----------------------------------

        eliminarDetalle: function(detalleEliminar){
            this.removeItemFromArr(detalleEliminar);
            this.detalleEliminar.push(detalleEliminar);
             
        },

        removeItemFromArr: function(item){
            var i = this.detallesFuncionamiento.indexOf( item );
            if ( i !== -1 ) {
                this.detallesFuncionamiento.splice( i, 1 );
            }
        },

        seleccionarCuenta: function(cuentaSelec){
            if(cuentaSelec[5] == 'Auxiliar'){
                this.cuenta = cuentaSelec [0];
                this.nombreCuenta = cuentaSelec [1];
                this.debcred = cuentaSelec [2];
                this.showModal_cuentas = false;
            }else{
                alert('Debe seleccionar una cuenta de tipo Auxiliar');
            }
            
        },
        guardar: function(){
            //console.log(this.nombreMostrar);
            //console.log(this.detalles);
            
            if(this.nombreMostrar != '' && (this.detalles.length > 0 || this.detalleEliminar.length > 0)){
    
                var formData = new FormData();
    
                if(this.detalles.length > 0)
                    for(var x = 0; x < this.detalles.length; x++){
                        formData.append("detallesAgr[]", this.detalles[x]);
                    }

                if(this.detalleEliminar.length > 0)
                    for(var x = 0; x < this.detalleEliminar.length; x++){
                        formData.append("detalleEliminar[]", this.detalleEliminar[x]);
                    }
                
                formData.append("nombre", this.nombre);
                formData.append("tipo", this.tipogf);
                formData.append("codigo", this.codigoMostrar);
    
                formData.append("correlacion", this.correlacion);
                formData.append("conceptoContableHermano", this.conceptoContableHermano);

                axios.post('vue/cont-editaAdquisicion.php?action=guardar',
                    formData)
                    .then(function(response){
                        //console.log(response.data);
                        if(response.data.insertaBien){
                            location.href = "cont-editaAdquisicion.php?is=" + app.codigoMostrar;
                        }
                });
    
            }
            else if(this.changedCorrelacion)
            {
                var formData = new FormData();

                formData.append("tipo", this.tipogf);
                formData.append("codigo", this.codigoMostrar);

                formData.append("correlacion", this.correlacion);
                formData.append("conceptoContableHermano", this.conceptoContableHermano);

                //console.log(this.correlacion);

                axios.post('vue/cont-editaAdquisicion.php?action=guardar', formData)
                    .then(function(response){
                        //console.log(response.data);
                        if(response.data.insertaBien){
                            location.href = "cont-editaAdquisicion.php?is=" + app.codigoMostrar;
                        }
                    });
            }
            else
            {
                alert('Falta informacion para guardar.');
            }
        },

        changePage: function(page){
            this.page = page;
            if(this.page > 0 && this.page <= this.numeroMax){
                this.page = this.zfill(this.page, 2);
                location.href = "cont-editaAdquisicion.php?is=" + this.page;
            }
        },

        checkCorrelacion: function(event){
            
            if(this.correlacion == 'principal' && this.tieneHijos === true)
            {
                alert('Tiene conceptos contables asociados');
                event.preventDefault();
            }

            this.changedCorrelacion = true;

            return;
        }

    },
})
