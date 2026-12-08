/**
 * Interactive Delete Confirmation & Backup Download Handler
 */
function confirmDeleteWithBackup(pageUrl, id, titleText) {
    var contentHtml = `
        <div style="text-align: left; margin-top: 10px;">
            <p style="font-size:14px; color:#495057;">Are you sure you want to permanently delete <strong>${titleText || 'this record'}</strong>? All associated database records will be removed.</p>
            <div style="background:#f8f9fa; padding:12px; border-radius:6px; border:1px solid #e9ecef; margin-top:12px;">
                <label style="display:flex; align-items:center; gap:10px; cursor:pointer; font-weight:600; font-size:13px; color:#212529; margin:0;">
                    <input type="checkbox" id="chk_download_backup" style="width:16px; height:16px; cursor:pointer;">
                    <span>Download JSON Backup before deleting</span>
                </label>
            </div>
        </div>
    `;

    var executeDelete = function(isBackup) {
        var baseUrl = pageUrl.split('?')[0];
        var redirectUrl = baseUrl + (baseUrl.indexOf('?') > -1 ? '&' : '?') + 'did=' + id;

        if (isBackup) {
            // Trigger JSON backup download in iframe/window and reload main page
            var downloadUrl = redirectUrl + '&backup=1';
            var iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = downloadUrl;
            document.body.appendChild(iframe);
            
            setTimeout(function() {
                window.location.reload();
            }, 800);
        } else {
            // Direct deletion & reload
            window.location.href = redirectUrl;
        }
    };

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Confirm Deletion',
            html: contentHtml,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                var chk = document.getElementById('chk_download_backup');
                var isBackup = chk && chk.checked;
                executeDelete(isBackup);
            }
        });
    } else {
        var createBackup = confirm("Delete " + (titleText || "this record") + "?\n\nPress OK to Delete\nPress Cancel to Abort");
        if (createBackup) {
            executeDelete(false);
        }
    }
}
