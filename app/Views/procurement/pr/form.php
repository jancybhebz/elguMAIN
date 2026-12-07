<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$pr            = is_array($pr ?? null) ? $pr : [];
$offices       = is_array($offices ?? null) ? $offices : [];
$approvedPpmps = is_array($approvedPpmps ?? null) ? $approvedPpmps : [];
$fundSources   = is_array($fundSources ?? null) ? $fundSources : [];
$mode          = (string) ($mode ?? 'create');
$isEdit        = $mode === 'edit' && ! empty($pr['id']);
$actionUrl     = $isEdit ? base_url('procurement/pr/' . (int) $pr['id'] . '/update') : base_url('procurement/pr/store');

$existingItems = [];
foreach (($pr['items'] ?? []) as $row) {
    $existingItems[] = [
        'ppmp_item_id'      => (string) ($row['ppmp_item_id'] ?? ''),
        'stock_property_no' => (string) ($row['stock_property_no'] ?? ''),
        'unit'              => (string) ($row['unit'] ?? ''),
        'item_description'  => (string) ($row['item_description'] ?? ''),
        'quantity'          => (float) ($row['quantity'] ?? 1),
        'unit_cost'         => (float) ($row['unit_cost'] ?? 0),
    ];
}
?>
<div class="app-page" x-data="purchaseRequestForm">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; COA Purchase Request</div>
            <h1 class="app-header__title"><?= esc($title ?? 'Purchase Request'); ?></h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= $isEdit ? base_url('procurement/pr/' . (int) $pr['id']) : base_url('procurement/pr'); ?>">
                Back
            </a>
        </div>
    </header>

    <form method="post" action="<?= $actionUrl; ?>" id="prForm">
        <?= csrf_field(); ?>

        <div class="card shadow-sm mb-3">
            <div class="card-header bg-light fw-semibold">PR Header &amp; PPMP Linkage</div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">PR No.</label>
                    <input type="text" class="form-control" value="<?= esc((string) ($pr['pr_no'] ?? 'Auto-generated on save')); ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="pr_date">PR Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="pr_date" name="pr_date"
                           value="<?= esc((string) old('pr_date', $pr['pr_date'] ?? date('Y-m-d'))); ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="fiscal_year">Fiscal Year <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="fiscal_year" name="fiscal_year" min="2024" max="2100"
                           value="<?= esc((string) old('fiscal_year', $pr['fiscal_year'] ?? date('Y'))); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="office_id">Office / Department <span class="text-danger">*</span></label>
                    <select class="form-select" id="office_id" name="office_id" x-model="officeId" required>
                        <option value="">Select Office</option>
                        <?php foreach ($offices as $office): ?>
                            <option value="<?= (int) $office['id']; ?>">
                                <?= esc(($office['office_code'] ? $office['office_code'] . ' - ' : '') . $office['office_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label" for="ppmp_id">Linked Approved / Consolidated PPMP <span class="text-danger">*</span></label>
                    <select class="form-select" id="ppmp_id" name="ppmp_id" x-model="ppmpId" @change="fetchPpmpItems" required>
                        <option value="">-- Select Approved PPMP --</option>
                        <?php foreach ($approvedPpmps as $ppmp): ?>
                            <option value="<?= (int) $ppmp['id']; ?>">
                                <?= esc($ppmp['ppmp_no'] . ' (' . ($ppmp['office_code'] ?: $ppmp['office_name']) . ' - FY ' . $ppmp['fiscal_year'] . ', ' . strtoupper((string) $ppmp['status']) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="section">Section</label>
                    <input type="text" class="form-control" id="section" name="section"
                           value="<?= esc((string) old('section', $pr['section'] ?? '')); ?>" placeholder="e.g. Administrative">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="source_of_funds">Source of Funds / Fund Cluster <span class="text-danger">*</span></label>
                    <select class="form-select" id="source_of_funds" name="source_of_funds" required>
                        <?php $selectedFund = (string) old('source_of_funds', $pr['source_of_funds'] ?? 'General Fund'); ?>
                        <?php foreach ($fundSources as $fs): ?>
                            <option value="<?= esc($fs); ?>" <?= $selectedFund === $fs ? 'selected' : ''; ?>><?= esc($fs); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="requested_by_name">Requested By (Name)</label>
                    <input type="text" class="form-control" id="requested_by_name" name="requested_by_name"
                           value="<?= esc((string) old('requested_by_name', $pr['requested_by_name'] ?? '')); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="requested_by_designation">Designation</label>
                    <input type="text" class="form-control" id="requested_by_designation" name="requested_by_designation"
                           value="<?= esc((string) old('requested_by_designation', $pr['requested_by_designation'] ?? '')); ?>" placeholder="e.g. Department Head">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="purpose">Purpose <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="purpose" name="purpose"
                           value="<?= esc((string) old('purpose', $pr['purpose'] ?? '')); ?>" required placeholder="Purpose of the purchase request">
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Purchase Request Line Items (Linked to PPMP ABC Balance)</span>
                <button type="button" class="btn btn-sm btn-outline-primary" @click="addRow">
                    + Add Line Item
                </button>
            </div>
            <div class="card-body">
                <div class="alert alert-info py-2 small" x-show="loadingPpmp" x-cloak>
                    Loading approved PPMP line items and remaining ABC balances...
                </div>
                <div class="alert alert-danger py-2 small" x-show="ppmpError !== ''" x-text="ppmpError" x-cloak></div>
                <div class="alert alert-warning py-2 small" x-show="hasBudgetWarning" x-cloak>
                    One or more line items exceed the remaining PPMP ABC balance. Please adjust quantities or unit costs before saving.
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th style="width: 24%;">PPMP Line Item &amp; Remaining ABC</th>
                                <th style="width: 10%;">Stock / Prop. No.</th>
                                <th style="width: 8%;">Unit</th>
                                <th style="width: 24%;">Item Description</th>
                                <th style="width: 10%;">Qty</th>
                                <th style="width: 11%;">Unit Cost (&#8369;)</th>
                                <th style="width: 11%;">Total Cost (&#8369;)</th>
                                <th style="width: 2%;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, idx) in rows" :key="idx">
                                <tr>
                                    <td>
                                        <select class="form-select form-select-sm"
                                                :name="'items[' + idx + '][ppmp_item_id]'"
                                                x-model="row.ppmp_item_id"
                                                @change="onSelectPpmpItem(row)"
                                                required>
                                            <option value="">-- Select PPMP Item --</option>
                                            <template x-for="pi in ppmpItems" :key="pi.id">
                                                <option :value="String(pi.id)"
                                                        x-text="pi.project_description.substring(0, 45) + ' (Rem: ₱' + formatMoney(pi.remaining_balance) + ')'"></option>
                                            </template>
                                        </select>
                                        <div class="small mt-1" x-show="row.ppmp_item_id !== ''">
                                            <span class="text-muted">Remaining ABC: </span>
                                            <strong :class="isRowOverBudget(row) ? 'text-danger' : 'text-success'"
                                                    x-text="'₱' + formatMoney(getRemainingForPpmpItem(row.ppmp_item_id))"></strong>
                                        </div>
                                        <div class="small text-danger fw-semibold" x-show="isRowOverBudget(row)">
                                            Exceeds remaining PPMP balance!
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm"
                                               :name="'items[' + idx + '][stock_property_no]'"
                                               x-model="row.stock_property_no">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm"
                                               :name="'items[' + idx + '][unit]'"
                                               x-model="row.unit" required placeholder="pcs/box">
                                    </td>
                                    <td>
                                        <textarea class="form-control form-control-sm" rows="2"
                                                  :name="'items[' + idx + '][item_description]'"
                                                  x-model="row.item_description" required></textarea>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end"
                                               :name="'items[' + idx + '][quantity]'"
                                               x-model.number="row.quantity" required>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end"
                                               :name="'items[' + idx + '][unit_cost]'"
                                               x-model.number="row.unit_cost" required>
                                    </td>
                                    <td class="text-end fw-semibold">
                                        <span :class="isRowOverBudget(row) ? 'text-danger' : ''"
                                              x-text="'₱' + formatMoney(rowTotal(row))"></span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger" @click="removeRow(idx)" x-show="rows.length > 1">&times;</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot>
                            <tr class="table-light fw-bold">
                                <td colspan="6" class="text-end">TOTAL ESTIMATED COST (PhP)</td>
                                <td class="text-end text-primary" x-text="'₱' + formatMoney(grandTotal)"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="<?= base_url('procurement/pr'); ?>" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary" :disabled="hasBudgetWarning || rows.length === 0">
                <?= $isEdit ? 'Update Purchase Request' : 'Save PR as Draft'; ?>
            </button>
        </div>
    </form>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
document.addEventListener('alpine:init', function () {
    Alpine.data('purchaseRequestForm', function () {
        return {
            officeId: <?= json_encode((string) old('office_id', $pr['office_id'] ?? '')); ?>,
            ppmpId: <?= json_encode((string) old('ppmp_id', $pr['ppmp_id'] ?? '')); ?>,
            excludePrId: <?= (int) ($pr['id'] ?? 0); ?>,
            ppmpItems: [],
            loadingPpmp: false,
            ppmpError: '',
            rows: <?= json_encode($existingItems !== [] ? $existingItems : [[
                'ppmp_item_id'      => '',
                'stock_property_no' => '',
                'unit'              => '',
                'item_description'  => '',
                'quantity'          => 1,
                'unit_cost'         => 0,
            ]]); ?>,

            init: function () {
                if (this.ppmpId) {
                    this.fetchPpmpItems();
                }
            },

            fetchPpmpItems: function () {
                var self = this;
                self.ppmpError = '';
                self.ppmpItems = [];
                if (!self.ppmpId) {
                    return;
                }
                self.loadingPpmp = true;
                var url = <?= json_encode(base_url('procurement/pr/ppmp-items')); ?> + '/' + encodeURIComponent(self.ppmpId);
                if (self.excludePrId > 0) {
                    url += '?exclude_pr_id=' + self.excludePrId;
                }
                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(function (resp) { return resp.json(); })
                    .then(function (data) {
                        if (!data || !data.ok) {
                            self.ppmpError = (data && data.message) ? data.message : 'Failed to load PPMP items.';
                            return;
                        }
                        self.ppmpItems = data.items || [];
                        if (!self.officeId && data.ppmp && data.ppmp.office_id) {
                            self.officeId = String(data.ppmp.office_id);
                        }
                    })
                    .catch(function () {
                        self.ppmpError = 'Unable to fetch PPMP items.';
                    })
                    .finally(function () {
                        self.loadingPpmp = false;
                    });
            },

            addRow: function () {
                this.rows.push({
                    ppmp_item_id: '',
                    stock_property_no: '',
                    unit: '',
                    item_description: '',
                    quantity: 1,
                    unit_cost: 0
                });
            },

            removeRow: function (idx) {
                if (this.rows.length > 1) {
                    this.rows.splice(idx, 1);
                }
            },

            onSelectPpmpItem: function (row) {
                var found = this.ppmpItems.find(function (pi) {
                    return String(pi.id) === String(row.ppmp_item_id);
                });
                if (found && !row.item_description) {
                    row.item_description = found.project_description;
                }
            },

            rowTotal: function (row) {
                var q = parseFloat(row.quantity) || 0;
                var c = parseFloat(row.unit_cost) || 0;
                return Math.round(q * c * 100) / 100;
            },

            getRemainingForPpmpItem: function (ppmpItemId) {
                var found = this.ppmpItems.find(function (pi) {
                    return String(pi.id) === String(ppmpItemId);
                });
                return found ? parseFloat(found.remaining_balance) : 0;
            },

            isRowOverBudget: function (row) {
                if (!row.ppmp_item_id || this.ppmpItems.length === 0) {
                    return false;
                }
                var targetId = String(row.ppmp_item_id);
                var sumForItem = 0;
                for (var i = 0; i < this.rows.length; i++) {
                    if (String(this.rows[i].ppmp_item_id) === targetId) {
                        sumForItem += this.rowTotal(this.rows[i]);
                    }
                }
                return sumForItem - this.getRemainingForPpmpItem(targetId) > 0.009;
            },

            get hasBudgetWarning() {
                for (var i = 0; i < this.rows.length; i++) {
                    if (this.isRowOverBudget(this.rows[i])) {
                        return true;
                    }
                }
                return false;
            },

            get grandTotal() {
                var sum = 0;
                for (var i = 0; i < this.rows.length; i++) {
                    sum += this.rowTotal(this.rows[i]);
                }
                return Math.round(sum * 100) / 100;
            },

            formatMoney: function (val) {
                var num = parseFloat(val) || 0;
                return num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        };
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
<?= $this->endSection(); ?>
