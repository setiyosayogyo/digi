<?php
/**
 * MODULE : Role
 * FILE   : view_js.php  (helper JS: kirim aksi → JSON)
 * ######################################## START ########################################
 */
defined('DIGI_APP') || exit;
?>
<script>
function roleAction(fields) {
    const base = [
        { name: 'app_action', value: 'act' },
        { name: 'modul',      value: <?= json_encode(RoleController::SELF_MODUL) ?> },
        { name: '_csrf',      value: $('meta[name=csrf]').attr('content') }
    ];
    const extra = Array.isArray(fields) ? fields : $.map(fields, function (v, k) { return { name: k, value: v }; });

    return $.ajax({ url: APP.base, method: 'POST', dataType: 'json', data: $.param(base.concat(extra)) })
        .fail(function (xhr) {
            if (xhr.status === 401) return;
            alert((xhr.responseJSON && xhr.responseJSON.message) || 'Terjadi kesalahan. Silakan coba lagi.');
        });
}
</script>