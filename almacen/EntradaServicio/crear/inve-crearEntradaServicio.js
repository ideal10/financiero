var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        tabgroup1:'1',

        //cabecera
        consecutivo: '',
        descripcion: '',
        tipoMovimiento: '1',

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
        detalleArticulo: [],
        formato: [
            {codigo: '', nombre: '', cantidad: '', valor: ''},
        ],
        cantidadArticulos: 0,
        codigoArticulos: [],
        nombreArticulos: [],
        cantidad: [],
        valorArticulos: [],
        detalleArticuloManual: [],

        //Reversion
        consecutivoRev: '',
        descripcionRev: '',
        rpRev: '',
        valorRev: '',
        showForm: false,
        detallesEntradas: [],
        searchCD : {keywordCD: ''},

        articulos: [],
        showArticulos: false,
        searchArt : {keywordArt: ''},
        posicionArticulo: '',
    },

    mounted: function(){

        this.datosIniciales();
        this.datosRP();
        this.informacionDestinoCompra();
        this.traeArticulos();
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

            if (this.destinoCompra[index] != '' && this.detallesRP != '') {

                this.loading = true;
                this.posicionActual = index;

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

        subirExcel: async function() {
            
            const input = document.getElementById("archivoExcel");
            await readXlsxFile(input.files[0]).then((rows) => {

                this.detalleArticulo = rows;
            })
            
            this.elimina();
        },

        elimina: function() {
            this.detalleArticulo.splice(0, 1);
        },

        bajarExcel: function() {

            const workbook = XLSX.utils.book_new();
            const worksheet = XLSX.utils.json_to_sheet(this.formato);
            XLSX.utils.book_append_sheet(workbook, worksheet, "formato");
            XLSX.writeFile(workbook, "formato.xlsx");
        },

        llenarCantidadArticulos: function() {

            if (parseInt(this.cantidadArticulos) >= 0) {
                if (this.cantidadArticulos < this.detalleArticuloManual.length) {
                    this.detalleArticuloManual = [];    
                }
                
                for (let i = 0; i < this.cantidadArticulos; i++) {
                    this.detalleArticuloManual[i] = 0;
                }
                this.detalleArticuloManual = Object.values(this.detalleArticuloManual);
            }
            else {
                Swal.fire("Error", "Cantidad mayor de articulos debe ser mayor a cero", "warning");
                this.cantidadArticulos = '';
                this.detalleArticuloManual = [];
            }
            
        },

        validaCantidad: function(index) {

            if(this.cantidad[index] <= 0) {
                Swal.fire("Error", "Cantidad menor a cero", "warning");
                this.cantidad[index] = '';
                this.cantidad = Object.values(this.cantidad);
            } 
        },

        validaValor: function(index) {

            if (this.valorArticulos[index] <= 0) {
                Swal.fire("Error", "Valor articulo menor a cero", "warning");
                this.valorArticulos[index] = '';
                this.valorArticulos = Object.values(this.valorArticulos);
            }
        },

        traeFormulariosCreados: async function() {
            this.loading = true;

            await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=listadoFormularios')
            .then((response) => {
                app.detallesEntradas = response.data.datos;
                console.log(response.data);
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
                this.showForm = true;
            });
        },

        searchMonitoEntrada: async function() {

            var keywordCD = app.toFormData(this.searchCD);
            
            await axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=filtrarEntrada', keywordCD)
            .then((response) => {
                
                app.detallesEntradas = response.data.datos;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
        
            });  
        },

        seleccionarEntradaServicio: function(entrada) {

            this.consecutivoRev = entrada[0];
            this.rpRev = entrada[3];
            this.valorRev = entrada[4];
            this.showForm = false;
        },

        guardar: function() {

            if (this.tipoMovimiento == '1'){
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
    
                                for(let i=0; i <= this.detalleArticulo.length-1; i++)
                                {
                                    const val = Object.values(this.detalleArticulo[i]).length;
    
                                    for(let x = 0; x <= val; x++) {
    
                                        formData.append("detalleArticulo["+i+"][]", Object.values(this.detalleArticulo[i])[x]);
                                    } 
                                }
    
                                for (let i = 0; i < this.codigoArticulos.length; i++) {
                                    
                                    formData.append('codigoArticulos[]', this.codigoArticulos[i]);   
                                    formData.append('nombreArticulos[]', this.nombreArticulos[i]);   
                                    formData.append('cantidad[]', this.cantidad[i]);   
                                    formData.append('valorArticulos[]', this.valorArticulos[i]);   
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
            }
            else if (this.tipoMovimiento = '3') {

                var fechaRev = document.getElementById('fechaRev').value;

                if (this.consecutivoRev != '' && fechaRev != '' && this.descripcionRev != '' && this.rpRev != '' && this.valorRev != '') {

                    Swal.fire({
                        icon: 'question',
                        title: 'Seguro que quiere reversar?',
                        showDenyButton: true,
                        confirmButtonText: 'Reversar',
                        denyButtonText: 'Cancelar',
                        }).then((result) => {
                        if (result.isConfirmed) 
                        {
                            if (result.isConfirmed) {
                                this.loading = true;
                                var formData = new FormData();
    
                                formData.append("consecutivoRev", this.consecutivoRev);
                                formData.append("fechaRev", fechaRev);
                                formData.append("descripcionRev", this.descripcionRev);
                                formData.append("valorRev", this.valorRev);
                                formData.append("rpRev", this.rpRev);
                                
                                axios.post('almacen/EntradaServicio/crear/inve-crearEntradaServicio.php?action=guardarRev', formData)
                                .then((response) => {
                                    
                                    if(response.data.insertaBien){
                                        this.loading = false;
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Se ha reversado con exito',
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
                            Swal.fire('Reversar cancelado', '', 'info');
                        }
                    })  
                }
                else {
                    Swal.fire('Falta información por llenar', '', 'info');
                }
            }

            
        },

        redireccionar: function()
        {
            location.href = "inve-crearEntradaServicio.php";
        },

        traeArticulos: async function() {

            await axios.post('almacen/EntradaServicio/visualizar/inve-visualizarEntradaServicio.php?action=articulos')
            .then((response) => {
                
                app.articulos = response.data.articulos;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                
            });
        },

        despliegaArticulos: function(posicion) {

            this.showArticulos = true;
            this.posicionArticulo = posicion;
        },

        searchMonitoArticulo: async function() {

            var keywordArt = app.toFormData(this.searchArt);
            
            await axios.post('almacen/EntradaServicio/visualizar/inve-visualizarEntradaServicio.php?action=filtraArticulo', keywordArt)
            .then((response) => {
                app.articulos = response.data.articulos;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
        
            });  
        },

        seleccionaArticulo: function(articulo) {

            this.codigoArticulos[this.posicionArticulo] = articulo[0];
            this.nombreArticulos[this.posicionArticulo] = articulo[1];
            this.posicionArticulo = '';
            this.showArticulos = false;
        },
    }
});