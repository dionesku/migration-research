
$(document).ready(function () {
    
    initLayeOneSaveConfig();
    
});

function initLayeOneSaveConfig() {
    
    $(document).on('click', '.btn-update-layer-one-config-advanced', function() {

        var form = $(this).closest('form');

        showAjaxPaginationLoading();
        
        $(form).request('layerOneConfig::onRun', {
            'flash': true, 
            handleFlashMessage: function(message, type) {
                $.oc.flashMsg({ text: message, class: type })
            }
        });
    });

    $(document).on('click', '.btn-save-layer-one-config', function() {

        var form = $(this).closest('form');

        showAjaxPaginationLoading();
        
        $(form).request('layerOneConfig::onConfigSave', {
            'flash': true, 
            handleFlashMessage: function(message, type) {
                $.oc.flashMsg({ text: message, class: type })
            },
            complete: function(data, statusText) {
                hideAjaxPaginationLoading();
            }
        });
        
    })

}


