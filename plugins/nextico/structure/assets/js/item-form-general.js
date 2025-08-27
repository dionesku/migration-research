$(document).ready(function () {
    
    
    
    $(document).on('submit', '#item-form', function(e) {
        e.preventDefault();
        $(this).request('onItemSave', {
            complete: function(jqXHR, status) {
                
                switch(status) {
                    
                    case 'error':
                        handleItemFormError(jqXHR);
                        break;
                        
                    case 'success': 
                        
                        break;   
                }
            }
        })
    });
    
    // handle global ajax error 
    $(window).on('ajaxInvalidField', function(event, fieldElement, fieldName, errorMsg, isFirst) {
        //console.log(fieldName, fieldElement);
        $(fieldElement).closest('.form-group').addClass('has-error test-error');
    });
    // handle global ajax success
    $(document).on('ajaxPromise', '.validation-form', function() {
        $(this).closest('form').find('.form-group.has-error').removeClass('has-error test-error');
    });
    
    /**
     * Global ajax messages handling 
     * Uncomment corresponding methods below to enable 
     */
    $(document).on('ajaxSetup', function(event, context) {
        // Enable AJAX handling of Flash messages on all AJAX requests
        context.options.flash = true

        // Enable the StripeLoadIndicator on all AJAX requests
        context.options.loading = $.oc.stripeLoadIndicator

        // Handle Error Messages by triggering a flashMsg of type error
        context.options.handleErrorMessage = function(message) {
            $.oc.flashMsg({ text: message, class: 'error' })
        }

        // Handle Flash Messages by triggering a flashMsg of the message type
        context.options.handleFlashMessage = function(message, type) {
            $.oc.flashMsg({ text: message, class: type })
        }
    })
    
    
        
    // make dropdown buttons display the selected element text 
    $(".dropdown-menu a").click(function(){
       var dd = $(this).closest('.dropdown');
      $(".dropdown-toggle", dd).text($(this).text());
      $(".dropdown-toggle", dd).val($(this).text());

   });
   
   // init the authors add behavior
   $(document).on('click', '.btn-author-add', function(e) {
       
       var type = $(this).data('type'); 
       if(type == 'organisation') {
           addOrganisationAuthorRow();
       }
       else {
           addPersonAuthorRow();
       }
       
   });

   $(document).on('click', '.btn-author-remove', function(e) {
      $(this).closest('.row').remove();       
   });

    // init the authors add behavior for projects 
    $(document).on('click', '.btn-pi-person-add', function(e) {
        addPIPersonRow();       
    });

    // init the authors add behavior
    $(document).on('click', '.btn-supervisor-add', function(e) {
        addSupervisorRow();       
    });

});

function handleItemFormError(jqXHR) {
    
    if(typeof arguments[0].responseJSON !== 'undefined' && typeof arguments[0].responseJSON.X_OCTOBER_ERROR_FIELDS !== 'undefined') {
        var errorFields = arguments[0].responseJSON.X_OCTOBER_ERROR_FIELDS;
        for(var k in errorFields) {
            var itemId = 'Form-field-Item-' + k;
            var formGroup = $('#' + itemId).closest('.form-group');
            $(formGroup).addClass('has-error');
        } 
    }
    
      
}

function addPIPersonRow() {
    var holder = $('.cm-pi-persons-holder');
    var cnt = $('.pi-person-row', holder).length;

    $html = '<div class="row pi-person-row"> <div class="form-group col-sm col-xs-16"> <label>First Name</label> <input type="text" name="Project[meta_data][principal_investigators][' + cnt + '][first_name]" value="" placeholder="PI Person First Name" class="form-control" maxlength="255"> </div> <div class="form-group col-sm col-xs-16"> <label>Last Name</label> <input type="text" name="Project[meta_data][principal_investigators][' + cnt + '][last_name]" value="" placeholder="PI Person Last Name" class="form-control" maxlength="255"> </div> <div class="form-group col-sm col-xs-16"> <label>Role in Project</label> <input type="text" name="Project[meta_data][principal_investigators][' + cnt + '][role]" value="" placeholder="e.g. Principal Investigator, Project Manager" class="form-control" maxlength="255"> </div> <div class="form-group col-md-1 col-sm-2 col-xs-4 text-right"> <label class="d-none d-sm-block">&nbsp;</label> <button type="button" class="btn btn-author-remove pb-4"> <i class="far fa-times-circle"></i> <span class="d-inline-block d-sm-none">Remove</span> </button> </div> </div>';
    
    $(holder).append($html);

}

