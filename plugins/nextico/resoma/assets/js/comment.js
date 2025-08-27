$(function () {
    $('.comment-link').click(function () {
        $('#comFormid').val($(this).data('id'));
        tinyMCE.get('template_content').setContent($(this).data('prototype'));
    });
});
