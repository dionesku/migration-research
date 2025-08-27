
var scoreData = {};

$(document).ready(function () {
    
    initTxonomySaveConfig();
    
    $(document).on('click', '.new-keyword-btn', function(e) {
        var newFieldGroup = $('.keyword-form-group').last().clone();
        var formCheckInput = $('.form-check-input', newFieldGroup);
        var keywordInput = $('.keyword-input', newFieldGroup);
        
        $(formCheckInput).val(parseInt($(formCheckInput).val())+1);
        $(keywordInput).val('');
        
        $(newFieldGroup).appendTo('.keyword-form-section');
    });

});

function initTxonomySaveConfig() {
    
    $(document).on('click', '.btn-update-taxonomy-config-advanced', function() {

        var form = $(this).closest('form');

        showAjaxPaginationLoading();
        
        $(form).request('onRun', {
            'flash': true, 
            handleFlashMessage: function(message, type) {
                $.oc.flashMsg({ text: message, class: type })
            }
        });
    });
    

    $(document).on('click', '.btn-save-taxonomy-config', function() {

        var form = $(this).closest('form');

        showAjaxPaginationLoading();
        
        $(form).request('onConfigSave', {
            'flash': true, 
            handleFlashMessage: function(message, type) {
                $.oc.flashMsg({ text: message, class: type })
            },
            complete: function(data, statusText) {
                hideAjaxPaginationLoading();

                // push the browser history to the new config, so if the user refreshes, they see what they saved last 
                if(typeof data.responseJSON != 'undefined' && typeof data.responseJSON.taxonomyId != 'undefined' && typeof data.responseJSON.configId != 'undefined' && typeof data.responseJSON.hash != 'undefined') {
                    var taxonomyId = data.responseJSON.taxonomyId;
                    var configId = data.responseJSON.configId;
                    var hash = data.responseJSON.hash;
                    var stateObj = {
                        taxonomyId: taxonomyId,
                        configId: configId, 
                        hash: hash
                    }

                    var isIntegrationPage = '';
                    if (data.responseJSON.hasType == 0)
                    {
                        var isIntegrationPage = 'integration-';
                    }

                    history.pushState(stateObj, "Taxonomy " + taxonomyId + " Editor", "/" + isIntegrationPage + "taxonomies-dev/" + taxonomyId + "/" + configId + "/" + hash);

                    console.log(data.responseJSON.taxonomyId, data.responseJSON.configId, data.responseJSON.hash);
                }
            }
        });
        //data-request="onSaveConfig"
        
    })

    $(document).on('click', '.btn-publish-taxonomy-config', function() {

        var form = $(this).closest('form');

        showAjaxPaginationLoading();
        
        $(form).request('onConfigPublish', {
            'flash': true, 
            handleFlashMessage: function(message, type) {
                $.oc.flashMsg({ text: message, class: type })
            },
            complete: function(data, statusText) {
                hideAjaxPaginationLoading();

                // push the browser history to the new config, so if the user refreshes, they see what they saved last 
                if(typeof data.responseJSON != 'undefined' && typeof data.responseJSON.taxonomyId != 'undefined' && typeof data.responseJSON.configId != 'undefined' && typeof data.responseJSON.hash != 'undefined') {
                    var taxonomyId = data.responseJSON.taxonomyId;
                    var configId = data.responseJSON.configId;
                    var hash = data.responseJSON.hash;
                    var stateObj = {
                        taxonomyId: taxonomyId,
                        configId: configId, 
                        hash: hash
                    }

                    var isIntegrationPage = '';
                    if (data.responseJSON.hasType == 0)
                    {
                        var isIntegrationPage = 'integration-';
                    }

                    history.pushState(stateObj, "Taxonomy " + taxonomyId + " Editor", "/" + isIntegrationPage + "taxonomies-dev/" + taxonomyId + "/" + configId + "/" + hash);

                    console.log(data.responseJSON.taxonomyId, data.responseJSON.configId, data.responseJSON.hash);
                }

            }
        });
        
    })

}

