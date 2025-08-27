$(document).ready(function() {
    $(document).on('click', '.introduction-tab-trigger', function(e) {
        e.preventDefault();
        $('#introduction-tab').trigger('click');

        
    });

    $(document).on('click', '.policy-indicators-cards .nav-link', function(e) {
        var target = $('.policy-indicators-cards'); 

        /** triger the subtabs index tab, if any */
        var subSubPageIndexId = $(this).attr('id').replace('-tab', '-index-tab');
        $('#' + subSubPageIndexId).trigger('click');

        $('html, body').stop().animate({
                scrollTop: $(target).offset().top -15
        }, 300, 'linear', function() {});
        return false;
    });

    $(function(){
        var hash = window.location.hash;
        hash && $('ul.nav a[href="' + hash + '"]').tab('show');
      
        $('.nav-tabs a').click(function (e) {
          $(this).tab('show');
          //var scrollmem = $('body').scrollTop() || $('html').scrollTop();
          window.location.hash = this.hash;
        //   $('html,body').scrollTop(scrollmem);
        });
      });
    
});