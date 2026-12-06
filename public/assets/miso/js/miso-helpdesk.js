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

    function postAction(url, payload, onDone) {
        $.ajax({
            url: url,
            method: 'POST',
            data: payload || {},
            headers: csrfHeaders(),
            success: function (res) {
                if (typeof onDone === 'function') onDone(res);
                else window.location.reload();
            },
            error: function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Action failed.';
                window.alert(msg);
            }
        });
    }

    $(function () {
        // Maximize / Restore toggle for Create & Edit modals
        $(document).on('click', '.miso-modal-maximize', function () {
            var $btn = $(this);
            var $dialog = $btn.closest('.modal-dialog');
            var isFull = $dialog.toggleClass('modal-fullscreen').hasClass('modal-fullscreen');
            $btn.attr('aria-pressed', isFull ? 'true' : 'false')
                .attr('title', isFull ? 'Restore size' : 'Maximize modal');
            $btn.find('i[data-feather]').attr('data-feather', isFull ? 'minimize-2' : 'maximize-2');
            if (window.feather) window.feather.replace();
        });

        var $createForm = $('#misoCreateTicketForm');
        if ($createForm.length) {
            $createForm.on('submit', function (e) {
                e.preventDefault();
                postForm(window.MISO_BASE_URL + 'miso/api/tickets', this, function () {
                    window.location.reload();
                });
            });
        }

        // Equipment & Supplies CRUD modals
        $(document).on('click', '#misoNewEquipmentBtn', function () {
            var f = $('#misoEquipmentForm')[0];
            if (f) f.reset();
            $('#misoEquipmentForm [name="id"]').val('');
            $('#misoEquipmentModalTitle').text('Add IT Equipment');
        });

        $(document).on('click', '.miso-edit-equipment-btn', function () {
            var eq = $(this).data('equipment') || {};
            var $f = $('#misoEquipmentForm');
            $('#misoEquipmentModalTitle').text('Edit IT Equipment — ' + (eq.asset_code || ''));
            $.each(eq, function (k, v) {
                $f.find('[name="' + k + '"]').val(v === null ? '' : v);
            });
        });

        $('#misoEquipmentForm').on('submit', function (e) {
            e.preventDefault();
            postForm(window.MISO_BASE_URL + 'miso/api/assets/save', this);
        });

        $(document).on('click', '.miso-assign-equipment-btn', function () {
            $('#misoAssignEqId').val($(this).data('id'));
            $('#misoAssignEqName').text($(this).data('name') || '');
            $('#misoAssignEqForm [name="office_id"]').val($(this).data('office') || '');
        });

        $('#misoAssignEqForm').on('submit', function (e) {
            e.preventDefault();
            postForm(window.MISO_BASE_URL + 'miso/api/assets/' + $('#misoAssignEqId').val() + '/assign', this);
        });

        $(document).on('click', '.miso-return-equipment-btn', function () {
            $('#misoReturnEqId').val($(this).data('id'));
            $('#misoReturnEqName').text($(this).data('name') || '');
        });

        $('#misoReturnEqForm').on('submit', function (e) {
            e.preventDefault();
            postForm(window.MISO_BASE_URL + 'miso/api/assets/' + $('#misoReturnEqId').val() + '/return', this);
        });

        $(document).on('click', '.miso-archive-equipment-btn', function () {
            if (window.confirm('Archive this IT equipment?')) {
                postAction(window.MISO_BASE_URL + 'miso/api/assets/' + $(this).data('id') + '/archive');
            }
        });

        $(document).on('click', '#misoNewSupplyBtn', function () {
            var f = $('#misoSupplyForm')[0];
            if (f) f.reset();
            $('#misoSupplyForm [name="id"]').val('');
            $('#misoSupplyModalTitle').text('Add IT Supply / Spare Part');
        });

        $(document).on('click', '.miso-edit-supply-btn', function () {
            var s = $(this).data('supply') || {};
            var $f = $('#misoSupplyForm');
            $('#misoSupplyModalTitle').text('Edit IT Supply — ' + (s.item_code || ''));
            $.each(s, function (k, v) {
                $f.find('[name="' + k + '"]').val(v === null ? '' : v);
            });
        });

        $('#misoSupplyForm').on('submit', function (e) {
            e.preventDefault();
            postForm(window.MISO_BASE_URL + 'miso/api/supplies/save', this);
        });

        $(document).on('click', '.miso-stock-supply-btn', function () {
            $('#misoStockSupId').val($(this).data('id'));
            $('#misoStockSupName').text($(this).data('name') || '');
            $('#misoStockSupCurrent').text($(this).data('stock') || '0');
            $('#misoStockForm [name="unit_cost"]').val($(this).data('cost') || '0.00');
        });

        $('#misoStockForm').on('submit', function (e) {
            e.preventDefault();
            postForm(window.MISO_BASE_URL + 'miso/api/supplies/' + $('#misoStockSupId').val() + '/stock', this);
        });

        $(document).on('click', '.miso-archive-supply-btn', function () {
            if (window.confirm('Archive this IT supply item?')) {
                postAction(window.MISO_BASE_URL + 'miso/api/supplies/' + $(this).data('id') + '/archive');
            }
        });

        // Server-side Tickets DataTable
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
                        return '<div class="btn-group btn-group-sm">' +
                               '<a class="btn btn-outline-primary" href="' + window.MISO_BASE_URL + 'miso/tickets/' + id + '">View</a>' +
                               '<a class="btn btn-outline-secondary" target="_blank" href="' + window.MISO_BASE_URL + 'miso/tickets/' + id + '/print">PDF</a>' +
                               '</div>';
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

    window.MisoHelpdesk = { postForm: postForm, postAction: postAction };
})(window, window.jQuery);
