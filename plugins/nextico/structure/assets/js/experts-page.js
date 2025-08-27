$(document).ready(function() {
    initSearchFormSelectizeDropdowns();
});

function initStatsBar() {
    $('select.pagination-select').selectize({
        onChange: function(value) {
            handleSelectizePagination(value, 'expertsList::onSearch');
        },
    });
    $('select.search-sort-select').selectize({
        onChange: function(value) {
            handleSelectizePagination(value, 'expertsList::onSearch');
        },
    });
}

function initSearchFormSelectizeDropdowns() {

    initStatsBar();
    
    $('.selectize-select-holder select').selectize({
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
            }
        },
        onBlur: function(e) {
            showAjaxPaginationLoading();
        },
        hideSelected: false,
        delimiter: ',',
        persist: false
    });
}
