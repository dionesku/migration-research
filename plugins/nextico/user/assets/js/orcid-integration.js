$(document).ready(function() {
    if(orcidIntegrationShowModal) {
        $('#orcidIntegrationModal').modal('show');
    }

    $('#orcidIntegrationModal').on('show.bs.modal', function (event) {
        var orcidId = $('#orcid-id-input').val().replace(/https?:\/\/orcid.org\/?/ig, '');
        var modal = $(this);
        $('#modal-orcid-id-input', modal).val(orcidId);
      })
});