function processScoreRating() {
    
    var ratedItems = $('.btn-group .btn.active').closest('.cm-list-item.card');
    var scoreRating = {};
    
    $(ratedItems).each(function(i, item) {

       var itemId = $(item).data('id');

       scoreRating[itemId] = {
           'id': $(item).data('id'),
           'position': $(item).data('position'),
           'score': $('.btn.active', item).data('score'),
       };
    });
    
    return scoreRating;
    
}

function initRatingButtons() {
    
    $(document).on('click', '.btn-group .btn', function() 
    { 
        var el = $(this);

        $(el).siblings('.active').removeClass('active');
        $(el).addClass('active');

        syncItemCardClassWithButton(el);

    });

}

function syncItemCardClassWithButton(el) {

    var card = $(el).closest('.cm-list-item.card');

    if(el.hasClass('btn-danger')) {
        setItemCardClass(card, 'item-danger');
    }
    if(el.hasClass('btn-warning')) {
        setItemCardClass(card, 'item-warning');
    }
    if(el.hasClass('btn-success')) {
        setItemCardClass(card, 'item-success');
    }

    $(card).data('score', $(el).data('score'));


}

function setItemCardClass(card, cls) {
    $(card).removeClass('item-success item-warning item-danger');
    $(card).addClass(cls);
}

function computePageScore() {
    var scoreData = {
        'score': 0, 
        'count': 0
    };
    $('.results-rate-btn-group .btn.active').each(function(i, item) {

        syncItemCardClassWithButton($(item));

        scoreData.score += parseFloat($(item).data('score'));
        scoreData.count++;
    });

    var percent = scoreData.count == 0 ? 0 : Math.round((scoreData.score / scoreData.count) * 100);
    var countText = scoreData.count == 0 ? '' : scoreData.count;

    $('.manual-score-holder-points').text(scoreData.score);
    $('.manual-score-holder-percent').text(percent);
    $('.manual-score-holder-count').text(countText);
    
    scoreRating = processScoreRating();

    return scoreData;
}

function highlightKeywords() {

    // to do: get them from the PHP config file! 
    var keywords = [
        'migra*', 
        'immigra*', 
        'emigra*', 
        'in-migra*', 
        'out-migra*', 
        'post-migra*', 
        'pre-migra*', 
        'on-migra*', 
        'refugee*', 
        'ethnic*', 
        'border*',
        'racis*', 
        'citizen*',  
        'alien*', 
        'foreign*',
        'diaspor*', 
        'smuggl*', 
        'traffick*', 
        'transnational*',
        'human mobil', 
        'asylum seek', 
        'intra-EU mobil', 
        'country of birth',
        'second generation'
    ];
    var query = $('.query-input').val().split(' ');
        
    keywords = $.merge(keywords, query).filter( onlyUnique ).filter(removeShortWords);

    highlightKwd(keywords, '.item-title-holder');
    highlightKwd(keywords, '.item-abstract-holder');
    highlightKwd(keywords, '.item-extracted-abstract-holder');
}

function highlightKwd(keywords, element) {
    
    if(keywords.length) {
        var textNodes;

        $(keywords).each(function() {
            
            var searchTerm = ('\\b' + this + '\\b').replace('*\\b', '').replace(new RegExp('\\*', 'g'), '');
            var term = this.replace(new RegExp('\\*', 'g'), '');
            
            var textNodes = $(element).contents().filter(function() { return this.nodeType === 3 });

            textNodes.each(function() {
              var content = $(this).text();
              var regex = new RegExp(searchTerm, "gi");
              content = content.replace(regex, '<span class="hlght">' + term + '</span>');
              $(this).replaceWith(content);
            });
        });
    }
}

function onlyUnique(value, index, self) { 
    return self.indexOf(value) === index;
}

function removeShortWords(value, index, self) { 
    return value.length > 2;
}
