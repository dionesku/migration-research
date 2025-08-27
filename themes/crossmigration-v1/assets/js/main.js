$(document).ready(function() {
    initScrollMenuOverlay();
    $('a[href*="#"]').bind('click', function(e) {
            e.preventDefault(); 
            var target = $(this).attr("href");
            location.hash = target;

        //     $('html, body').stop().animate({
        //             scrollTop: $(target).offset().top
        //     }, 600, function() {
        //             location.hash = target; 
        //     });
            return false;
    });
});
