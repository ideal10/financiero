
    </div>
    </div>
    <footer>
        <script src='<?=media()."/plugins/jquery/jquery.min.js"?>' type="text/javascript"></script>
        <script src="<?=media()."/plugins/owlcarousel/owl.carousel.min.js"?>" type="text/javascript"></script>
        <script src="<?=URL?>/sweetalert2/dist/sweetalert2.min.js"></script>

        <?php if($data['vue']==1){?>
                <script src="<?=URL?>/Librerias/vue/vue3.js"></script>
        <?php } else{?>
                <script src="<?=URL?>/Librerias/vue/vue.min.js"></script>
        <?php } ?>
        
		
        <script src="<?=media()."/js/funciones_generales.js?v=".date('d_m_Y_h_i_s')?>"></script>

        <?php if(count(explode("/",$data['js'])) > 0) {?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".date('d_m_Y_h_i_s')?>"></script>
        <?php } else{?>
        <script type="module" src="<?=media()."/js/".$data['js']."?v=".date('d_m_Y_h_i_s')?>"></script>
        <?php }?>

    </footer>
	</body>
</html>
