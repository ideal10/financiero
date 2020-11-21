var app = new Vue({
    el: '#myapp',
    data: {
        ingresos: [],
        clasificadores: [],
        resultsCuin: [],
        verResultsCuin: [],
        verResultsCuinEliminar: [],
        cuentasCuinAgr: [],
        cuentasSelectCuin: [],
        valorIngresoCuenta: [],
        cuin_p: '',
        mostrar_resultados_ingresos: false,
        search: {keyword: ''},
        searchCuin : {keywordCuin: ''},
        showModal: false,
        show_table_search: false,
        valorCuin: 0,
        valorTotal: 0,
        cuentaActual: ''
    },
    mounted: function(){
        this.buscarIngresos();
    },
    methods: {

        buscarIngresos: function(){
            axios.post('vue/ccp-crearpresupuestoingresos.php')
                .then((response) => {
                    app.ingresos = response.data.ingresos;
                    app.valorIngresoCuenta = response.data.valorPorCuenta;
                    if(app.ingresos == ''){
                        app.mostrar_resultados_ingresos = false;
                    }else{
                        app.mostrar_resultados_ingresos = true;
                    }
                });
        },

        searchMonitor: function(){
            var keyword = app.toFormData(app.search);
            axios.post('vue/ccp-crearpresupuestoingresos.php?action=search', keyword)
                .then(function(response){
                    app.ingresos = response.data.ingresosBuscados;
                    if(response.data.ingresosBuscados == ''){
                        app.mostrar_resultados_ingresos = false;
                    }
                    else{
                        app.mostrar_resultados_ingresos = true;
                    }                    
                });
        },

        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        agregarPresupuesto: async function(cuenta){
            this.cuin_p = '';
            this.cuentaActual = '';
            this.cuentaActual = cuenta;
            this.valorTotal = 0;
            this.cuentasCuinAgr = [];
            await axios.post('vue/ccp-crearpresupuestoingresos.php?action=buscarClasificadores&cuentaIngreso=' + cuenta)
                .then(function(response){
                    app.clasificadores = response.data.clasificadores;
                    //console.log(response.data.clasificadores);
                    if(response.data.ingresosBuscados == ''){
                        app.mostrar_resultados_ingresos = false;
                    }
                    else{
                        app.mostrar_resultados_ingresos = true;
                    }                    
                });

            var parsedobj = JSON.parse(JSON.stringify(this.clasificadores));
            var partes = parsedobj[0].toString().split(',');
            //console.log(partes[0]);
            this.buscaVentanaModal(partes[0]);
        },

        buscaVentanaModal: async function(clasificador){
            
            switch (1){
                case 1:
                    this.showModal = true;
                    app.show_table_search = false
                    await axios.post('vue/ccp-crearpresupuestoingresos.php?action=cuin')
                    .then(function(response){
                        app.resultsCuin = response.data.codigos;
                        app.show_table_search = true
                        app.show_table_search = true
                        //console.log(response.data.codigos_count);
                    });
                    this.verificarCuinAgr();
                break;
            }
        },

        verificarCuinAgr: async function(){
            //console.log(this.resultsCuin);
            await axios.post('vue/ccp-crearpresupuestoingresos.php?action=searchCuentaAgr&cuentaAgr=' + this.cuentaActual)
            .then((response) => {
                
                app.verResultsCuin = response.data.codigos;
                app.verResultsCuinEliminar = response.data.codigosEliminar;
                app.valorTotal = response.data.valorTotal;
                //console.log(response.data);
                if(response.data.codigos == ''){
                    
                }
                else{
                    //app.show_table_search = true
                }
            });

            for(i=0; i < this.verResultsCuin.length; i++){
                this.cuentasCuinAgr.push(this.verResultsCuin[i]);
                //console.log(this.verResultsCuinEliminar[i]);
                this.removeItemFromArr(this.verResultsCuinEliminar[i]);
                //this.removeItemFromArrCuin(this.verResultsCuin[i]);
            }
            //console.log(this.verResultsCuin);
        },

        searchMonitorCuin: function() {
            var parsedobj = JSON.parse(JSON.stringify(app.searchCuin))
            if(parsedobj.keywordCuin == '')
            {
                this.buscaVentanaModal();
            }
            else{
                app.show_table_search = false
                var keyword = app.toFormData(app.searchCuin);
                //console.log(keyword);
                axios.post('vue/ccp-cuin.php?action=search', keyword)
                    .then(function(response){
                        
                        app.resultsCuin = response.data.codigos;
                        //console.log(response.data);
                        if(response.data.codigos == ''){
                            
                        }
                        else{
                            app.show_table_search = true
                        }
                        
                    });
                setTimeout(() => {
                    document.getElementById("end_page").scrollIntoView({behavior: 'smooth'});   
                }, 50);
                app.searchCuin.keywordCuin = '';
            }
        },

        seleccionarCuin: function(cuin){
            this.cuentasSelectCuin = [];
            this.cuin_p = '';
            this.cuentasSelectCuin = cuin;
            
            this.cuin_p = cuin[2];
        },

        agregaCuin: function(){
            //console.log(this.cuentasSelectCuin.length);
            if(this.cuentasSelectCuin.length > 0)
            {
                if(this.valorCuin > 0){
                    
                    this.cuentasSelectCuin.push(this.valorCuin);
                    //console.log(this.cuentasSelectCuin);
                    this.cuentasCuinAgr.push(this.cuentasSelectCuin);
                    this.removeItemFromArr(this.cuentasSelectCuin);
                    this.cuentasSelectCuin = [];
                    this.cuin_p = '';
                    this.valorTotal = parseFloat(this.valorTotal) + parseFloat(this.valorCuin);
                    this.valorCuin = 0;
                }else{
                    alert('Falta digitar valor');
                }
                
            }
            else{
                alert('Falta seleccionar la cuenta');
            }
        },

        eliminarCuin: function(cuenta){
            //cuenta.remove(cuenta[15]);
            this.valorTotal = parseFloat(this.valorTotal) - parseFloat(cuenta[15]);
            var i = cuenta.indexOf( cuenta[15] );
         
            if ( i !== -1 ) {
                cuenta.splice( i, 1 );
            }


            this.resultsCuin.unshift(cuenta);
            this.removeItemFromArrCuin(cuenta);

        },

        removeItemFromArr: function(item){
            var i = this.resultsCuin.indexOf( item );
            if ( i !== -1 ) {
                this.resultsCuin.splice( i, 1 );
            }
        },

        removeItemFromArrCuin: function(item){
            var i = this.cuentasCuinAgr.indexOf( item );
         
            if ( i !== -1 ) {
                this.cuentasCuinAgr.splice( i, 1 );
            }
        },

        guardarCuin: function(){

            

            var formData = new FormData();

            for(i = 0; i < this.cuentasCuinAgr.length; i++){
                formData.append("cuentasCuin[]", this.cuentasCuinAgr[i]);
            }
            
            formData.append("cuentaPresupuestal", this.cuentaActual);
            formData.append("valorTotal", this.valorTotal);
            //formData.append("cuentas", datosjeison);
            //var cuentaAct = this.cuentaActual;
            //console.log(this.valorIngresoCuenta);
            axios.post('vue/ccp-crearpresupuestoingresos.php?action=guardarCuin',
                    formData
                )
                .then(function(response){
                    //console.log(response.data);
                    //console.log(response.data.insertaBien);
                    
                    if(response.data.insertaBien){
                        app.buscarIngresos();
                        app.showModal = false;
                    }
            });
            
            
        }
    },
});