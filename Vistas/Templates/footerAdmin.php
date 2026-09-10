
    </div>
    </div>
    <footer>
        <script src="<?=media()."/plugins/jquery/jquery.min.js"?>"></script>
        <script src="<?=URL?>/sweetalert2/dist/sweetalert2.min.js"></script>
        <script src="<?=URL?>/Librerias/vue/axios.min.js"></script>

        <?php if($data['vue']==1){?>
                <script src="<?=URL?>/Librerias/vue/vue3.js"></script>
        <?php } else{?>
                <script src="<?=URL?>/Librerias/vue/vue.min.js"></script>
        <?php } ?>
        
		
        <script src="<?=media()."/js/funciones_generales.js?v=".filemtime("js/funciones_generales.js")?>"></script>

        <?php if(count(explode("/",$data['js'])) > 0) {?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".date('d_m_Y_h_i_s')?>"></script>
        <?php } else{?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".date('d_m_Y_h_i_s')?>"></script>
        <?php }?>
        <script src="<?=media()."/plugins/multiselect-vue/vue-multiselect.umd.min.js"?>"></script>
    </footer>
	</body>
</html>
