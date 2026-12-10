import $ from 'jquery';

$(function () {
    let page = 1;

    function load() {
        const params = { page: page };
        const status = $('#status').val();
        if (status) params.status = status;

        $('#message').text('');

        $.ajax({
            url: '/tickets',
            method: 'GET',
            dataType: 'json',
            data: params,
        })
            .done(function (res) {
                const $body = $('#tickets-body').empty();

                if (res.data.length === 0) {
                    $body.append($('<tr>').append(
                        $('<td colspan="6" class="py-4 text-gray-500">').text('No tickets found.')
                    ));
                }

                res.data.forEach(function (t) {
                    $body.append(
                        $('<tr class="border-b">').append(
                            $('<td class="py-2 pr-4">').text(t.id),
                            $('<td class="py-2 pr-4">').text(t.subject),
                            $('<td class="py-2 pr-4">').text(t.status),
                            $('<td class="py-2 pr-4">').text(t.priority),
                            $('<td class="py-2 pr-4">').text(t.assignee ? t.assignee.name : 'Unassigned'),
                            $('<td class="py-2">').text(new Date(t.created_at).toLocaleDateString())
                        )
                    );
                });

                $('#summary').text(res.total + ' tickets - page ' + res.current_page + ' of ' + res.last_page);
                $('#prev').prop('disabled', res.current_page <= 1);
                $('#next').prop('disabled', res.current_page >= res.last_page);
            })
            .fail(function (xhr) {
                const msg = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Something went wrong (' + xhr.status + ').';
                $('#message').text(msg);
            });
    }

    $('#status').on('change', function () { page = 1; load(); });
    $('#prev').on('click', function () { if (page > 1) { page--; load(); } });
    $('#next').on('click', function () { page++; load(); });

    load();
});