
var $selectizeSelects = [];

$(document).ready(function() {
    initScenariosForm();
});

function initScenariosForm() {

    initScenariosFormSelectizeDropdowns();   
    
    $(document).on('change', 'select[name="types"]', function(e) {
        var selectedType = $(this).val();
        if(typeof scenariosTypes !== 'undefined' && typeof scenariosTypes[selectedType] !== 'undefined') {
            var variablesSelect = $('select[name="variables"]');
            var variables = scenariosTypes[selectedType].variables;
            var variablesSelectHolder = $(variablesSelect).closest('.form-check');

            $selectizeSelects[1].selectize.destroy();
            
            $(variablesSelect).html('');
            for(var k in variables) {
                $(variablesSelect).append('<option value="' + k + '">' + variables[k] + '</option>');
            }

            $('select[name="variables"]').selectize();
        }
    });
    
}

function initScenariosFormSelectizeDropdowns() {

    $('select.scenarios-filter-selectize').selectize({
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
        hideSelected: false,
        delimiter: ',',
        persist: false, 
        onItemRemove: function(val) {}
    });

    $selectizeSelects = initSingleSelectSelectize('select.scenarios-single-filter-selectize');
}

function initSingleSelectSelectize(el) {
    return $(el).selectize({
        render: {
            item: function (item, escape) {
                return '<div>' +
                        '<span class="cm-multiselect-selected-item">' + escape(item.text) +
                        '</div>';
            },
            option: function (item, escape) {
                var label = item.text;
                return '<div>' +
                        '<span class="cm-multiselect-selected-option"><i class="fal"></i> ' + escape(label) + '</span>' +
                        '</div>';
            }
        }, 
        hideSelected: false,
        delimiter: ',',
        persist: false
    });
}
