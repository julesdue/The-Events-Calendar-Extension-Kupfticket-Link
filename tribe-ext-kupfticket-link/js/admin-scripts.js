jQuery(document).ready(function ($) {
    var $wrapper = $('#kupfticket-fields-wrapper');
    var metaKey = '_tribe_ext_kupfticket_entries';

    function updateIndexesAndLabels() {
        var rowCount = $wrapper.find('.kupfticket-field-row').length;

        $wrapper.find('.kupfticket-field-row').each(function (index) {
            var $row = $(this);

            $row.find('.kupfticket-row-label').text(kupfticket_vars.label_prefix + ' ' + (index + 1));

            $row.find('input[name*="[label]"]').attr({
                'name': metaKey + '[' + index + '][label]',
                'id':   metaKey + '[' + index + '][label]'
            });

            $row.find('input[name*="[url]"]').attr({
                'name': metaKey + '[' + index + '][url]',
                'id':   metaKey + '[' + index + '][url]'
            });

            if (rowCount > 1) {
                $row.find('.remove-kupfticket-row').show();
            } else {
                $row.find('.remove-kupfticket-row').hide();
            }
        });
    }

    $wrapper.sortable({
        items: '.kupfticket-field-row',
        handle: '.sort-handle',
        cursor: 'grabbing',
        axis: 'y',
        placeholder: 'ui-sortable-placeholder',
        forcePlaceholderSize: true,
        opacity: 0.8,
        update: function () {
            updateIndexesAndLabels();
        }
    });

    $('#add-kupfticket-row').on('click', function () {
        var newIndex = $wrapper.find('.kupfticket-field-row').length;

        var html = `
            <div class="kupfticket-field-row">
                <button type="button" class="remove-kupfticket-row" title="${kupfticket_vars.remove_button_text}">
                    <span class="dashicons dashicons-trash" aria-hidden="true"></span>
                </button>
                <div class="kupfticket-row-header">
                    <span class="dashicons dashicons-menu sort-handle"></span>
                    <p class="kupfticket-row-label">${kupfticket_vars.label_prefix} ${newIndex + 1}</p>
                </div>
                <div class="kupfticket-field">
                    <label for="${metaKey}[${newIndex}][label]">Button Label (optional)</label>
                    <input type="text" id="${metaKey}[${newIndex}][label]" name="${metaKey}[${newIndex}][label]" value="" class="large-text" placeholder="Jetzt Ticket kaufen" />
                </div>
                <div class="kupfticket-field">
                    <label for="${metaKey}[${newIndex}][url]">${kupfticket_vars.url_label}</label>
                    <input type="url" id="${metaKey}[${newIndex}][url]" name="${metaKey}[${newIndex}][url]" value="" class="large-text" placeholder="https://kupfticket.com/..." />
                </div>
            </div>
        `;

        $wrapper.append(html);
        $wrapper.sortable('refresh');
        updateIndexesAndLabels();
    });

    $wrapper.on('click', '.remove-kupfticket-row', function () {
        if ($wrapper.find('.kupfticket-field-row').length <= 1) {
            return;
        }
        if (confirm(kupfticket_vars.confirm_remove)) {
            $(this).closest('.kupfticket-field-row').remove();
            updateIndexesAndLabels();
        }
    });

    updateIndexesAndLabels();
});
