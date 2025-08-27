tinymce.init({
    selector: '#template_content',
    height: 300,
    menubar: false,
    plugins: [
        "advlist autolink lists link image charmap print preview anchor",
        "searchreplace visualblocks code fullscreen",
        "insertdatetime media table contextmenu paste imagetools wordcount emoticons"
    ],
    toolbar: "bold italic bullist numlist link image emoticons media"
});
