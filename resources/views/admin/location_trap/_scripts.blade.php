<script>
    function initTrapLocationSelect($el) {
        $el.select2({
            theme: 'bootstrap',
            placeholder: 'Выберите локацию',
            allowClear: true,
            minimumInputLength: 0,
            width: '100%',
            ajax: {
                url: '{{ route('admin.api.locations') }}',
                dataType: 'json',
                delay: 250,
                data: function (p) { return { q: p.term, page: p.page || 1 }; },
                processResults: function (data, p) {
                    p.page = p.page || 1;
                    return { results: data.results, pagination: { more: data.pagination.more } };
                },
                cache: true
            }
        });
    }
    $('.trap-location-select').each(function () { initTrapLocationSelect($(this)); });

    // Точки: добавление и удаление строк.
    var trapPointIndex = $('#trap-points tbody tr').length;
    $('#trap-point-add').on('click', function () {
        var $row = $($('#trap-point-template').html().replace(/__I__/g, trapPointIndex++));
        $('#trap-points tbody').append($row);
        $row.find('.trap-location-select').each(function () { initTrapLocationSelect($(this)); });
    });
    $('#trap-points').on('click', '.trap-point-remove', function () { $(this).closest('tr').remove(); });

    // Поля config показываем только для выбранного типа; остальные отключаем, чтобы не уходили в форму.
    function syncTrapType() {
        var type = $('#trap-type').val();
        $('.trap-config').each(function () {
            var active = $(this).data('type') === type;
            $(this).toggle(active).find('[data-type-field]').prop('disabled', !active);
        });
        var zones = $('#trap-type option:selected').data('zones') === 1;
        $('#trap-mode option[value!="points"]').prop('disabled', !zones);
        if (!zones && $('#trap-mode').val() !== 'points') {
            $('#trap-mode').val('points');
        }
        syncTrapMode();
    }

    // Секции размещения: только для выбранного режима; скрытые поля отключаем.
    function syncTrapMode() {
        var mode = $('#trap-mode').val();
        $('.trap-mode-section').each(function () {
            var active = String($(this).data('modes')).split(' ').indexOf(mode) !== -1;
            $(this).toggle(active).find('input, select').prop('disabled', !active);
        });
    }
    $('#trap-type').on('change', syncTrapType);
    $('#trap-mode').on('change', syncTrapMode);
    syncTrapType();
</script>
