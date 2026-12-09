(function (window, $) {
    'use strict';

    window.MisoApp = {
        getCsrf: function () {
            var metaName = document.querySelector('meta[name="csrf-token-name"]');
            var metaVal = document.querySelector('meta[name="csrf-token-hash"]');
            return {
                name: metaName ? metaName.getAttribute('content') : 'csrf_test_name',
                hash: metaVal ? metaVal.getAttribute('content') : ''
            };
        },
        postForm: function (url, formDataOrObj) {
            var csrf = this.getCsrf();
            var isFormData = (formDataOrObj instanceof FormData);
            if (isFormData) {
                if (csrf.hash && !formDataOrObj.has(csrf.name)) {
                    formDataOrObj.append(csrf.name, csrf.hash);
                }
            } else {
                formDataOrObj = formDataOrObj || {};
                if (csrf.hash && !formDataOrObj[csrf.name]) {
                    formDataOrObj[csrf.name] = csrf.hash;
                }
            }

            return $.ajax({
                url: url,
                method: 'POST',
                data: formDataOrObj,
                processData: !isFormData,
                contentType: isFormData ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
        },
        statusBadge: function (status) {
            var s = String(status || '').toLowerCase();
            var cls = 'secondary';
            if (['resolved', 'acknowledged', 'closed', 'met', 'approved'].indexOf(s) !== -1) cls = 'success';
            else if (['assigned', 'in_progress', 'on_track'].indexOf(s) !== -1) cls = 'primary';
            else if (['submitted', 'under_review', 'on_hold', 'awaiting_parts', 'pending_approval', 'pending', 'warning', 'paused'].indexOf(s) !== -1) cls = 'warning';
            else if (['breached', 'escalated', 'reopened', 'cancelled', 'rejected'].indexOf(s) !== -1) cls = 'danger';
            return '<span class="badge bg-' + cls + ' miso-status-badge">' + s.replace(/_/g, ' ') + '</span>';
        }
    };
})(window, jQuery);
