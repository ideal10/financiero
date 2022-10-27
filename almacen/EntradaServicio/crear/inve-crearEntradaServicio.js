var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        tabgroup1:'1',

        //cabecera
        consecutivo: '',
        descripcion: '',

        //gestion rp
        rp: '',
        fechaRP: '',
        descripcionRP: '',
        valorRP: '',
        saldoRP: '',
        showRP: false,
        cabeceraRP: [],
        searchRP : {keywordRP: ''},
        detallesRP: [],
        destinoCompra: [],
        cuentaDebito: [],
        valorEntrada: [],
        showDestinoCompra: false,
        destinosCompra: [],
        searchDC : {keywordDC: ''},
        posicionActual: '',
        showCuentasDebito: false,
        cuentasDebito: [],
        tercero: '',

        //articulos
        cantidadArticulos: 0,
        codigoArticulo: [],
        nombreArticulo: [],
        cantidadArticulo: [],
        valorArticulo: [],
        detalleArticulo: [],
    },

    mounted: function(){

        this.datosIniciales();
        this.datosRP();
        this.informacionDestinoCompra();
    },

    methods: 
    {
        //Desglosar array
        toFormData: function(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        datosIniciales: async function() {
            
            await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=datosIniciales')
            .then((response) => {
                
                app.consecutivo = response.data.consecutivo;
            });
        },

        datosRP: async function() {
            
            await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=listadoRP')
            .then((response) => {
                app.cabeceraRP = response.data.cabecera;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
        
            });
        },

        despliegaModalRP: function() {
          
            this.showRP = true;
        },

        searchMonitorRP: async function() {

            var keywordRP = app.toFormData(this.searchRP);
            
            await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=filtraRP', keywordRP)
            .then((response) => {
                
                app.cabeceraRP = response.data.cabecera;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
        
            });  
        },

        seleccionaRP: async function(rp) {

            this.rp = '';
            this.descripcionRP = '';
            this.valorRP = '';
            this.saldoRP = '';
            this.fechaRP = '';

            this.rp = rp[0];
            this.descripcionRP = rp[2];
            this.valorRP = rp[3];
            this.saldoRP = rp[4];
            this.fechaRP = rp[1];
            this.tercero = rp[5];

            await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=detalleRP&rp='+rp[0])
            .then((response) => {
                app.detallesRP = response.data.detalleRP;
                app.llenadoValores();
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.showRP = false;
            });
        },

        llenadoValores: function() {

            for (let i = 0; i < app.detallesRP.length; i++) {
                            
                this.valorEntrada[i] = app.detallesRP[i][17];
                this.destinoCompra[i] = '';
                this.cuentaDebito[i] = '';
            }
        },

        informacionDestinoCompra: async function() {

            await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=destinoCompra')
            .then((response) => {
                app.destinosCompra = response.data.destinoCompra;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                
            });
        },

        searchMonitorDC: async function() {

            var keywordDC = app.toFormData(this.searchDC);
            
            await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=filtraDC', keywordDC)
            .then((response) => {
                
                app.destinosCompra = response.data.destinoCompra;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
        
            });  
        },

        showModalDestinoCompra: function(index) {
            
            this.posicionActual = index;
            this.showDestinoCompra = true;
        },

        seleccionaDC: function(dc) {

            this.destinoCompra[this.posicionActual] = dc[0];
            this.posicionActual = '';
            this.destinoCompra = Object.values(this.destinoCompra);
            this.showDestinoCompra = false;
        },

        showCuentaDebito: async function(index, rp) {

            this.loading = true;
            this.posicionActual = index;

            if (this.destinoCompra[index] != '' && this.detallesRP != '') {

                var cuenta = rp[5];
                var sector = rp[18];
                var dc = this.destinoCompra[index];
                var seccion = rp[2];

                await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=cuentaDebito&cuenta='+cuenta+'&sector='+sector+'&dc='+dc+'&seccion='+seccion)
                .then((response) => {
                    
                    app.cuentasDebito = response.data.cuentasDebito;
                }).catch((error) => {
                    this.error = true;
                    console.log(error)
                }).finally(() => {
                    
                    this.loading = false;
                    this.showCuentasDebito = true;
                });  
            }
            else {
                Swal.fire('Primero selecciona un destino de compra', '', 'info');
            }
        },

        seleccionCD: function(cd) {


            this.cuentaDebito[this.posicionActual] = cd[0];
            this.cuentaDebito = Object.values(this.cuentaDebito);
            this.showCuentasDebito = false;
        },

        validaValorMax: function(posicion) {

            if (this.detallesRP[posicion][17] >= this.valorEntrada[posicion] && this.valorEntrada[posicion] >= 0) {
                
                
            }
            else {
                Swal.fire('Valor mayor al saldo disponible', '', 'info');
                this.valorEntrada[posicion] = this.detallesRP[posicion][17];
                this.valorEntrada = Object.values(this.valorEntrada);
            }
        },

        agregarArticulos: function() {

            var data = [];
            var cantidad = parseInt(this.cantidadArticulos);

            for (let i = 0; i < cantidad; i++) {

                var nombre = "cod"+i;
                this.detalleArticulo.push(nombre);
                this.detalleArticulo[nombre] = [0,1,2,3];
            }
        },

        guardar: function() {

            var fecha = document.getElementById('fecha').value;

            if (this.detallesRP != '' && this.destinoCompra != '' && this.cuentaDebito != '' && this.valorEntrada != '' && fecha != '' && this.descripcion != '') {

                Swal.fire({
                    icon: 'question',
                    title: 'Seguro que quieres guardar?',
                    showDenyButton: true,
                    confirmButtonText: 'Guardar',
                    denyButtonText: 'Cancelar',
                    }).then((result) => {
                    if (result.isConfirmed) 
                    {
                        if (result.isConfirmed) {
                            this.loading = true;
                            var formData = new FormData();
    
                            for(let i=0; i <= this.detallesRP.length-1; i++)
                            {
                                const val = Object.values(this.detallesRP[i]).length;

                                for(let x = 0; x <= val; x++) {

                                    formData.append("detallesRP["+i+"][]", Object.values(this.detallesRP[i])[x]);
                                }
  
                                formData.append('destinoCompra[]', this.destinoCompra[i]);   
                                formData.append('cuentaDebito[]', this.cuentaDebito[i]);   
                                formData.append('valorEntrada[]', this.valorEntrada[i]);    
                            }
                            
                            for (let j = 0; j <= this.codigoArticulo.length-1; j++) {

                                formData.append('codigoArticulo[]', this.codigoArticulo[j]);   
                                formData.append('nombreArticulo[]', this.nombreArticulo[j]);   
                                formData.append('cantidadArticulo[]', this.cantidadArticulo[j]);   
                                formData.append('valorArticulo[]', this.valorArticulo[j]);  
                            }

                            formData.append("rp", this.rp);
                            formData.append("fecha", fecha);
                            formData.append("descripcion", this.descripcion);
                            formData.append("tercero", this.tercero);
                            
                            axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=guardar', formData)
                            .then((response) => {
                                
                                if(response.data.insertaBien){
                                    this.loading = false;
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Se ha guardado con exito',
                                        showConfirmButton: false,
                                        timer: 1500
                                      }).then((response) => {
                                            app.redireccionar();
                                        });
                                }
                                else {
                                    Swal.fire(
                                        'Error!',
                                        'No se pudo guardar.',
                                        'error'
                                    );
                                }
                            });
                            
                        }
                    } 
                    else if (result.isDenied) 
                    {
                        Swal.fire('Guardar cancelado', '', 'info');
                    }
                })   
            }
            else {
                Swal.fire('Falta información por llenar', '', 'info');
            }
        },

        redireccionar: function()
        {
            location.href = "inve-crearEntradaServicio.php";
        },
    }
});