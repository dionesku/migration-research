$(document).ready(function() {
    // initTabsNavigation();

});

function initTabsNavigation() 
{
    if ($('.nav-tabs').length > 0) { 
        var hashtag = window.location.hash;
        if (hashtag != '') {
            $('.nav-tabs > li > a[href="'+hashtag+'"]').trigger('click');
        }
    }
}

