jQuery(document).ready(function($) {
    // Drag and drop upload
    var $uploadArea = $('.i3dpv-upload-area');
    var $fileInput = $('#i3dpv-file-upload');
    var $uploadBtn = $('#i3dpv-upload-btn');
    var $progress = $('#i3dpv-upload-progress');

    $uploadArea.on('dragover dragenter', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('dragover');
    });

    $uploadArea.on('dragleave dragend', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');
    });

    $uploadArea.on('drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');

        var files = e.originalEvent.dataTransfer.files;
        handleFiles(files);
    });

    $fileInput.on('change', function() {
        handleFiles(this.files);
    });

    $uploadBtn.on('click', function() {
        $fileInput.click();
    });

    function handleFiles(files) {
        var formData = new FormData();
        for (var i = 0; i < files.length; i++) {
            formData.append('files[]', files[i]);
        }
        formData.append('action', 'i3dpv_upload_model');
        formData.append('nonce', i3dpv_ajax.nonce);

        $.ajax({
            url: i3dpv_ajax.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            beforeSend: function() {
                $progress.show();
            },
            xhr: function() {
                var xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function(e) {
                    if (e.lengthComputable) {
                        var percentComplete = (e.loaded / e.total) * 100;
                        $progress.find('progress').val(percentComplete);
                    }
                });
                return xhr;
            },
            success: function(response) {
                $progress.hide();
                location.reload(); // Refresh to show new models
            },
            error: function() {
                $progress.hide();
                alert('Upload failed');
            }
        });
    }

    // Delete model
    $('.i3dpv-delete-model').on('click', function() {
        var modelId = $(this).data('id');
        if (confirm('Are you sure you want to delete this model?')) {
            $.ajax({
                url: i3dpv_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'i3dpv_delete_model',
                    model_id: modelId,
                    nonce: i3dpv_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        location.reload();
                    }
                }
            });
        }
    });
});
