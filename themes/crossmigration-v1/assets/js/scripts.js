

$(document).ready(function() {

    $('.expandable-text-holder').readmore();
    initTooltips();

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
    initCollapsableSidebar();

    $(document).on('click', '.scroll-to-top', function(e) {
        e.preventDefault();
        animateScrollTop();
    });

    /**
     * Handle the export of search filters stats 
     * we need to trigger the open of the xlsx in a new tab in order to download it 
     */
    $(document).on('click', '.export-filters', function(e) {
        e.preventDefault();

        var ajaxHandler = 'search::onSearch';

        var ajaxParams = {
            form: $('#search-form'), 
            data: {
                'export': true
            }
        }

        $.request(ajaxHandler, ajaxParams);
        
    });
   
    $(document).on('click', '.tree-list-collapsible h2, .tree-list-collapsible h3, .tree-list-collapsible h4', function() {
        var p = $(this).closest('.tree-list-collapsible');

        var sublist = $('> .tree-list-holder, > .tree-list-level-2-holder, > .tree-list-level-3-holder', p);
        $(sublist).slideToggle();
    })
    
    /**
   * Generic pagination ajax handler 
   */
   $(document).on('click', '.pagination > li.page-item > a', function (event) {
        
        event.preventDefault();
        
        /** ajax handler specified in the pagination content block */
        var ajaxHandler = $(this).closest('.pagination-content').data('ajax_handler');
        
        /** form to be submitted specified in the pagination content block */
        var form = $(this).closest('.pagination-content').data('form');
        
        /** ajax data to be submitted */
        var ajaxData = $(this).closest('.pagination-content').data();
        
        if ($(this).attr('href') != '#') {
            var page = getUrlParameter('page', $(this).attr('href'));

            paginateForm(ajaxHandler, ajaxData, page, form);
            
        }
       
    });

    /**
     * Listen for the search form ajaxBeforeUpdate event 
     * and update the url with the current params 
     * so the search page can be shared 
     */
    $('#search-form').on('ajaxBeforeUpdate', function(event, context, data, status, jqXHR) {
        var form = event.currentTarget;
        var data = context.options.data;
        updateCurrentSearchUrlParams(form, data);
    })

    $(window).on('ajaxUpdateComplete', function(event, context, data, status, xhr) {
            hideAjaxPaginationLoading();
            if(typeof context.options.data.scrollTop == 'undefined' || context.options.data.scrollTop != false) {
                animateScrollTop();
            }
        });
    
});

function updateCurrentSearchUrlParams(form, data) 
{
    var searchUrl = window.location.pathname;

    if(typeof data !== 'undefined' && typeof data.page !== 'undefined' && data.page > 0) {
        searchUrl += '?' + $('[name!=_session_key][name!=_token][name!=viewType][name!=chartsSelectedTab][name!=page]', form).serialize() + '&page=' + data.page;
    }
    else if(typeof data === 'undefined' || typeof data.reset === 'undefined' || !data.reset) {
        searchUrl += '?' + $('[name!=_session_key][name!=_token][name!=viewType][name!=chartsSelectedTab]', form).serialize();
    }
    
    window.history.pushState(searchUrl, 'Research Database', searchUrl);

    console.log(searchUrl);
}

function initTooltips() 
{
    $(document).on('mouseenter', '[data-toggle="tooltip"]', function(e) {
        $(this).tooltip('show');
    })
}

function handleSelectizePagination(page, ajaxHandler) {
    var form = $('#search-form');
    var ajaxHandler = typeof ajaxHandler !== 'undefined' ? ajaxHandler : 'search::onSearch';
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
    $('html, body').css('cursor', 'auto');
}

function ajaxPaginationError() {
    hideAjaxPaginationLoading();
    console.error('Pagination Error', arguments);
}

function initCollapsableSidebar() 
{
    $(document).on('click', '.show-filters-button', function() {
        expandSidebar();
    });
    $(document).on('click', '.apply-filters-button,.reset-filters-button', function() {
        collapseSidebar();
    });
}

function expandSidebar() 
{
    $('.main-sidebar').addClass('expanded');
}
function collapseSidebar() 
{
    $('.main-sidebar').removeClass('expanded');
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



