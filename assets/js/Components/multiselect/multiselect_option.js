export default{
    template:`
        <li>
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
