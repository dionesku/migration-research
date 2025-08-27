$(document).ready(function() {
    initSearchForm();
});

function initStatsBar() {
    $('select.pagination-select').selectize({
        onChange: function(value) {
            handleSelectizePagination(value);
        },
    });
    $('select.search-sort-select').selectize({});
}

function initSearchForm() {
    
    initStatsBar();

    var currentQuery = '';

    initSearchFormSelectizeDropdowns();
    
    $(document).on('change', '.change-submit', function(e) {
        showAjaxPaginationLoading();
        $(this).closest('form').trigger('submit');
    });
    
    $(document).on('blur', '.blur-submit', function(e) {
        var newQuery = $(this).val();
        if(newQuery != currentQuery) {
            currentQuery = newQuery;
            showAjaxPaginationLoading();
            $(this).closest('form').trigger('submit'); 
        }
    });
    
    $(document).on('submit', '#search-form', function(e) {
        currentQuery = $('#search-query').val();
    });

    $(document).on('change', '.form-check-input', function(e) {
        var p = $(this).closest('.form-check');

        if($(this).prop('checked')) {
            $(p).addClass('item-checked');
        }
        else {
            $(p).removeClass('item-checked');
        }
    });
    
    
}

function initSearchFormSelectizeDropdowns() {
    $('select.search-filter-selectize, select.cm-select-item-topics').selectize({
        render: {
            item: function (item, escape) {
                return '<div>' +
                        '<span class="cm-multiselect-selected-item">' + escape(item.text) +
                        '</div>';
            },
            option: function (item, escape) {
                var label = item.text;
                return '<div>' +
                        '<span class="cm-multiselect-selected-option"><i class="fal fa-square"></i><i class="fas fa-check-square"></i> ' + escape(label) + '</span>' +
                        '</div>';
            }
        }, 
        plugins: {
            'remove_button': {
                'className': 'cm-icon-x'
            },
            'deselect_item': {}
        },
        onBlur: function(e) {
            showAjaxPaginationLoading();
            //$('#search-form').trigger('submit');
        },
        hideSelected: false,
        delimiter: ',',
        persist: false,
        onItemRemove: function(val) {}
    });
}
