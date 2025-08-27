$(document).ready(function() {
    initItemsDelete();
});

/**
 * Initialise the logic to delete items from frontend  
 */
function initItemsDelete() 
{
    $(document).on('click', '.item-delete-link', function() {

        // get the parent list item of the trigger element 
        var listItem = $(this).closest('.cm-list-item');
        var itemId = $(this).data('id');
        console.log(itemId);

        if(typeof itemId !== 'undefined' && itemId > 0) {

            showAjaxPaginationLoading();

            $.request('onItemDelete', {
                flash: true, 
                data: {
                    id: itemId,
                    scrollTop: false
                },
                handleFlashMessage: function(message, type) {
                    $.oc.flashMsg({ text: message, class: type })
                },
                complete: function(data, statusText) {
                    hideAjaxPaginationLoading();
    
                    console.log(data.responseJSON);

                    if(data.responseJSON.status == 'success') {
                        $(listItem).remove();
                        
                        // if we are on an item page, redirect to /search 
                        if (typeof pageType !== 'undefined' && pageType == 'itemDetail') {
                            location.replace('/search');
                        }
                    }
                    else {
                        //alert(data.responseJSON.message) ;
                    }
                }
            });
        }



    });
    
}