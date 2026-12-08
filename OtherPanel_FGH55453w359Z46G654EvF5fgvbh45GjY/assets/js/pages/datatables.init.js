function initializeTables(){
    if (typeof $ !== 'undefined' && $.fn && $.fn.dataTable) {
        if ($('#example').length && !$.fn.dataTable.isDataTable('#example')) {
            $('#example').DataTable({
                pageLength: 10,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                paging: true,
                searching: true,
                ordering: true,
                info: true
            });
        }
        if ($('#scroll-vertical').length && !$.fn.dataTable.isDataTable('#scroll-vertical')) {
            $('#scroll-vertical').DataTable({scrollY:"210px",scrollCollapse:true,paging:false});
        }
        if ($('#scroll-horizontal').length && !$.fn.dataTable.isDataTable('#scroll-horizontal')) {
            $('#scroll-horizontal').DataTable({scrollX:true});
        }
        if ($('#alternative-pagination').length && !$.fn.dataTable.isDataTable('#alternative-pagination')) {
            $('#alternative-pagination').DataTable({pagingType:"full_numbers"});
        }
        if ($('#fixed-header').length && !$.fn.dataTable.isDataTable('#fixed-header')) {
            $('#fixed-header').DataTable({fixedHeader:true});
        }
        if ($('#buttons-datatables').length && !$.fn.dataTable.isDataTable('#buttons-datatables')) {
            $('#buttons-datatables').DataTable({dom:"Bfrtip",buttons:["copy","csv","excel","print","pdf"]});
        }
    }
}

/* Scripts are loaded at the bottom of the page (footer.php),
   so DOMContentLoaded has already fired by the time this runs.
   Call directly instead of waiting for DOMContentLoaded. */
initializeTables();