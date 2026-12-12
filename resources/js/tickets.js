import $ from 'jquery';

$(function () {
    const $table = $('#tickets-table');
    const canUpdate = Number($table.data('can-update')) === 1;
    const canDelete = Number($table.data('can-delete')) === 1;
    let page = 1;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'Accept': 'application/json',
        },
    });

    function showError(xhr) {
        const msg = xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : 'Something went wrong (' + xhr.status + ').';
        $('#message').text(msg);
    }

    function actionsCell(t) {
        const $cell = $('<td class="py-2 whitespace-nowrap">');
        $cell.append($('<a class="text-indigo-600 underline mr-3">').attr('href', '/tickets/' + t.id).text('View'));

        if (canUpdate) {
            $cell.append($('<a class="text-indigo-600 underline mr-3">').attr('href', '/tickets/' + t.id + '/edit').text('Edit'));
        }
        if (canDelete) {
            $cell.append($('<button type="button" class="delete-ticket text-red-600 underline">').attr('data-id', t.id).text('Delete'));
        }
        return $cell;
    }

    function load() {
        const params = { page: page };
        if ($('#status').val()) params.status = $('#status').val();
        if ($('#priority').val()) params.priority = $('#priority').val();

        $('#message').text('');

        $.ajax({ url: '/tickets', method: 'GET', data: params })
            .done(function (res) {
                if (res.data.length === 0 && page > 1) {   // e.g. the last row of the last page was deleted
                    page--;
                    return load();
                }

                const $body = $('#tickets-body').empty();

                if (res.data.length === 0) {
                    $body.append($('<tr>').append($('<td colspan="7" class="py-4 text-gray-500">').text('No tickets found.')));
                }

                res.data.forEach(function (t) {
                    $body.append(
                        $('<tr class="border-b">').append(
                            $('<td class="py-2 pr-4">').text(t.id),
                            $('<td class="py-2 pr-4">').append(
                                $('<a class="text-gray-900 hover:underline">').attr('href', '/tickets/' + t.id).text(t.subject)
                            ),
                            $('<td class="py-2 pr-4">').text(t.status),
                            $('<td class="py-2 pr-4">').text(t.priority),
                            $('<td class="py-2 pr-4">').text(t.assignee ? t.assignee.name : 'Unassigned'),
                            $('<td class="py-2 pr-4">').text(new Date(t.created_at).toLocaleDateString()),
                            actionsCell(t)
                        )
                    );
                });

                $('#summary').text(res.total + ' tickets - page ' + res.current_page + ' of ' + res.last_page);
                $('#prev').prop('disabled', res.current_page <= 1);
                $('#next').prop('disabled', res.current_page >= res.last_page);
            })
            .fail(showError);
    }

    $('#status, #priority').on('change', function () { page = 1; load(); });
    $('#prev').on('click', function () { if (page > 1) { page--; load(); } });
    $('#next').on('click', function () { page++; load(); });

    $('#tickets-body').on('click', '.delete-ticket', function () {
        const id = $(this).data('id');
        if (! confirm('Delete ticket #' + id + '?')) return;

        $.ajax({ url: '/tickets/' + id, method: 'DELETE' })
            .done(load)
            .fail(showError);
    });

    load();
});