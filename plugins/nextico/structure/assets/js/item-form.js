$(document).ready(function () {
    $('select.cm-select-item-book-type, \n\
        select.cm-select-item-access-type, \n\
        select.cm-select-item-author-role, \n\
        select.cm-select-item-status, \n\
        select.custom-select, \n\
        select.cm-select-item-language').selectize();

    $('select.cm-select-item-topics').selectize({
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
        hideSelected: false,
        delimiter: ',',
        persist: false
    });
    
    $('#Form-field-Item-keywords').selectize({
        delimiter: ',',
        persist: false,
        create: function(input) {
            return {
                value: input,
                text: input
            }
        },
        plugins: {
            'remove_button': {
                'className': 'cm-icon-x'
            }
        },
    });
    

});
