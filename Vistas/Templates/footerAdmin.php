
    </div>
    </div>
    <footer>
        <script src="<?=media()."/plugins/jquery/jquery.min.js"?>"></script>
        <script src="<?=URL?>/node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
        <script src="<?=URL?>/node_modules/axios/dist/axios.min.js"></script>

        <?php if($data['vue']==1){?>
                <script src="<?=URL?>/Librerias/vue/vue3.js"></script>
        <?php } else{?>
                <script src="<?=URL?>/node_modules/vue/dist/vue.min.js"></script>
        <?php } ?>
        
		
        <script src="<?=media()."/js/funciones_generales.js?v=".random_int(0, mt_getrandmax())?>"></script>

        <?php if(count(explode("/",$data['js'])) > 0) {?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".random_int(0, mt_getrandmax())?>"></script>
        <?php } else{?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".random_int(0, mt_getrandmax())?>"></script>
        <?php }?>
        <script src="<?=media()."/plugins/multiselect-vue/vue-multiselect.umd.min.js"?>"></script>
    </footer>
	</body>
</html>
