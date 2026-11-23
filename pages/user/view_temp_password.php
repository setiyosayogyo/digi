<?php
/**
 * MODULE : User
 * FILE   : view_temp_password.php
 * Modal password sementara (tampil SEKALI) + helper JS userAction() & userShowTempPassword()
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
?>
<div class="modal fade" id="userTempPwModal" tabindex="-1" data-bs-backdrop="static" aria-labelledby="userTempPwTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title" id="userTempPwTitle"><i class="bi bi-key me-1"></i>Password Sementara</h6>
            </div>
            <div class="modal-body">
                <p class="small mb-2">
                    Berikan password ini kepada <strong id="userTempPwName"></strong>.
                    Password hanya ditampilkan <strong>sekali</strong> dan wajib diganti saat login.
                </p>
                <div class="input-group">
                    <input type="text" class="form-control font-monospace fs-5" id="userTempPwValue" readonly aria-label="Password sementara">
                    <button class="btn btn-outline-secondary" type="button" id="userTempPwCopy" title="Copy">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
                <div class="small text-success mt-1 d-none" id="userTempPwCopied" aria-live="polite">Tersalin.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Selesai</button>
            </div>
        </div>
    </div>
</div>

<script>
/* ------------------------------------------------------------------
 | userAction(): kirim aksi modul user → JSON
 |   fields: object {do:'..', id:'..'} atau hasil serializeArray()
 ------------------------------------------------------------------ */
function userAction(fields) {
    const base = [
        { name: 'app_action', value: 'act' },
        { name: 'modul',      value: 'user' },
        { name: '_csrf',      value: $('meta[name=csrf]').attr('content') }
    ];
    const extra = Array.isArray(fields) ? fields : $.map(fields, function (v, k) { return { name: k, value: v }; });

    return $.ajax({ url: APP.base, method: 'POST', dataType: 'json', data: $.param(base.concat(extra)) })
        .fail(function (xhr) {
            if (xhr.status === 401) return;                       // ditangani ajaxError global → login
            const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan. Silakan coba lagi.';
            alert(msg);
        });
}

function userShowTempPassword(username, pw, onClose) {
    const el = document.getElementById('userTempPwModal');
    $('#userTempPwName').text(username);
    $('#userTempPwValue').val(pw);
    $('#userTempPwCopied').addClass('d-none');
    $(el).off('hidden.bs.modal').one('hidden.bs.modal', function () {
        $('#userTempPwValue').val('');                            // hapus dari DOM setelah ditutup
        if (typeof onClose === 'function') onClose();
    });
    bootstrap.Modal.getOrCreateInstance(el).show();
}

$(document).off('click.userCopy').on('click.userCopy', '#userTempPwCopy', function () {
    const input = document.getElementById('userTempPwValue');
    input.select();
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(input.value);
    } else {
        document.execCommand('copy');                             // fallback HTTP (IP server)
    }
    $('#userTempPwCopied').removeClass('d-none');
});
</script>