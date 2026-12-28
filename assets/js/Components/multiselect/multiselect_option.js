export default{
    template:`
        <li v-if="multiSelect.isUnico" class="select-multiple-opcion" :class="{ 'select-multiple-opcion--elegida': checked, 'select-multiple-opcion--activa': isActiva }" @click="checkOption">
            <slot/>
        </li>
        <li v-else>
            <label :for="'selectMultipleOption'+tag">
                <input type="checkbox" :id="'selectMultipleOption'+tag" :checked="checked" @change="checkOption" >
                <slot/>
            </label>
        </li>
    `,
    inject:['multiSelect'],
    props:{
        tag:{
            type:[String,Number],
            default:"",
        },
        data:{
            type:Object,
            default:() => ({})
        },
        checked:{
            type:Boolean,
            default:false
        },
    },
    computed:{
        //La señalada con las flechas del teclado
        isActiva:function(){
            return this.multiSelect.filteredOptions.indexOf(this.data) === this.multiSelect.intActiva;
        },
    },
    methods:{
        //Capturo la opción seleccionada y utilizo el componente inyectado para utilizar
        // su método, enviándole el objeto de datos
        checkOption:function(){
            if (this.multiSelect) {
                this.multiSelect.checkOption(this.data);
            }
        }
    }
}
