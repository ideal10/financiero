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
        tipogf: 'GF',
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


    },

    mounted: function(){
        this.inicializaCodigo();
    },

    methods: {

        inicializaCodigo: async function(){
            await axios.post('vue/cont-creaAdquisicion.php?tipogf=' + this.tipogf)
            .then((response) => {
                //console.log(response.data.codigo);
                app.numero = response.data.codigo;
                ///console.log(response.data.conceptos);
                app.conceptos = response.data.conceptos;
                app.centroCostos = response.data.centroCostos;
                // app.show_table_search = true
            });
        },

        despliegamodal2: function()
        {
            app.showModal_cuentas = true
            axios.post('vue/cont-creaAdquisicion.php?action=buscarCuentas')
            .then((response) => {
                
                app.cuentasContables = response.data.cuentas;
                
            });
        },

        searchMonitorCuenta: function(){

        },

        agregarDetalle: function(){

            var fec = document.getElementById('fecha').value;
            if(this.cuenta != '' && fec != '' && this.debcred != '' && this.cc != ''){
                this.detalles.push(fec);
                this.detalles.push(this.cuenta);
                this.detalles.push(this.nombreCuenta);
                this.detalles.push(this.debcred);
                this.detalles.push(this.cc);

                
            }else{
                alert('Falta informacion para agregar');
            }
            console.log(this.detalles);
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

    },

    validatipo: function(e)
    {
        this.id=e.this.id;
        this.valor = document.form2.finaliza10.checked;
        if(this.id=='finaliza9')
        {
            document.form2.finaliza10.checked=false;
            ocultar();
        }
        else if(this.id=='finaliza10')
        {
            document.form2.finaliza9.checked=false;
            mostrar();
        }
        if(this.valor == false)
        {
            ocultar();
        }
    },

    ocultar: function()
    {
        document.getElementById('obj1').style.display = 'none';
    },

    mostrar: function(){
        document.getElementById('obj1').style.display = 'block';
    },

    guardar: function()
    {   
	    if (document.form2.numero.value!='' && document.form2.nombre.value!='')
  		    {
                if (confirm("Esta Seguro de Guardar"))
                {
                    document.form2.oculto.value=2;document.form2.submit();
                }
            }
        else
        {
            alert('Faltan datos para completar el registro');document.form2.numero.focus();document.form2.numero.select();
        }
    },

    agregardetalle: function()
    {
        if(document.getElementById('fecha1').value!='')
        {
            if(document.form2.cuenta.value!=""  && document.form2.cc.value!="" )
            {
                document.form2.agregadet.value=1;document.form2.submit();
            }
            else 
            {
                alert("Falta informacion para poder Agregar");
            }
        }
        else
        {
            alert('Falta digitar la Fecha');
        }
    },
    
    eliminar: function(variable)
    {
        if (confirm("Esta Seguro de Eliminar"))
        {
            this.variable = variable;
            document.form2.elimina.value = this.variable;
            vvend=document.getElementById('elimina');            
            vvend.value = this.variable;
            document.form2.submit();
        }
    },

    buscacta: function(e)
    {
        if (document.form2.cuenta.value!="")
        {
            document.form2.bc.value='1'; document.form2.submit();
        }
    },

    validar: function()
    {
        document.form2.submit();
    },
    
    

})