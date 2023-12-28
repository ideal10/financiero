
const URL = 'presupuesto_ccpet/clasificadores/ccp-seleccionarcuentasingresos.php';
import { ordenarArbol } from './../../funciones.js'

const app = Vue.createApp({
    data() {
      return {
        loading: false,
        rubrosIngresos: [],
        rubrosSeleccionados: [],
        myStyleSeleccionados: {
            backgroundColor: '#12DB67',
        },
        rubrosAgregados: [],
        mostarRubrosSeleccionados: false,
        rubrosSeleccionadosModal: [],
        rubrosGuardados: []
      }
    },

    created() {
        this.cargarCuentas();
    },

    mounted() {
       
    },

    computed: {
        mostrarGuardarRubros(){
            return this.rubrosSeleccionados.length != this.rubrosGuardados.length ? true : false
        },

        mostrarBotonVisuaizarRubros(){
            return this.rubrosSeleccionados.length == this.rubrosGuardados.length ? true : false
        }
    },

    methods: {
        
        getParametros(name){
            //Captura parametros
            name = name.replace(/[\[]/, "\\[").replace(/[\]]/, "\\]");
            var regex = new RegExp("[\\?&]" + name + "=([^&#]*)"),
            results = regex.exec(location.search);
            return results === null ? "" : decodeURIComponent(results[1].replace(/\+/g, " "));
        },

        async cargarCuentas() {

            this.loading = true;

            /* this.tipo_comp = this.getParametros('tipo_comprobante');
            let formData = new FormData();
            formData.append("tipo_comp", this.tipo_comp); */
            
            await axios.post(URL)
            .then((response) => {
                if(response.data.cuentasIngresosSeleccionadas != null){
                    this.rubrosGuardados = response.data.cuentasIngresosSeleccionadas;
                    //this.rubrosSeleccionados = response.data.cuentasIngresosSeleccionadas;
                }
                if(response.data.accounts){
                    this.rubrosIngresos = response.data.accounts;
                }else{
                    //agregar error de busqueda
                    Swal.fire({
                        position: 'top-end',
                        icon: 'error',
                        title: 'No se encontraron resultados',
                        showConfirmButton: false,
                        timer: 1500
                    })
                }
                
                
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
            });
            this.filtrarRubrosAgregados();
        },

        filtrarRubrosAgregados(){
          this.rubrosAgregados = this.rubrosIngresos.filter((rubro) => rubro[2] === 'A');

          const copyOfRubrosGuardados = JSON.parse(JSON.stringify(this.rubrosGuardados))
          
          this.rubrosSeleccionados = copyOfRubrosGuardados;
        },

        guardarRubros(){
            if(this.rubrosSeleccionados.length != ''){

                Swal.fire({
                    title: 'Esta seguro de guardar?',
                    text: "Guardar rubros en la base de datos, confirmar campos!",
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Si, guardar!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        var formData = new FormData();

                        for(let i=0; i <= this.rubrosSeleccionados.length-1; i++){
                            const val = Object.values(this.rubrosSeleccionados[i]).length;
                            
                            for(let x = 0; x <= val; x++){
                                formData.append("detallesAd["+i+"][]", Object.values(this.rubrosSeleccionados[i])[x]);
                            }
                            
                        }

                        /* this.rubrosSeleccionados.map((b, i) => {
                            
                            formData.append("detallesAd["+i+"][]", Object.values(b));
                        }) */
                    
                        axios.post(URL + '?action=guardarRubros', formData)
                        .then((response) => {
                            
                            if(response.data.insertaBien){
                                Swal.fire({
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'Los rubros se han guardado; con Exito',
                                    showConfirmButton: false,
                                    timer: 1500
                                }).then((response) => {
                                        this.redireccionar();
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
                    'Falta informaci&oacute;n para guardar clasificaci&oacute;n.',
                    'Verifique que todos los campos esten diligenciados.',
                    'warning'
                );
            }
        },

        selRubro(rubro){

            if(rubro != undefined && rubro[2] == 'C'){
                const parsedobj = JSON.stringify(this.rubrosSeleccionados);
                if(parsedobj.includes(rubro[0])){
                    
                    this.removeItemFromArr(rubro);
                }else{
                    this.rubrosSeleccionados.push(rubro);
                }
                
            }else{
                Swal.fire(
                    'Tipo de cuenta incorrecto.',
                    'Escoger una cuenta de captura (C)',
                    'warning'
                );
            }
        },

        removeItemFromArr(item){
            var i = this.rubrosSeleccionados.findIndex( (element) => {
                return element[0] === item[0]
            });
            console.log(i);
            if ( i !== -1 ) {
                this.rubrosSeleccionados.splice( i, 1 );
            }
        }, 

        estaEnArray(rubro){
            const parsedobj = JSON.stringify(this.rubrosSeleccionados);
            return parsedobj.includes(rubro)
        },

        visualizarCuentas(){
            this.rubrosSeleccionadosModal = ordenarArbol(this.rubrosAgregados, this.rubrosSeleccionados);
            this.mostarRubrosSeleccionados = true;
        },

        redireccionar(){
            
            location.href ="ccp-seleccionarcuentasingresos.php";
        },

        excel() {
            document.form2.action="ccp-excelrubrosseleccionados.php";
            document.form2.target="_BLANK";
            document.form2.submit();
        },

        toFormData(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

    }
})

app.mount('#myapp')