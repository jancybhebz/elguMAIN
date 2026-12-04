(function (window, $) {
    'use strict';

    function csrfHeaders() {
        var meta = document.querySelector('meta[name="X-CSRF-TOKEN"]');
        return meta ? { 'X-CSRF-TOKEN': meta.getAttribute('content') } : {};
    }

    function postForm(url, formEl, onDone) {
        var data = new FormData(formEl);
        $.ajax({
            url: url,
            method: 'POST',
            data: data,
            processData: false,
            contentType: false,
            headers: csrfHeaders(),
            success: function (res) {
                if (typeof onDone === 'function') onDone(res);
                else window.location.reload();
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Request failed.';
                window.alert(msg);
            }
        });
    }

    $(function () {
        var $createForm = $('#misoCreateTicketForm');
        if ($createForm.length) {
            $createForm.on('submit', function (e) {
                e.preventDefault();
                postForm(window.MISO_BASE_URL + 'miso/api/tickets', this, function () {
                    window.location.reload();
                });
            });
        }

        var $table = $('#misoTicketsTable');
        if ($table.length && window.DataTable) {
            var currentStatus = 'all';
            var dt = new DataTable($table[0], {
                processing: true,
                serverSide: true,
                responsive: true,
                ajax: {
                    url: window.MISO_BASE_URL + 'miso/api/tickets',
                    data: function (d) {
                        d.status_filter = currentStatus;
                    }
                },
                columns: [
                    { data: 'ticket_number', render: function (d, t, row) { return '<a class="fw-semibold" href="' + window.MISO_BASE_URL + 'miso/tickets/' + row.id + '">' + d + '</a>'; } },
                    { data: 'subject' },
                    { data: 'office_name', defaultContent: '—' },
                    { data: 'requester_name' },
                    { data: 'priority_name', render: function (d, t, row) { return '<span class="badge bg-' + (row.priority_color || 'secondary') + '">' + (d || 'Normal') + '</span>'; } },
                    { data: 'technician_name', defaultContent: 'Unassigned' },
                    { data: 'status', render: function (d) { return '<span class="badge bg-info text-dark">' + (d || '').replace(/_/g, ' ') + '</span>'; } },
                    { data: 'sla_status', render: function (d) {
                        var cls = d === 'breached' ? 'danger' : (d === 'warning' ? 'warning' : (d === 'met' ? 'success' : 'secondary'));
                        return '<span class="badge bg-' + cls + '">' + (d || 'on_track') + '</span>';
                    }},
                    { data: 'id', orderable: false, render: function (id) {
                        return '<a class="btn btn-sm btn-outline-primary me-1" href="' + window.MISO_BASE_URL + 'miso/tickets/' + id + '">View</a>' +
                               '<a class="btn btn-sm btn-outline-secondary" target="_blank" href="' + window.MISO_BASE_URL + 'miso/tickets/' + id + '/print">PDF</a>';
                    }}
                ]
            });

            $(document).on('click', '.miso-status-tab', function () {
                $('.miso-status-tab').removeClass('active');
                $(this).addClass('active');
                currentStatus = $(this).data('status') || 'all';
                dt.ajax.reload();
            });
        }
    });

    window.MisoHelpdesk = { postForm: postForm };
})(window, window.jQuery);
