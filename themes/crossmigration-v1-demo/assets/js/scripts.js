

$(document).ready(function() {

    initFixableItem('.fixable-1', {
        fixed_relative_to: '.cm-header',

        inCallback: function() {
            initFixableItem('.fixable-2', {
                fixed_relative_to: '.fixable-1.section-fixed', 
                relative_offset: 8
            });
        }
    });

    initBackToTopVisibility();

    $(document).on('click', '.scroll-to-top', function(e) {
        e.preventDefault();
        animateScrollTop();
    });
   
    $(document).on('click', '.tree-list-collapsible h3', function() {
        var p = $(this).parent();
        var sublist = $('.tree-list-level-2-holder', p);
        $(sublist).slideToggle();
    })
    
    /**
   * Generic pagination ajax handler 
   */
   $(document).on('click', '.pagination > li.page-item > a', function (event) {
        
        event.preventDefault();
        
        // ajax handler specified in the pagination content block 
        var ajaxHandler = $(this).closest('.pagination-content').data('ajax_handler');
        
        // form to be submitted specified in the pagination content block 
        var form = $(this).closest('.pagination-content').data('form');
        
        // ajax data to be submitted 
        var ajaxData = $(this).closest('.pagination-content').data();
        
        if ($(this).attr('href') != '#') {
            var page = getUrlParameter('page', $(this).attr('href'));

            paginateForm(ajaxHandler, ajaxData, page, form);
            
        }
       
    });

        $(window).on('ajaxUpdateComplete', function() {
        animateScrollTop();
        hideAjaxPaginationLoading();
    })
    
});

function handleSelectizePagination(page) {
    var form = $('#search-form');
    var ajaxHandler = 'search::onSearch';
    var ajaxData = {}

    paginateForm(ajaxHandler, ajaxData, page, form);
}

function paginateForm(ajaxHandler, ajaxData, page, form) {

    ajaxData['page'] = page;
    ajaxData['scoreRating'] = typeof scoreRating !== 'undefined' ? scoreRating : 0;
    
    showAjaxPaginationLoading();
    
    var ajaxParams = {
        data: ajaxData,
        error: ajaxPaginationError
    }
    
    if(form) {
        ajaxParams.form = $(form);
    }
    
    $.request(ajaxHandler, ajaxParams);
}

function animateScrollTop() {
    
    var destinationScroll = 380;
    var windowScrollTop = $(window).scrollTop();

    if(windowScrollTop != destinationScroll) {
        
        $("html, body").animate({ scrollTop: destinationScroll }, {
            duration: 300,
            easing: "linear"
          });
    }
    
}

function showAjaxPaginationLoading() {
    $('body').addClass('pagination-loading');
}

function hideAjaxPaginationLoading() {
    $('body').removeClass('pagination-loading');
}

function ajaxPaginationError() {
    hideAjaxPaginationLoading();
    console.error('Pagination Error', arguments);
}

/**
 * Global function for extracting query string params from current url or string 
 * 
 * @param {string} sParam the query parameter to extract 
 * @param {string} url optional url string; if not provided, use the current url 
 * @returns {getUrlParameter.sParameterName|Boolean}
 */
function getUrlParameter(sParam, url) {
    
    var urlParts = [];
    if(typeof url !== 'undefined') {
        urlParts = url.split('?');
    }
    var sPageURL = typeof urlParts[1] !== 'undefined' ? urlParts[1] : decodeURIComponent(window.location.search.substring(1)),
        sURLVariables = sPageURL.split('&'),
        sParameterName,
        i;

    for (i = 0; i < sURLVariables.length; i++) {
        sParameterName = sURLVariables[i].split('=');

        if (sParameterName[0] === sParam) {
            return sParameterName[1] === undefined ? true : sParameterName[1];
        }
    }
};

/**
 * Implement the logic to turn elements to fixed position when scrolled to a particular logic 
 * 
 * @param {string} selector jQuery selector string for the target element 
 * @param {string} options 
 */
function initFixableItem(selector, options) 
{
    var element = $(selector);

    if(!$(element).length) {
        return false;
    }

    var elementInitialTop = $(element).offset().top;
    var elementHeight = parseInt($(element).height());
    var relativeElement = $(options.fixed_relative_to);
    var relativeOffset = typeof options.relative_offset !== 'undefined' ? parseInt(options.relative_offset) : 0;

    if($(relativeElement).length) {
        var relativeElementBottom = $(relativeElement).offset().top - $(window).scrollTop() - relativeOffset + $(relativeElement).height();
    }
    else {
        var relativeElementBottom = false;
    }

    $(window).on('scroll', function() {

        var windowTop = $(window).scrollTop();
        //console.log(windowTop);
        var top = elementInitialTop;
        var bodyPaddingTop = parseInt($('body').css('padding-top'));
        
        if(relativeElementBottom !== false) {

            if(top <= relativeElementBottom + windowTop) {

                if(!$(element).hasClass('section-fixed')) {

                    $(element).addClass('section-fixed');
                    $(element).css('top', relativeElementBottom + 'px');
                    $('body').css('padding-top', (relativeElementBottom + elementHeight) + 'px' );

                    if(options.inCallback) {
                        options.inCallback.apply();
                    }
                }
            }
            else {
                if($(element).hasClass('section-fixed')) {
                    $(element).removeClass('section-fixed');
                    $(element).css('top', 'initial');
                    $('body').css('padding-top', (bodyPaddingTop - elementHeight) + 'px' );
                }
            }
        }
        
    });
}

function initBackToTopVisibility() {

    var btth = $('.back-to-top-holder');
    var referenceElement = $('.search-field-holder-outer');

    setBackToTopVisibility(referenceElement, btth);

    $(window).on('scroll', function() {
        setBackToTopVisibility(referenceElement, btth);
    });

}

function setBackToTopVisibility(referenceElement, btth) {
    if($(referenceElement).hasClass('section-fixed')) {
        $(btth).addClass('d-block');
    }
    else {
        $(btth).removeClass('d-block');
    }
}



