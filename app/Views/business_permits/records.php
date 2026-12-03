<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$titles = [
    'compliance' => 'Compliance monitoring',
    'case' => 'Case management',
    'notice' => 'Notices',
    'issuance' => 'Issuances',
];
$permission = match ($recordType) {
    'compliance' => 'compliance.manage',
    'case' => 'cases.manage',
    'notice' => 'notices.manage',
    default => 'issuances.manage',
};
$statuses = match ($recordType) {
    'compliance' => ['open' => 'Open', 'compliant' => 'Compliant', 'non_compliant' => 'Non-compliant', 'follow_up' => 'Follow-up'],
    'case' => ['open' => 'Open', 'under_review' => 'Under review', 'resolved' => 'Resolved', 'closed' => 'Closed'],
    'notice' => ['draft' => 'Draft', 'issued' => 'Issued', 'served' => 'Served', 'cancelled' => 'Cancelled'],
    default => ['draft' => 'Draft', 'issued' => 'Issued', 'active' => 'Active', 'revoked' => 'Revoked'],
};
$statusTones = [
    'compliant' => 'bp-badge--success',
    'resolved' => 'bp-badge--success',
    'closed' => 'bp-badge--neutral',
    'served' => 'bp-badge--success',
    'active' => 'bp-badge--success',
    'open' => 'bp-badge--warning',
    'under_review' => 'bp-badge--info',
    'follow_up' => 'bp-badge--warning',
    'issued' => 'bp-badge--info',
    'draft' => 'bp-badge--neutral',
    'non_compliant' => 'bp-badge--danger',
    'cancelled' => 'bp-badge--danger',
    'revoked' => 'bp-badge--danger',
];
$routeSegment = $recordType === 'case' ? 'cases' : ($recordType === 'issuance' ? 'issuances' : $recordType);
$formActionBase = base_url('business-permits/' . $routeSegment);
$canManage = in_array($permission, $businessPermissions ?? [], true);
$showRecipientAndRef = in_array($recordType, ['notice', 'issuance'], true);
$activeTemplates = is_array($templates ?? null) ? $templates : [];
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Business Permit Office</div>
            <h1 class="bp-header__title"><?= esc($titles[$recordType]); ?></h1>
        </div>
        <div class="bp-header__actions">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#recordModal" data-mode="create">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>Add record</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <section class="bp-card">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle data-table bp-table">
                <thead>
                    <tr>
                        <th>Business</th>
                        <th>BIN</th>
                        <th>Title</th>
                        <?php if ($recordType === 'issuance'): ?>
                            <th>Issuance type</th>
                        <?php endif; ?>
                        <th>Status</th>
                        <th>Start date</th>
                        <th>Due date</th>
                        <?php if ($showRecipientAndRef): ?>
                            <th>Recipient</th>
                            <th>Reference</th>
                        <?php endif; ?>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $row): ?>
                        <?php
                        $statusKey = (string) ($row['status'] ?? '');
                        $statusLabel = $statuses[$statusKey] ?? $statusKey;
                        $toneClass = $statusTones[$statusKey] ?? 'bp-badge--neutral';
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($row['business_name']); ?></div>
                                <?php if (! empty($row['permit_no'])): ?>
                                    <div class="small text-secondary"><?= esc($row['permit_no']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><code><?= esc($row['business_identification_number']); ?></code></td>
                            <td><?= esc($row['title']); ?></td>
                            <?php if ($recordType === 'issuance'): ?>
                                <?php $iType = (string) ($row['issuance_type'] ?? 'permit') ?: 'permit'; ?>
                                <td>
                                    <span class="bp-badge <?= $iType === 'certification' ? 'bp-badge--info' : 'bp-badge--neutral'; ?>">
                                        <?= esc(\App\Services\BusinessPermitService::ISSUANCE_TYPES[$iType] ?? ucfirst($iType)); ?>
                                    </span>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span class="bp-badge <?= esc($toneClass, 'attr'); ?>"><?= esc($statusLabel); ?></span>
                            </td>
                            <td><?= esc($row['start_date'] ?: '—'); ?></td>
                            <td><?= esc($row['due_date'] ?: '—'); ?></td>
                            <?php if ($showRecipientAndRef): ?>
                                <td><?= esc($row['recipient'] ?: '—'); ?></td>
                                <td><?= esc($row['reference_no'] ?: '—'); ?></td>
                            <?php endif; ?>
                            <td class="text-end">
                                <div class="bp-table-actions">
                                    <?php if ($showRecipientAndRef && $activeTemplates !== []): ?>
                                        <?php if (count($activeTemplates) === 1): ?>
                                            <a
                                                class="btn btn-sm btn-outline-secondary"
                                                href="<?= base_url('business-permits/records/' . (int) $row['id'] . '/print?template_id=' . (int) $activeTemplates[0]['id']); ?>"
                                                target="_blank"
                                                rel="noopener"
                                                title="Print using <?= esc($activeTemplates[0]['template_name'], 'attr'); ?>"
                                            >
                                                <i data-feather="printer" aria-hidden="true"></i>
                                                <span>Print</span>
                                            </a>
                                        <?php else: ?>
                                            <div class="btn-group btn-group-sm">
                                                <a
                                                    class="btn btn-outline-secondary"
                                                    href="<?= base_url('business-permits/records/' . (int) $row['id'] . '/print'); ?>"
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    <i data-feather="printer" aria-hidden="true"></i>
                                                    <span>Print</span>
                                                </a>
                                                <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <span class="visually-hidden">Choose template</span>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <?php foreach ($activeTemplates as $tpl): ?>
                                                        <li>
                                                            <a
                                                                class="dropdown-item"
                                                                href="<?= base_url('business-permits/records/' . (int) $row['id'] . '/print?template_id=' . (int) $tpl['id']); ?>"
                                                                target="_blank"
                                                                rel="noopener"
                                                            >
                                                                <?= esc($tpl['template_name']); ?><?= (int) $tpl['is_default'] === 1 ? ' (Default)' : ''; ?>
                                                            </a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($canManage): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#recordModal"
                                            data-mode="edit"
                                            data-id="<?= (int) $row['id']; ?>"
                                            data-record="<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE), 'attr'); ?>"
                                        >
                                            <i data-feather="edit-2" aria-hidden="true"></i>
                                            <span>Update</span>
                                        </button>
                                    <?php elseif (! ($showRecipientAndRef && $activeTemplates !== [])): ?>
                                        <span class="text-secondary">—</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal bp-modal" id="recordModal" tabindex="-1" aria-labelledby="recordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form id="recordForm" method="post" class="modal-content" action="<?= esc($formActionBase, 'attr'); ?>">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <div>
                    <div class="bp-eyebrow"><?= esc($titles[$recordType]); ?></div>
                    <h2 class="modal-title h5 mb-0" id="recordModalTitle">Add record</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="record-business-search">Business establishment</label>
                        <input class="form-control" type="search" id="record-business-search" placeholder="Search by business name or BIN" autocomplete="off" aria-controls="record-business-results" required>
                        <input type="hidden" name="establishment_id" id="record-business">
                        <div class="list-group mt-1" id="record-business-results" role="listbox" aria-label="Matching business establishments" hidden></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="record-title">Title</label>
                        <input class="form-control" id="record-title" name="title" maxlength="200" required>
                    </div>
                    <?php if ($recordType === 'issuance'): ?>
                        <div class="col-md-6">
                            <label class="form-label" for="record-issuance-type">Issuance type</label>
                            <select class="form-select" id="record-issuance-type" name="issuance_type" required>
                                <?php foreach (\App\Services\BusinessPermitService::ISSUANCE_TYPES as $value => $label): ?>
                                    <option value="<?= esc($value, 'attr'); ?>"><?= esc($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <label class="form-label" for="record-status">Status</label>
                        <select class="form-select" id="record-status" name="status">
                            <?php foreach ($statuses as $value => $label): ?>
                                <option value="<?= esc($value, 'attr'); ?>"><?= esc($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="record-reference">Reference number</label>
                        <input class="form-control" id="record-reference" name="reference_no" maxlength="100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="record-start">Start / issue date</label>
                        <input class="form-control" type="date" id="record-start" name="start_date">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="record-due">Due date</label>
                        <input class="form-control" type="date" id="record-due" name="due_date">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="record-closed">Closed / served date</label>
                        <input class="form-control" type="date" id="record-closed" name="closed_date">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="record-recipient">Recipient</label>
                        <input class="form-control" id="record-recipient" name="recipient" maxlength="200">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="record-notes">Findings and notes</label>
                        <textarea class="form-control" id="record-notes" name="notes" rows="3"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save record</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce(); ?>>
(() => {
    const type = <?= json_encode($recordType); ?>;
    const base = '<?= esc($formActionBase, 'js'); ?>';
    const modal = document.getElementById('recordModal');
    const form = document.getElementById('recordForm');
    const businessSearch = document.getElementById('record-business-search');
    const businessSelect = document.getElementById('record-business');
    const businessResults = document.getElementById('record-business-results');
    const establishments = <?= json_encode(array_map(static fn (array $e): array => [
        'id' => (int) $e['id'],
        'name' => (string) $e['business_name'],
        'bin' => (string) $e['business_identification_number'],
    ], $establishments), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const defaultStatus = ['notice', 'issuance'].includes(type) ? 'draft' : 'open';
    const fieldMap = [
        ['establishment_id', 'record-business'],
        ['issuance_type', 'record-issuance-type'],
        ['title', 'record-title'],
        ['status', 'record-status'],
        ['reference_no', 'record-reference'],
        ['start_date', 'record-start'],
        ['due_date', 'record-due'],
        ['closed_date', 'record-closed'],
        ['recipient', 'record-recipient'],
        ['notes', 'record-notes']
    ];

    const renderBusinessResults = () => {
        const query = businessSearch.value.trim().toLocaleLowerCase();
        businessSelect.value = '';
        businessResults.replaceChildren();
        if (!query) {
            businessResults.hidden = true;
            return;
        }
        const matches = establishments
            .filter((item) => `${item.name} ${item.bin}`.toLocaleLowerCase().includes(query))
            .sort((a, b) => {
                const aStarts = `${a.name} ${a.bin}`.toLocaleLowerCase().startsWith(query);
                const bStarts = `${b.name} ${b.bin}`.toLocaleLowerCase().startsWith(query);
                return Number(bStarts) - Number(aStarts) || a.name.localeCompare(b.name);
            })
            .slice(0, 20);
        matches.forEach((item) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'list-group-item list-group-item-action';
            option.setAttribute('role', 'option');
            option.textContent = `${item.name} · ${item.bin}`;
            option.addEventListener('click', () => {
                businessSelect.value = String(item.id);
                businessSearch.value = option.textContent;
                businessResults.hidden = true;
                businessSearch.setCustomValidity('');
            });
            businessResults.append(option);
        });
        if (matches.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'list-group-item text-secondary';
            empty.textContent = 'No matching businesses';
            businessResults.append(empty);
        }
        businessResults.hidden = false;
    };
    businessSearch.addEventListener('input', renderBusinessResults);
    businessSearch.addEventListener('change', () => {
        if (!businessSelect.value) businessSearch.setCustomValidity('Select a business from the matching list.');
        else businessSearch.setCustomValidity('');
    });
    form.addEventListener('submit', (event) => {
        if (!businessSelect.value) {
            event.preventDefault();
            businessSearch.setCustomValidity('Select a business from the matching list.');
            businessSearch.reportValidity();
        }
    });

    modal.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        const isEdit = button?.dataset.mode === 'edit';
        const record = isEdit ? JSON.parse(button.dataset.record || '{}') : {};
        document.getElementById('recordModalTitle').textContent = isEdit ? 'Update record' : 'Add record';
        form.action = isEdit ? base + '/' + button.dataset.id : base;

        businessSearch.value = '';
        businessSearch.disabled = isEdit;
        businessSearch.setCustomValidity('');
        businessSelect.value = '';
        businessResults.replaceChildren();
        businessResults.hidden = true;

        fieldMap.forEach(([name, id]) => {
            const el = document.getElementById(id);
            if (!el) return;
            if (name === 'establishment_id' && isEdit) {
                el.value = record.establishment_id ?? '';
                businessSearch.value = `${record.business_name || ''}${record.business_identification_number ? ' · ' + record.business_identification_number : ''}`;
                return;
            }
            if (name === 'issuance_type') {
                el.value = record[name] || 'permit';
                return;
            }
            el.value = record[name] ?? (name === 'status' ? defaultStatus : '');
        });
    });
})();
</script>
<?= $this->endSection(); ?>
