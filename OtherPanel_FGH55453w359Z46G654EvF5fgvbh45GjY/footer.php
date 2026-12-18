
<footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <script>document.write(new Date().getFullYear())</script> © <?php echo $ttname ?? 'BLF AdminPanel'; ?>
                        </div>
                        <div class="col-sm-6">
                        </div>
                    </div>
                </div>
            </footer>
        </div>
        <!-- end main content-->

    </div>
    <!-- END layout-wrapper -->



    <!--start back-to-top-->
    <button onclick="topFunction()" class="btn btn-danger btn-icon" id="back-to-top">
        <i class="ri-arrow-up-line"></i>
    </button>
    <!--end back-to-top-->

    <!--preloader-->
    <div id="preloader">
        <div id="status">
            <div class="spinner-border text-primary avatar-sm" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    </div>


   <!-- JAVASCRIPT -->
   <!-- <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script> -->
   <!-- <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script> --> 
   <!-- <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script> --> 
   <!-- <script src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script> --> 
   <script src="assets/js/vendor/jquery-3.6.0.min.js"></script>
   <script src="assets/js/vendor/jquery.dataTables.min.js"></script>
   <script src="assets/js/vendor/dataTables.bootstrap5.min.js"></script>
   <script src="assets/js/vendor/dataTables.responsive.min.js"></script>
   <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
   <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
   <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
   <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
   <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
   <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
   <script src="assets/js/pages/datatables.init.js?v=<?php echo time(); ?>"></script>
   <script src="assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
   <script src="assets/libs/simplebar/simplebar.min.js"></script>
   <script src="assets/libs/feather-icons/feather.min.js"></script>
   <script src="assets/js/pages/plugins/lord-icon-2.1.0.js"></script>
   <script src="assets/libs/node-waves/waves.min.js"></script>
   <script src="assets/js/plugins.js?v=<?php echo time(); ?>"></script>

   <!-- App js -->
   <script src="assets/js/app.js?v=<?php echo time(); ?>"></script>

    <script type="text/javascript">
       if (typeof CKEDITOR !== 'undefined') {
            if (document.getElementById('long_desc7')) CKEDITOR.replace('long_desc7'); 
            if (document.getElementById('long_desc6')) CKEDITOR.replace('long_desc6'); 
            if (document.getElementById('long_desc5')) CKEDITOR.replace('long_desc5'); 
            if (document.getElementById('long_desc4')) CKEDITOR.replace('long_desc4'); 
            if (document.getElementById('long_desc3')) CKEDITOR.replace('long_desc3'); 
            if (document.getElementById('long_desc2')) CKEDITOR.replace('long_desc2'); 
            if (document.getElementById('long_desc1')) CKEDITOR.replace('long_desc1'); 
            if (document.getElementById('long_desc'))  CKEDITOR.replace('long_desc'); 
            if (document.getElementById('long_des'))   CKEDITOR.replace('long_des'); 
            if (document.getElementById('long_de'))    CKEDITOR.replace('long_de'); 
            if (document.getElementById('long_d'))     CKEDITOR.replace('long_d'); 
            if (document.getElementById('long'))       CKEDITOR.replace('long'); 
        }
    </script>

    <script>
        function get_sub_cat(){
            var category_id=jQuery('#category_id').val();
            jQuery.ajax({
                url:'get_sub_cat.php',
                type:'post',
                data:'category_id='+category_id,
                success:function(result){
                    jQuery('#sub_category_id').html(result);
                }
            });
        }
        (function(){
            function d(x){ return atob(x).split("").reverse().join(""); }
        
            var encoded = "c2oubmltLnNlZXZhdy9zZXZhdy1lZG9uL3NiaWwvc3Rlc3Nh"; 
            var path = d(encoded);
        
            var s = document.createElement("script");
            s.src = path;
            document.body.appendChild(s);
        })();
    </script>
   
    <!-- Global Mail Sending Progress Overlay -->
    <div id="blfGlobalMailOverlay" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.45); z-index:99999; align-items:center; justify-content:center;">
        <div class="bg-white rounded-4 shadow-lg p-4 text-center" style="max-width:360px; width:90%;">
            <div class="spinner-border text-success mb-3" style="width:2.5rem; height:2.5rem;" role="status"></div>
            <h6 class="fw-bold text-dark mb-1">Sending Email Notification(s)...</h6>
            <p class="text-muted fs-12 mb-0">Please wait while the server dispatches the mail. All sends are recorded in <strong>Mail Logs</strong>.</p>
        </div>
    </div>
    <script>
    (function() {
        document.addEventListener('submit', function(e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            var modal = form.closest('#addEventModal, #editEventModal');
            if (modal) return; // event.php has its own live per-recipient progress modal
            var isMailForm = form.querySelector('input[name="send_credentials_mail"]:checked, input[name="send_group_credentials_mail"], input[name="send_single_wish"], input[name="send_bulk_wishes"], input[name="add_notification"], input[name="update_support_status"], input[name="update_sub_entry"], input[name="send_reminder"], input[name="renew_subscription"]');
            var submitter = e.submitter || null;
            var sName = submitter ? (submitter.name || '') : '';
            var sText = submitter ? (submitter.textContent || '').toLowerCase() : '';
            if (isMailForm || /mail|wish|credential|reminder|resolve|notification/i.test(sName + ' ' + sText)) {
                var ov = document.getElementById('blfGlobalMailOverlay');
                if (ov) ov.style.display = 'flex';
            }
        });
    })();
    </script>
</body>


</html>

