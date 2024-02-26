const URL ='almacen/EntradaCompra/crear/inve-gestionEntradaCompra.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalArticulos:false,
            isModalRegistro:false,
            strSearch:"",
            strBuscarCodArticulo:"",
            intResults:0,
            intPage:1,
            intTotalPages:1,
            intConsecutivo:0,
            arrArticulos:[],
            arrCentros:[],
            arrBodegas:[],
            arrArticulos:[],
            objArticulo:{"codigo":"","nombre":""},
            selectMovimiento:1,
            selectEntrada:"01",
        }
    },
    mounted() {
        //this.search();
        this.getData();
    },
    methods: {  
        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCentros = objData.centros;
            this.arrBodegas = objData.bodegas;
            this.arrArticulos = objData.articulos;
            this.intResults = objData.articulos_resultados;
            this.intTotalPages = objData.articulos_paginas;
            this.intConsecutivo = objData.consecutivo;
            console.log(objData);
        },
        search: async function(page=1,option=""){
            let search =""
            if(page <= 0){
                page = 1;
                this.intPage = page;
            }else if(page > this.intTotalPages){
                page = this.intTotalPages;
                this.intPage = page;
            }
            if(option=="cod_articulo") search = this.strBuscarCodArticulo;
            if(option=="articulo") search = this.strSearch;
            this.isLoading = true;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("search",search);
            formData.append("option",option);
            formData.append("page",page);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(option=="cod_articulo"){
                this.objArticulo = objData.data;
                this.strArticuloNombre = this.objArticulo.nombre;
            }else{
                this.arrArticulos = objData.data;
                this.intResults = objData.total;
                this.intTotalPages = objData.total_pages;
            }
            this.isLoading = false;
        },
        selectItem: async function(item,type){
            
            if(type=="articulo"){
                this.objArticulo = item;
                this.strBuscarCodArticulo = this.objArticulo.codigo_articulo;
                this.strArticuloNombre = this.objArticulo.nombre;
            }
        },
    },
})