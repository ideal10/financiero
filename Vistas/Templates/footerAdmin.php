
    </div>
    </div>
    <footer>
        <script src="<?=URL?>/sweetalert2/dist/sweetalert2.min.js"></script>
        
        <script src="<?=URL?>/Librerias/vue/vue.min.js"></script>
        <!-- <script src="<?=URL?>/Librerias/vue/vue3.js"></script> -->
        <script src="<?=media()."/js/funciones_generales.js?v=".date('d_m_Y_h_i_s')?>"></script>
        <?php if(count(explode("/",$data['js'])) > 0) {?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".date('d_m_Y_h_i_s')?>"></script>
        <?php } else{?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".date('d_m_Y_h_i_s')?>"></script>
        <?php }?>
    </footer>
	</body>
</html>
