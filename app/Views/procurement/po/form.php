<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$po            = is_array($po ?? null) ? $po : [];
$conformedNoas = is_array($conformedNoas ?? null) ? $conformedNoas : [];
$mode          = (string) ($mode ?? 'create');
$isEdit        = $mode === 'edit' && ! empty($po['id']);
$actionUrl     = $isEdit ? base_url('procurement/po/' . (int) $po['id'] . '/update') : base_url('procurement/po/store');

$existingItems = [];
foreach (($po['items'] ?? []) as $row) {
    $existingItems[] = [
        'pr_item_id'        => (int) ($row['pr_item_id'] ?? 0),
        'stock_property_no' => (string) ($row['stock_property_no'] ?? ''),
        'unit'              => (string) ($row['unit'] ?? ''),
        'item_description'  => (string) ($row['item_description'] ?? ''),
        'quantity'          => (float) ($row['quantity'] ?? 0),
        'max_quantity'      => (float) ($row['quantity'] ?? 0),
        'unit_cost'         => (float) ($row['unit_cost'] ?? 0),
        'max_unit_cost'     => (float) ($row['unit_cost'] ?? 0),
    ];
}
?>
<div class="app-page" x-data="poForm()">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; COA Purchase Order</div>
            <h1 class="app-header__title"><?= esc($title ?? 'Create Purchase Order'); ?></h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= $isEdit ? base_url('procurement/po/' . (int) $po['id']) : base_url('procurement/po'); ?>">Back</a>
        </div>
    </header>

    <form method="post" action="<?= $actionUrl; ?>">
        <?= csrf_field(); ?>

        <div class="card shadow-sm mb-3">
            <div class="card-header bg-light fw-semibold">PO Header &amp; Conformed NOA Linkage</div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">PO No.</label>
                    <input type="text" class="form-control" value="<?= esc((string) ($po['po_no'] ?? 'Auto-generated on save')); ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="po_date">PO Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="po_date" name="po_date"
                           value="<?= esc((string) old('po_date', $po['po_date'] ?? date('Y-m-d'))); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="noa_id">Conformed Notice of Award (NOA) <span class="text-danger">*</span></label>
                    <select class="form-select" id="noa_id" name="noa_id" x-model="noaId" @change="fetchNoaDetails()" <?= $isEdit ? 'disabled' : 'required'; ?>>
                        <option value="">-- Select Conformed NOA --</option>
                        <?php foreach ($conformedNoas as $nRow): ?>
                            <option value="<?= (int) $nRow['id']; ?>">
                                <?= esc($nRow['noa_no'] . ' — ' . ($nRow['supplier_name'] ?? '') . ' (PR: ' . ($nRow['pr_no'] ?? '') . ', ₱' . number_format((float) $nRow['contract_amount'], 2) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="noa_id" value="<?= (int) $po['noa_id']; ?>">
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Supplier</label>
                    <input type="text" class="form-control bg-light" :value="noaInfo.supplier_name || '<?= esc((string) ($po['supplier_name'] ?? '')); ?>'" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="procurement_mode">Mode of Procurement <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="procurement_mode" name="procurement_mode"
                           x-model="procurementMode" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="obr_no">OBR No.</label>
                    <input type="text" class="form-control" id="obr_no" name="obr_no" x-model="obrNo">
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="place_of_delivery">Place of Delivery <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="place_of_delivery" name="place_of_delivery"
                           value="<?= esc((string) old('place_of_delivery', $po['place_of_delivery'] ?? '')); ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="date_of_delivery">Date of Delivery</label>
                    <input type="text" class="form-control" id="date_of_delivery" name="date_of_delivery"
                           value="<?= esc((string) old('date_of_delivery', $po['date_of_delivery'] ?? '')); ?>" placeholder="e.g. Within 15 days">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="delivery_term">Delivery Term <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="delivery_term" name="delivery_term"
                           value="<?= esc((string) old('delivery_term', $po['delivery_term'] ?? '')); ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="payment_term">Payment Term <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="payment_term" name="payment_term"
                           value="<?= esc((string) old('payment_term', $po['payment_term'] ?? '')); ?>" required>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header bg-light fw-semibold d-flex justify-content-between align-items-center">
                <span>PO Line Items (Winning Bid Unit Cost &le; PR ABC Unit Cost)</span>
                <span class="small text-muted" x-show="noaInfo.contract_amount > 0">
                    NOA Contract Cap: &#8369;<span x-text="formatMoney(noaInfo.contract_amount)"></span>
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:12%;">Stock/Prop No.</th>
                            <th style="width:8%;">Unit</th>
                            <th>Item Description</th>
                            <th style="width:12%;" class="text-end">Qty</th>
                            <th style="width:15%;" class="text-end">Winning Unit Cost</th>
                            <th style="width:15%;" class="text-end">Total Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="items.length === 0">
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Select a Conformed NOA to load PR line items.</td>
                            </tr>
                        </template>
                        <template x-for="(item, idx) in items" :key="idx">
                            <tr>
                                <td>
                                    <input type="hidden" :name="`items[${idx}][pr_item_id]`" :value="item.pr_item_id">
                                    <input type="hidden" :name="`items[${idx}][stock_property_no]`" :value="item.stock_property_no">
                                    <input type="hidden" :name="`items[${idx}][unit]`" :value="item.unit">
                                    <input type="hidden" :name="`items[${idx}][item_description]`" :value="item.item_description">
                                    <span class="small" x-text="item.stock_property_no || '—'"></span>
                                </td>
                                <td class="small" x-text="item.unit"></td>
                                <td class="small" x-text="item.item_description"></td>
                                <td>
                                    <input type="number" step="0.01" min="0.01" :max="item.max_quantity"
                                           class="form-control form-control-sm text-end"
                                           :name="`items[${idx}][quantity]`"
                                           x-model.number="item.quantity" required>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0.01" :max="item.max_unit_cost"
                                           class="form-control form-control-sm text-end"
                                           :name="`items[${idx}][unit_cost]`"
                                           x-model.number="item.unit_cost" required>
                                    <div class="text-muted" style="font-size:0.7rem;">Max: &#8369;<span x-text="formatMoney(item.max_unit_cost)"></span></div>
                                </td>
                                <td class="text-end fw-semibold">
                                    &#8369;<span x-text="formatMoney((Number(item.quantity) || 0) * (Number(item.unit_cost) || 0))"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="5" class="text-end fw-bold">Total Amount (PhP):</td>
                            <td class="text-end fw-bold text-primary">&#8369;<span x-text="formatMoney(grandTotal())"></span></td>
                        </tr>
                        <tr>
                            <td colspan="6" class="small">
                                <strong>Total Amount in Words:</strong>
                                <span class="text-dark fw-semibold" x-text="amountInWords()"></span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="<?= base_url('procurement/po'); ?>">Cancel</a>
                <button type="submit" class="btn btn-primary" :disabled="items.length === 0">
                    <?= $isEdit ? 'Update Purchase Order' : 'Save Purchase Order'; ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('poForm', () => ({
        noaId: '<?= esc((string) old('noa_id', $po['noa_id'] ?? '')); ?>',
        procurementMode: '<?= esc((string) old('procurement_mode', $po['procurement_mode'] ?? '')); ?>',
        obrNo: '<?= esc((string) old('obr_no', $po['obr_no'] ?? '')); ?>',
        noaInfo: {
            supplier_name: '<?= esc((string) ($po['supplier_name'] ?? '')); ?>',
            contract_amount: 0,
        },
        items: <?= json_encode($existingItems); ?>,
        init() {
            if (this.noaId && this.items.length === 0) {
                this.fetchNoaDetails();
            }
        },
        async fetchNoaDetails() {
            if (!this.noaId) {
                this.items = [];
                return;
            }
            const resp = await fetch('<?= base_url('procurement/po/noa-details'); ?>/' + this.noaId);
            const data = await resp.json();
            if (!data.ok) return;
            this.noaInfo = data.noa;
            if (!this.procurementMode) {
                this.procurementMode = data.noa.procurement_mode || '';
            }
            if (!this.obrNo && data.noa.obr_no) {
                this.obrNo = data.noa.obr_no;
            }
            this.items = data.items || [];
        },
        grandTotal() {
            return this.items.reduce((sum, it) => sum + ((Number(it.quantity) || 0) * (Number(it.unit_cost) || 0)), 0);
        },
        formatMoney(val) {
            return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        amountInWords() {
            const amount = Math.round(Math.max(0, this.grandTotal()) * 100) / 100;
            let pesos = Math.floor(amount);
            let centavos = Math.round((amount - pesos) * 100);
            if (centavos === 100) { pesos++; centavos = 0; }
            const toWords = (n) => {
                if (n === 0) return 'Zero';
                const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
                const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
                const scales = ['', 'Thousand', 'Million', 'Billion'];
                let parts = [], idx = 0;
                while (n > 0) {
                    const chunk = n % 1000;
                    if (chunk > 0) {
                        const w = [];
                        const h = Math.floor(chunk / 100), r = chunk % 100;
                        if (h > 0) w.push(ones[h] + ' Hundred');
                        if (r > 0) {
                            if (r < 20) w.push(ones[r]);
                            else {
                                const t = Math.floor(r / 10), o = r % 10;
                                w.push(o > 0 ? `${tens[t]}-${ones[o]}` : tens[t]);
                            }
                        }
                        if (scales[idx]) w.push(scales[idx]);
                        parts.unshift(w.join(' '));
                    }
                    n = Math.floor(n / 1000);
                    idx++;
                }
                return parts.join(' ');
            };
            const unit = pesos === 1 ? 'Peso' : 'Pesos';
            if (centavos > 0) {
                const cUnit = centavos === 1 ? 'Centavo' : 'Centavos';
                return `${toWords(pesos)} ${unit} and ${toWords(centavos)} ${cUnit} Only`;
            }
            return `${toWords(pesos)} ${unit} Only`;
        }
    }));
});
</script>
<?= $this->endSection(); ?>
