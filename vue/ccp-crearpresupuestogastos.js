var app = new Vue({
    el: '#myapp',
    data: {
        secciones: [], 
        divisiones: [],
        grupos: [],
        clases: [],
        subClases: [],
        subClases_captura: [],
        seccion_p: '',
        seccion_p_nombre: '',
        division_p: '',
        division_p_nombre: '',
        grupo_p: '',
        grupo_p_nombre: '',
        clase_p: '',
        clase_p_nombre: '',
        subClase_p: '',
        subClase_p_nombre: '',
        mostrarDivision: false,
        mostrarGrupo: false,
        mostrarClase: false,
        mostrarSubClase: false,
        gastos: [],
        clasificadores: [],
        resultsCuin: [],
        verResultsCuin: [],
        verResultsCuinEliminar: [],
        cuentasSubClaseAgr: [],
        cuentasSelectSubClase: [],
        valorIngresoCuenta: [],
        cuin_p: '',
        mostrar_resultados_gastos: false,
        search: {keyword: ''},
        searchCuin : {keywordCuin: ''},
        showModal: false,
        show_table_search: false,
        showModal_bienes_transportables: false,
        valorBienesTranspotables: 0,
        valorTotal: 0,
        searchBienes: {keywordBienes: ''},
        searchDivision: {keywordDivision: ''},
        searchGrupo: {keywordGrupo: ''},
        searchClase: {keywordClase: ''},
        searchSubClase: {keywordSubClase: ''},
        searchGeneral: {keywordGeneral: ''},
        mostrarSeccion: true,
        cuentaActual: ''
    },
    mounted: function(){
        this.buscarGastos();
    },
    methods: {

        searchMonitorBienes: function() {
            var keywordBienes = app.toFormData(app.searchBienes);
            app.divisiones = [];
            app.grupos = [];
            app.clases = [];
            app.subClases = [];
            app.mostrarDivision = false;
            app.mostrarGrupo = false;
            app.mostrarClase = false;
            app.mostrarSubClase = false;
            this.searchDivision= {keywordDivision: ''};
            this.searchGrupo= {keywordGrupo: ''};
            this.searchClase= {keywordClase: ''};
            this.searchSubClase= {keywordSubClase: ''};
            //console.log(keyword);
            axios.post('vue/ccp-bienestransportables.php?action=searchSeccion', keywordBienes)
                .then(function(response){
                    
                    app.secciones = response.data.secciones;
                    //console.log(response.data.codigos);
                    if(response.data.secciones == ''){
                        app.noMember = true;
                        // app.show_table_search = false
                    }
                    else{
                        app.noMember = false;
                        //app.show_table_search = true
                    }
                    
                });
                
                
        },

        fetchMembersBienes: function(){
            axios.post('vue/ccp-bienestransportables.php')
                .then(function(response){
                    app.secciones = response.data.secciones;
                });
        },

        division: function(seccion, scrollArriba = false)
        {
            //console.log(seccion[0]);
            this.searchDivision= {keywordDivision: ''};
            this.searchGrupo= {keywordGrupo: ''};
            this.searchClase= {keywordClase: ''};
            this.searchSubClase= {keywordSubClase: ''};
            app.divisiones = [];
            app.grupos = [];
            app.clases = [];
            app.subClases = [];
            this.division_p = '';
            this.division_p_nombre = '';
            this.grupo_p = '';
            this.grupo_p_nombre = '';
            this.clase_p = '';
            this.clase_p_nombre = '';
            this.subClase_p = '';
            this.subClase_p_nombre = '';
            app.mostrarGrupo = false;
            app.mostrarClase = false;
            app.mostrarSubClase = false;
            if(this.seccion_p == '' || this.seccion_p == seccion[0] || !app.mostrarDivision)
            {
                app.mostrarDivision = !app.mostrarDivision;
                //console.log(app.mostrarDivision);
            }
            if(app.mostrarDivision)
            {
                //app.mostrarProductos = !app.mostrarProductos;
                
                this.seccion_p = seccion[0];
                this.seccion_p_nombre = seccion[1];
                axios.post('vue/ccp-bienestransportables.php?seccion='+this.seccion_p)
                    .then(function(response){
                        app.divisiones = response.data.divisiones;
                        if(response.data.divisiones == ''){
                            app.mostrarDivision = false;
                        }
                        else{
                            app.mostrarDivision = true;
                        }
                    });
            }
            if(!scrollArriba)
            {
                setTimeout(function(){ document.getElementById("end_page").scrollIntoView({block: "end", behavior: "smooth"}); }, 1)
            }
        },

        searchMonitorDivision: function() {
            var keywordDivision = app.toFormData(app.searchDivision);
            //console.log(keywordDivision);
            app.grupos = [];
            app.clases = [];
            app.subClases = [];
            app.mostrarGrupo = false;
            app.mostrarClase = false;
            app.mostrarSubClase = false;
            this.searchGrupo= {keywordGrupo: ''};
            this.searchClase= {keywordClase: ''};
            this.searchSubClase= {keywordSubClase: ''};
            //console.log(this.seccion_p);
            axios.post('vue/ccp-bienestransportables.php?action=searchDivision&grupoSearch='+this.seccion_p, keywordDivision)
                .then(function(response){
                    
                    app.divisiones = response.data.divisiones;   
                    if(response.data.divisiones == ''){
                        app.noMember = true;
                        // app.show_table_search = false
                    }
                    else{
                        app.noMember = false;
                        //app.show_table_search = true
                    }
                    
                });
                
                
        },

        searchMonitorGrupos: function() {
            var keywordGrupo = app.toFormData(app.searchGrupo);
            app.clases = [];
            app.subClases = [];
            app.mostrarClase = false;
            app.mostrarSubClase = false;
            this.searchClase= {keywordClase: ''};
            this.searchSubClase= {keywordSubClase: ''};
            //console.log(this.programa_p);
            axios.post('vue/ccp-bienestransportables.php?action=searchGrupo&divisionSearch='+this.division_p, keywordGrupo)
                .then(function(response){
                    app.grupos = response.data.grupos;   
                    //console.log(app.productos);
                    if(response.data.grupos == ''){
                        app.noMember = true;
                        // app.show_table_search = false
                    }
                    else{
                        app.noMember = false;
                        //app.show_table_search = true
                    }
                    
                });
                
                
        },

        searchMonitorClases: function() {
            var keywordClase = app.toFormData(app.searchClase);
            app.subClases = [];
            app.mostrarSubClase = false;
            this.searchSubClase= {keywordSubClase: ''};
            //console.log(this.grupo_p);
            axios.post('vue/ccp-bienestransportables.php?action=searchClase&grupoSearch='+this.grupo_p, keywordClase)
                .then(function(response){
                    app.clases = response.data.clases;   
                    //console.log(app.productos);
                    if(response.data.clases == ''){
                        app.noMember = true;
                        // app.show_table_search = false
                    }
                    else{
                        app.noMember = false;
                        //app.show_table_search = true
                    }
                    
                });
                
                
        },

        searchMonitorSubClases: function() {
            var keywordSubClase = app.toFormData(app.searchSubClase);
            //console.log(this.programa_p);
            axios.post('vue/ccp-bienestransportables.php?action=searchSubClase&subClaseSearch='+this.clase_p, keywordSubClase)
                .then(function(response){
                    app.subClases = response.data.subClases;   
                    //console.log(app.productos);
                    if(response.data.subClases == ''){
                        app.noMember = true;
                        // app.show_table_search = false
                    }
                    else{
                        app.noMember = false;
                        //app.show_table_search = true
                    }
                    
                });
                
                
        },

        buscarGrupo: function(division, scrollArriba = false)
        {
            this.searchGrupo= {keywordGrupo: ''};
            this.searchClase= {keywordClase: ''};
            this.searchSubClase= {keywordSubClase: ''};
            app.grupos = [];
            app.clases = [];
            app.subClases = [];
            app.mostrarClase = false;
            app.mostrarSubClase = false;
            this.grupo_p = '';
            this.grupo_p_nombre = '';
            this.clase_p = '';
            this.clase_p_nombre = '';
            this.subClase_p = '';
            this.subClase_p_nombre = '';
            if(this.division_p == '' || this.division_p == division[0] || !app.mostrarGrupo)
            {
                app.mostrarGrupo = !app.mostrarGrupo;
                
            }
            
            if(app.mostrarGrupo)
            {
                //app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.division_p = division[0];
                this.division_p_nombre = division[1];
                //console.log(division);
                axios.post('vue/ccp-bienestransportables.php?division='+this.division_p)
                    .then(function(response){
                        app.grupos = response.data.grupos;
                        //console.log(response);
                        if(response.data.grupos == ''){
                            app.mostrarGrupo = false;
                        }
                        else{
                            app.mostrarGrupo = true;
                        }
                    });
            }
            if(!scrollArriba)
            {
                setTimeout(function(){ document.getElementById("end_page").scrollIntoView({behavior: "smooth"}); }, 1)

            }
        },

        buscarClase: function(grupo, scrollArriba = false)
        {
            this.searchClase= {keywordClase: ''};
            this.searchSubClase= {keywordSubClase: ''};
            app.clases = [];
            app.subClases = [];
            app.mostrarSubClase = false;
            app.searchProduct = {keywordProduct: ''};
            this.clase_p = '';
            this.clase_p_nombre = '';
            this.subClase_p = '';
            this.subClase_p_nombre = '';
            //app.productos = [];
            if(this.grupo_p == '' || this.grupo_p == grupo[0] || !app.mostrarClase)
            {
                app.mostrarClase = !app.mostrarClase;
            }
            
            if(app.mostrarClase)
            {
                //app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.grupo_p = grupo[0];
                this.grupo_p_nombre = grupo[1];
                //console.log();
                axios.post('vue/ccp-bienestransportables.php?grupo='+this.grupo_p)
                    .then(function(response){
                        app.clases = response.data.clases;
                        if(response.data.clases == ''){
                            app.mostrarClase = false;
                        }
                        else{
                            app.mostrarClase = true;
                        }
                    });
            }
            if(!scrollArriba)
            {
                setTimeout(function(){ document.getElementById("end_page").scrollIntoView({behavior: "smooth"}); }, 1)

            }
        },
        
        buscarSubclase: function(clase, scrollArriba = false)
        {
            this.searchSubClase= {keywordSubClase: ''};
            //app.productos = [];
            app.subClases = [];
            this.subClase_p = '';
            this.subClase_p_nombre = '';
            if(this.clase_p == '' || this.clase_p == clase[0] || !app.mostrarSubClase)
            {
                app.mostrarSubClase = !app.mostrarSubClase;
            }
            
            if(app.mostrarSubClase)
            {
                //app.mostrarSiguienteNivel = !app.mostrarSiguienteNivel;
                this.clase_p = clase[0];
                this.clase_p_nombre = clase[1];
                //console.log();
                axios.post('vue/ccp-bienestransportables.php?clase='+this.clase_p)
                    .then(function(response){
                        app.subClases = response.data.subClases;
                        if(response.data.subClases == ''){
                            app.mostrarSubClase = false;
                        }
                        else{
                            app.mostrarSubClase = true;
                        }
                    });
            }
            if(!scrollArriba)
            {
                setTimeout(function(){ document.getElementById("end_page").scrollIntoView({behavior: "smooth"}); }, 1)

            }
        },

        buscarGastos: function(){
            axios.post('vue/ccp-crearpresupuestogastos.php')
                .then((response) => {
                    app.gastos = response.data.gastos;
                    app.valorIngresoCuenta = response.data.valorPorCuenta;
                    if(app.gastos == ''){
                        app.mostrar_resultados_gastos = false;
                    }else{
                        app.mostrar_resultados_gastos = true;
                    }
                });
        },

        searchMonitor: function(){
            var keyword = app.toFormData(app.search);
            axios.post('vue/ccp-crearpresupuestogastos.php?action=search', keyword)
                .then(function(response){
                    app.gastos = response.data.ingresosBuscados;
                    if(response.data.ingresosBuscados == ''){
                        app.mostrar_resultados_gastos = false;
                    }
                    else{
                        app.mostrar_resultados_gastos = true;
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
            this.cuentasSubClaseAgr = [];
            await axios.post('vue/ccp-crearpresupuestogastos.php?action=buscarClasificadores&cuentaIngreso=' + cuenta)
                .then(function(response){
                    app.clasificadores = response.data.clasificadores;
                    //console.log(response.data);
                    if(response.data.ingresosBuscados == ''){
                        app.mostrar_resultados_gastos = false;
                    }
                    else{
                        app.mostrar_resultados_gastos = true;
                    }                    
                });
                //console.log(this.clasificadores);
            var parsedobj = JSON.parse(JSON.stringify(this.clasificadores));
            //var partes = parsedobj[0].toString().split(',');
            //console.log(partes[0]);
            
            this.buscaVentanaModal(parsedobj[0]);
        },

        buscaVentanaModal: async function(clasificador){
            //console.log(clasificador);
            if(clasificador != undefined){
                var clasificadorModal = clasificador[0];
                console.log(clasificadorModal);
                switch (clasificadorModal){
                    case 1:
                        this.showModal = true;
                        app.show_table_search = false
                        await axios.post('vue/ccp-crearpresupuestogastos.php?action=cuin')
                        .then(function(response){
                            app.resultsCuin = response.data.codigos;
                            app.show_table_search = true
                            app.show_table_search = true
                            //console.log(response.data.codigos_count);
                        });
                        this.verificarCuinAgr();
                    break;

                    case "2":
                        this.showModal_bienes_transportables = true;
                        app.show_table_search = false;
                        this.fetchMembersBienes();
                        await axios.post('vue/ccp-crearpresupuestogastos.php?action=bienesTransportables')
                        .then(function(response){
                            app.resultsCuin = response.data.codigos;
                            app.show_table_search = true
                            //console.log(response.data.codigos_count);
                        });
                        this.verificarBienesAgr();
                    break;
                }
            }else{
                alert('Falta programar clasificador para esta cuenta. ');
            }
            
        },

        verificarBienesAgr: async function(){
            //console.log(this.resultsCuin);
            await axios.post('vue/ccp-crearpresupuestogastos.php?action=searchCuentaAgr&cuentaAgr=' + this.cuentaActual)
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
                this.cuentasSubClaseAgr.push(this.verResultsCuin[i]);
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

        seleccionarBienes: function(subClase){
            /*this.cuentasSelectSubClase = [];
            this.cuin_p = '';*/
            this.cuentasSelectSubClase = subClase;
            
            //this.cuin_p = cuin[2];

            this.subClase_p = subClase[0];
            this.subClase_p_nombre = subClase[1];
        },

        agregaBienesTranspotables: function(){
            //console.log(this.cuentasSelectSubClase.length);
            if(this.cuentasSelectSubClase.length > 0)
            {
                if(this.valorBienesTranspotables > 0){
                    
                    this.cuentasSelectSubClase.push(this.valorBienesTranspotables);
                    //console.log(this.cuentasSelectSubClase);
                    this.cuentasSubClaseAgr.push(this.cuentasSelectSubClase);
                    this.removeItemFromArr(this.cuentasSelectSubClase);
                    this.cuentasSelectSubClase = [];
                    this.cuin_p = '';
                    this.valorTotal = parseFloat(this.valorTotal) + parseFloat(this.valorBienesTranspotables);
                    this.valorBienesTranspotables = 0;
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
            var i = this.cuentasSubClaseAgr.indexOf( item );
         
            if ( i !== -1 ) {
                this.cuentasSubClaseAgr.splice( i, 1 );
            }
        },

        guardarBienes: function(){

            var formData = new FormData();

            for(i = 0; i < this.cuentasSubClaseAgr.length; i++){
                formData.append("cuentasSubclase[]", this.cuentasSubClaseAgr[i]);
            }
            
            formData.append("cuentaPresupuestal", this.cuentaActual);
            formData.append("valorTotal", this.valorTotal);
            //formData.append("cuentas", datosjeison);
            //var cuentaAct = this.cuentaActual;
            //console.log(this.valorIngresoCuenta);
            axios.post('vue/ccp-crearpresupuestogastos.php?action=guardarBienes',
                    formData
                )
                .then(function(response){
                    //console.log(response.data);
                    //console.log(response.data.insertaBien);
                    
                    if(response.data.insertaBien){
                        app.buscarGastos();
                        app.showModal_bienes_transportables = false;
                    }
            });
            
            
        }
    },
});