function addSupervisorRow() {
    
    var cnt = $('.cm-supervisors-holder .supervisor-row').length;
    $html = '<div class="row supervisor-row"> <div class="form-group col-sm col-xs-16"> <label>Name</label> <input type="text" name="DoctoralDissertation[meta_data][supervisors][' + cnt + '][name]" value="" placeholder="Supervisor Name" class="form-control" maxlength="255"> </div> <div class="form-group col-sm col-xs-16"> <label>University</label> <input type="text" name="DoctoralDissertation[meta_data][supervisors][' + cnt + '][university]" value="" placeholder="Supervisor University" class="form-control" maxlength="255"> </div> <div class="form-group col-md-1 col-sm-2 col-xs-4 text-right"> <label class="d-none d-sm-block">&nbsp;</label> <button type="button" class="btn btn-author-remove pb-4"> <i class="far fa-times-circle"></i> <span class="d-inline-block d-sm-none">Remove Supervisor</span> </button> </div> </div> ';
    
    $('.cm-supervisors-holder').append($html);

}

function addPersonAuthorRow() {
    
    $html = '<div class="row"> <input type="hidden" name="Item[authors][type][]" value="1"> <input type="hidden" name="Item[authors][organisation_name][]" value=""> <input type="hidden" name="Item[authors][url][]" value=""> <div class="form-group col-sm col-xs-16"> <label for="Form-field-Item-first_name">First Name</label> <input type="text" name="Item[authors][first_name][]" id="" value="" placeholder="Author First Name" class="form-control" maxlength="255"> </div> <div class="form-group col-sm col-xs-16"> <label for="Form-field-Item-last_name">Last Name</label> <input type="text" name="Item[authors][last_name][]" id="" value="" placeholder="Author Last Name" class="form-control" maxlength="255"> </div> <div class="form-group col-sm col-xs-12"> <label for="Form-field-Item-author_role">Author Role</label> <select name="Item[authors][entity_role][]" id="Form-field-Item-author_role" class="form-control cm-select-item-author-role"> <option value="" disabled selected>Please Select -</option> <option value="1">First Author</option> <option value="2">Author</option> <option value="3">Editor</option> <option value="4">Translator</option> </select> </div> <div class="form-group col-md-1 col-sm-2 col-xs-4 text-right"> <label class="d-none d-sm-block">&nbsp;</label> <button type="button" class="btn btn-author-remove pb-4"> <i class="far fa-times-circle"></i> <span class="d-inline-block d-sm-none">Remove Author</span> </button> </div> </div>';
    
    $('.cm-authors-holder').append($html);
    $('select.cm-select-item-author-role').selectize();

}

function addOrganisationAuthorRow() {
    
    $html = '<div class="row"> <input type="hidden" name="Item[authors][type][]" value="2"> <input type="hidden" name="Item[authors][first_name][]" value=""> <input type="hidden" name="Item[authors][last_name][]" value=""> <div class="form-group col-sm col-xs-16"> <label for="Form-field-Item-organisation_name">Organisation Name</label> <input type="text" name="Item[authors][organisation_name][]" id="" value="" placeholder="Organisation Name" class="form-control" maxlength="255"> </div> <div class="form-group col-sm col-xs-16"> <label for="Form-field-Item-last_name">Organisation URL</label> <input type="text" name="Item[authors][url][]" id="" value="" placeholder="Organisation URL" class="form-control" maxlength="255"> </div> <div class="form-group col-sm col-xs-12"> <label for="Form-field-Item-author_role">Organisation Role</label> <select name="Item[authors][entity_role][]" id="Form-field-Item-author_role" class="form-control cm-select-item-author-role"> <option value="" disabled selected>Please Select -</option> <option value="1">First Author</option> <option value="2">Author</option> <option value="3">Editor</option> <option value="4">Translator</option> </select> </div> <div class="form-group col-md-1 col-sm-2 col-xs-4 text-right"> <label class="d-none d-sm-block">&nbsp;</label> <button type="button" class="btn btn-author-remove"> <i class="far fa-times-circle"></i> <span class="d-inline-block d-sm-none">Remove Organisation</span> </button> </div> </div>';
    
    $('.cm-authors-holder').append($html);
    $('select.cm-select-item-author-role').selectize();

}