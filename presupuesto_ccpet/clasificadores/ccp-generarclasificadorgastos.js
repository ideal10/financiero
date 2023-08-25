
const URL = 'presupuesto_ccpet/clasificadores/ccp-generarclasificadorgastos.php';
import { ordenarArbol, buscaNombreRubros } from './../../funciones.js'

const app = Vue.createApp({
    data() {
      return {
        results: [],
        show_table_search: false,
        show_resultados: true,
        get_code: [],
        get_code_1: [],
        myStyle: {
            backgroundColor: '#12DB67',
            color: 'white'
        },
        clasificador_selected: false,
        error_selecciona_clasi: false,
        error_name_cla_empty: false,
        name_clasificador: '',
        success_registro_clasi: false,
        codigo_padre_seleccion: '',

        loading: false,
        rubrosInicial: [],
        rubrosAd: [],
        rubrosJoin: [],
        rubrosTrasladosCred: [],
        accounts: [],
        accountsAux: [],
        accountsMayor: [],
        fuentes: [],
        arbol: [],
        arbolInv: [],
        rubrosInv: [],
        rubrosAdInv: [],
        rubrosTrasladosCredInv: [],
        nombreRubrosInv: [],
      }
    },

    mounted() {
        this.loading = false;
        this.cargarParametros();
    },

    computed: {
      
    },

    methods: {

        async cargarParametros(){

            this.loading = true;
            
            await axios.post(URL)
            .then((response) => {
                /* if(response.data.rubrosInicial != null) */
                this.rubrosInicial = response.data.rubrosInicial;
                this.rubrosAd = response.data.rubrosAd;
                this.rubrosTrasladosCred = response.data.rubrosTrasladosCred;
                this.accounts = response.data.accounts;
                this.fuentes = response.data.fuentes;
                this.rubrosInv = response.data.rubrosInv;
                this.rubrosAdInv = response.data.rubrosAdInv;
                this.rubrosTrasladosCredInv = response.data.rubrosTrasladosCredInv;
                this.nombreRubrosInv = response.data.nombreRubrosInv;

            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
                this.auxiliarMayor();
                this.orderAccounts();
            });
        },

        async orderAccounts(){

            //concatenar y filtrar los rubros que se utilizaron en el presupuesto inicial, adicion y traslados cred.
            const rubros = this.rubrosInicial.concat(this.rubrosAd, this.rubrosTrasladosCred);
            const dataArr = new Set(rubros);

            const nombresRubros = this.accountsAux.concat(this.fuentes);

            //this.rubrosJoin = buscaNombreRubros([...dataArr], this.accountsAux, this.fuentes);
            this.rubrosJoin = buscaNombreRubros([...dataArr], nombresRubros);

            this.arbol = await ordenarArbol(this.accountsMayor, this.rubrosJoin);

            const rubrosInv = this.rubrosInv.concat(this.rubrosAdInv, this.rubrosTrasladosCredInv);
            const dataArrInv = new Set(rubrosInv);

            const nombresRubrosInv = this.nombreRubrosInv.concat(this.fuentes);

            this.rubrosJoinInv = buscaNombreRubros([...dataArrInv], nombresRubrosInv);

            this.arbolInv = await ordenarArbol(this.nombreRubrosInv, this.rubrosJoinInv);

            console.log(this.rubrosJoin);

            this.results = this.rubrosJoin.concat(this.rubrosJoinInv);

        },

        auxiliarMayor(){
            this.accountsAux = this.accounts.filter(element => element[2] == 'C');
            this.accountsMayor = this.accounts.filter(element => element[2] == 'A');
        },

        estaEnArray(condigo){
            return false
        },

        /* estaEnArray(codigos){
            console.log(this.get_code);
            for( i = 0; i < this.get_code.length; i++ )
            {
                if(this.get_code[i][0].length == 1){
                    if(this.get_code[i][0] == codigos[1].slice(0,1)){
                        return true
                    }
                }
                else if(this.get_code[i][0].length == 3){
                    if(this.get_code[i][0] == codigos[1].slice(0,3)){
                        return true
                    }
                }
                else if(this.get_code[i][0].length == 6){
                    if(this.get_code[i][0] == codigos[1].slice(0,6)){
                        return true
                    }
                }else if(this.get_code[i][0].length == 9){
                    if(this.get_code[i][0] == codigos[1].slice(0,9)){
                        return true
                    }
                }else if(this.get_code[i][0].length == 13){
                    if(this.get_code[i][0] == codigos[1].slice(0,13)){
                        return true
                    }
                }else if(this.get_code[i][0].length == 16){
                    if(this.get_code[i][0] == codigos[1].slice(0,16)){
                        return true
                    }
                }else if(this.get_code[i][0].length == 19){
                    if(this.get_code[i][0] == codigos[1].slice(0,19)){
                        return true
                    }
                }else if(this.get_code[i][0].length == 22){
                    if(this.get_code[i][0] == codigos[1].slice(0,22)){
                        return true
                    }
                }else if(this.get_code[i][0].length == 25){
                    if(this.get_code[i][0] == codigos[1].slice(0,25)){
                        return true
                    }
                }else if(this.get_code[i][0].length == 28){
                    if(this.get_code[i][0] == codigos[1].slice(0,28)){
                        return true
                    }
                }
            }
        }, */

        removeItemFromArr(item){
            var parsedobjCode =  []
            parsedobjCode = JSON.stringify(this.get_code);
            var i = parsedobjCode.indexOf( item );
            this.get_code = [];
            if ( i !== -1 ) {
                parsedobjCode.splice( i, 1 );
            }
            this.get_code = parsedobjCode;
        },

        async seleccionaCodigos(codigos){
            //console.log(this.get_code_1);
            //console.log(codigos[1]);
            var parsedobj = JSON.stringify(this.get_code);
            //console.log(parsedobj.includes(codigos[1]));

            if(parsedobj.includes(codigos[1])){

                for( i = 0; i < this.get_code.length; i++ )
                {
                    this.removeItemFromArr(codigos[1]);
                }

            }else{

                this.clasificador_selected = false;
                this.codigo_padre_seleccion = codigos[1];
                var formData = new FormData();
                formData.append('codigo', codigos[1])
                await axios.post('vue/ccp-generarclasificadores.php/?action=get_codigos', formData)
                    .then((response) => {
                        
                        var codes_ant = this.get_code;
                        var parsedobj = JSON.parse(JSON.stringify(codes_ant));
                        console.log(parsedobj);
                        this.get_code = response.data.codes;
                        for(var i = 0; i < parsedobj.length; i++){
                            this.get_code.push(parsedobj[i]);
                        }
                       
                        console.log(this.get_code);
                    });
                    for( i = 0; i < this.get_code.length; i++ )
                    {
                        this.get_code_1.push(this.get_code[i]);
                    }
                this.clasificador_selected = true
            }
            
        },

        addClasificador(){
            if(this.clasificador_selected == true){
                this.error_selecciona_clasi = false
                if(this.name_clasificador != ''){
                    this.error_name_cla_empty = false
                    var formData = new FormData();
                    formData.append("nombre_clasificador", this.name_clasificador);
                    axios.post('vue/ccp-generarclasificadores.php?action=insert_cab', formData)
                    .then(function(response){
                        if(response.data.id_cab != ''){
                            console.log(response.data.id_cab)
                            this.name_clasificador = '';
                            var formData = new FormData();
                            formData.append('codigo', this.codigo_padre_seleccion)
                            axios.post('vue/ccp-generarclasificadores.php/?action=get_codigos', formData)
                                .then((response) => {
                                    this.get_code = response.data.codes;
                                });
                                for( i = 0; i < this.get_code.length; i++ )
                                {
                                    var formData = new FormData();
                                    formData.append('id_cuentasingreso', this.get_code[i][1])
                                    formData.append('id_clasificador', response.data.id_cab)
                                    axios.post('vue/ccp-generarclasificadores.php/?action=insert_det', formData)
                                        .then((response) => {
                                            console.log(response)
                                            this.success_registro_clasi= true;
                                        })
                                        .catch((error) => {
                                            console.log("Error en la peticion 2");
                                            console.log(error);
                                        });
                                        setTimeout(() => {
                                            this.success_registro_clasi= false;
                                        }, 2000);
                                }
                        }
                    })
                    .catch((error) => {
                        console.log("Error en la peticion");
                        console.log(error);
                    });
                    console.log("Continua")
                }else{
                    this.error_name_cla_empty = true;
                    this.success_registro_clasi= false;
                }
            }else{
                console.log("No Continua")
                this.error_selecciona_clasi = true;
                this.success_registro_clasi= false;
            }
           
        },
        //metodos par aeste archivo

        guardarOrdenPresu(){

            Swal.fire({
                title: 'Esta seguro de guardar?',
                text: "Guardar orden presupuestal en la base de datos, confirmar campos!",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Si, guardar!'
            }).then((result) => {
                if (result.isConfirmed) {
                    var formData = new FormData();

                    formData.append("orden", this.ordenPresu);
                
                    axios.post(URL + '?action=guardarOrdenPresu', formData)
                    .then((response) => {
                        
                        if(response.data.insertaBien){
                            Swal.fire({
                                position: 'top-end',
                                icon: 'success',
                                title: 'El orden presupuestal se guard&oacute; con Exito',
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
            
        },

        redireccionar(){
            
            location.href ="ccp-ordenpresupuestal.php";
        },

        toFormData(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },
    }
})

app.mount('#myapp')