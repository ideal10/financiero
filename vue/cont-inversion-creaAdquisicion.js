var app = new Vue({
    el: '#myapp',
    data:{
        id: '',
        valor: '',
        variable: '',
        _valor: '',
        v: '',
        numero:0,
        vigencia:0,
        nombre: '',
        tipo: 'Gasto',
        tipogf: 'I2',
        correlacion: '',
        conceptos: [],
        conceptoContableHermano: '',
        fecha: '',
        cuenta: '',
        cuentaDebito: '',
        debcred: '',
        debcred2: '',
        nombreCuenta: '',
        nombreCuentaDebito: '',
        showModal_cuentas: false,
        showModal_cuentas_debito: false,
        searchCuenta : {keywordCuenta: '', keywordCuenta2: ''},
        cuentasContables: [],
        cuentasContablesDebito: [],
        debcredOpciones: ['DEBITO', 'CREDITO'],
        centroCostos: [],
        cc: '',
        cc2: '',
        detalles: [],
        detalles2: [],
        numeroRecarga: '', //Variable usada para ir al editar de ese codigo despuès que se guarda
        isActiveCred: true,
        isActiveDeb: false,
        cuentaAsociada: '',
        cuentasCredito: [],
        nombreCuentaCreditoDetalles2: '',
    },

    mounted: function(){
        this.inicializaCodigo();
        this.precargacuentas();
        this.precargacuentasdebito();
    },

    methods: {

        inicializaCodigo: async function(){
            await axios.post('vue/cont-inversion-creaAdquisicion.php?tipogf=' + this.tipogf)
            .then((response) => {
                //console.log(response.data.codigo);
                app.numero = response.data.codigo;
                //console.log(response.data.conceptos);
                app.conceptos = response.data.conceptos;
                app.centroCostos = response.data.centroCostos;
                // app.show_table_search = true

                this.numeroRecarga = this.numero;
            });
        },

        precargacuentas: function(){
            
            
            axios.post('vue/cont-inversion-creaAdquisicion.php?action=buscarCuentas')
            .then((response) => {
                
                app.cuentasContables = response.data.cuentas;
                
            });
        },

        precargacuentasdebito: function(){

            axios.post('vue/cont-inversion-creaAdquisicion.php?action=buscarCuentasDebito')
            .then((response) => {

             
                app.cuentasContablesDebito = response.data.cuentas;
            
            });
        },

        despliegamodal2: function()
        {   
            app.showModal_cuentas = true

            axios.post('vue/cont-inversion-creaAdquisicion.php?action=buscarCuentas')
            .then((response) => {
                
                
                
            });
        },

        despliegamodalDebito: function()
        {
            app.showModal_cuentas_debito = true;

            axios.post('vue/cont-inversion-creaAdquisicion.php?action=buscarCuentasDebito')
            .then((response) => {


            });
        },

        buscarCta: function(){

            if(this.cuenta != '' && this.showModal_cuentas == false){

                if(this.cuenta.length == 9){

                    axios.post('vue/cont-inversion-creaAdquisicion.php?action=buscaCta&cuenta=' + this.cuenta)
                    .then((response) => {

                        this.nombreCuenta = response.data.nombreCuenta;
                        //console.log(this.nombreCuenta);
                        this.debcred = response.data.naturalezaCuenta;
                        //console.log(this.debcred);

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

        buscarCta2: function(){

            if(this.cuentaDebito != '' && this.showModal_cuentas_debito == false){

                if(this.cuentaDebito.length == 9){

                    axios.post('vue/cont-inversion-creaAdquisicion.php?action=buscaCta2&cuenta=' + this.cuentaDebito)
                    .then((response) => {

                        this.nombreCuentaDebito = response.data.nombreCuenta;
                        //console.log(this.nombreCuenta);
                        this.debcred2 = response.data.naturalezaCuenta;
                        //console.log(this.debcred);

                        if(response.data.nombreCuenta == '' || response.data.nombreCuenta == null){
                            alert('Esta cuenta no esta creada en el catalogo.');
                            document.getElementById("cuentaDebito").focus();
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

        searchMonitorCuenta: function(){
            var keywordCuenta = app.toFormData(app.searchCuenta);
            axios.post('vue/cont-inversion-creaAdquisicion.php?action=filtrarCuentas', keywordCuenta)
            .then((response) => {   
                app.cuentasContables = response.data.cuentas;
                
            });
        },

        searchMonitorCuentaDebito: function(){
            var keywordCuenta = app.toFormData(app.searchCuenta);
            axios.post('vue/cont-inversion-creaAdquisicion.php?action=filtrarCuentasDebito', keywordCuenta)
            .then((response) => {
                app.cuentasContablesDebito = response.data.cuentas;
                
            });
        },

        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        agregarDetalle: function(){

            var fec = document.getElementById('fecha').value;
            var cuentaCredito = [];

            if(this.cuenta != '' && fec != '' && this.debcred != '' && this.cc != '' && this.nombreCuenta != ''){
                var detallesAgr = [];
                detallesAgr.push(fec);
                detallesAgr.push(this.cuenta);
                detallesAgr.push(this.nombreCuenta);
                detallesAgr.push(this.cc);
                detallesAgr.push(this.debcred);
                this.nombreCuentaCreditoDetalles2 = this.nombreCuenta;
                cuentaCredito.push(this.cuenta);
                
                
                //console.log(this.cuenta);
                //console.log(cuentaCredito);
                this.cuentasCredito.push(cuentaCredito);
                this.detalles.push(detallesAgr);
                //console.log(this.cuentasCredito);
                
                this.nombreCuenta = '';
                this.cuenta = '';
                this.searchCuenta.keywordCuenta = '';
                //------------------
                //console.log(this.detalles);
            }else{
                alert('Falta informacion para agregar');
            }
        },

        agregarDetalle2: function()
        {
            var fec2 = document.getElementById('fecha2').value;
            

            if(this.cuentaAsociada != '' && this.cuentaDebito != '' && fec2 != '' && this.debcred2 != '' && this.cc2 != '' && this.nombreCuentaDebito != ''){
                var detallesAgr = [];
                detallesAgr.push(fec2);
                detallesAgr.push(this.cuentaDebito);
                detallesAgr.push(this.nombreCuentaDebito);
                detallesAgr.push(this.cc2);
                detallesAgr.push(this.debcred2);
                detallesAgr.push(this.cuentaAsociada);
                detallesAgr.push(this.nombreCuentaCreditoDetalles2);
                
                
                //console.log(this.cuenta);
                //console.log(cuentaCredito);
                
                this.detalles2.push(detallesAgr);
                //console.log(this.cuentasCredito);
                
                this.cuentaDebito = '';
                this.nombreCuentaDebito = '';
                this.searchCuenta.keywordCuenta = '';
                this.cuentaAsociada = '';
                //------------------
                //console.log(this.detalles);
            }else{
                alert('Falta informacion para agregar');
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

        seleccionarCuentaDebito: function(cuentaSelec){
            if(cuentaSelec[5] == 'Auxiliar'){
                this.cuentaDebito = cuentaSelec [0];
                this.nombreCuentaDebito = cuentaSelec [1];
                this.debcred2 = cuentaSelec [2];
                this.showModal_cuentas_debito = false;
                
            }else{
                alert('Debe seleccionar una cuenta de tipo Auxiliar');
            }
            
        },

        eliminarCuentaCredito: function (item ) {
            console.log(this.cuentasCredito);
            for(var j = 0; j < this.cuentasCredito.length; j++)
            {
                var i = this.cuentasCredito[j][j].indexOf( item );
                console.log(i);
                if ( i !== -1 ) {
                    this.cuentasCredito.splice( i, 1 );
                }
            }
        },

        eliminarDetalle: function(detalleEliminar){
            
            //console.log(detalleEliminar);
            
            
            
            for(var i = 0; i < this.detalles2.length; i++)
            {
                if(detalleEliminar[1] == this.detalles2[i][5])
                {
                    var valorEncontradoIgual = 'S';
                    
                    
                }
                
            }

            if(valorEncontradoIgual != 'S')
            {
                this.removeItemFromArr(detalleEliminar);
                console.log(detalleEliminar[1]);
                this.eliminarCuentaCredito(detalleEliminar[1])
            }
            else
            {
                alert('NO se puede eliminar una cuenta CREDITO que ya tenga cuenta/s DEBITO asociadas.');
            }
        },

        removeItemFromArr: function(item){
            var i = this.detalles.indexOf( item );
            if ( i !== -1 ) {
                this.detalles.splice( i, 1 );
            }
        },

        eliminarDetalle2: function(detalleEliminar){
            
            this.removeItemFromArr2(detalleEliminar);
        },

        removeItemFromArr2: function(item){
            var i = this.detalles2.indexOf( item );
            if ( i !== -1 ) {
                this.detalles2.splice( i, 1 );
            }
        },

        guardar: function(){
            if(this.nombre != '' && this.detalles.length > 0){

                var formData = new FormData();
                for(var x = 0; x < this.detalles.length; x++){
                    formData.append("detallesAgr[]", this.detalles[x]);
                }
                
                formData.append("nombre", this.nombre);
                formData.append("tipo", this.tipogf);
                formData.append("codigo", this.numero);
                formData.append("correlacion", this.correlacion);
                formData.append("conceptoContableHermano", this.conceptoContableHermano);

                for(var x = 0; x < this.detalles2.length; x++){
                    formData.append("detallesAgr2[]", this.detalles2[x]);
                }

                axios.post('vue/cont-inversion-creaAdquisicion.php?action=guardar',
                    formData
                    )
                    .then(function(response){
                        //console.log(response.data);
                        if(response.data.insertaBien){
                            location.href="cont-inversion-editaAdquisicion.php?is="+app.numeroRecarga;
                        }
                });

            }
            else
            {
                alert('Falta informacion para guardar.');
            }
        },

        mostarCuentaCred: function(){
            this.isActiveCred = true;
            this.isActiveDeb = false;
        },

        mostarCuentaDeb: function(){
            this.isActiveCred = false;
            this.isActiveDeb = true;
        },


    },
})
