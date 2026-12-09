<?= $this->extend('layouts/main'); ?><?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 mb-0">FORM-51 receipt</h1><div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="<?= base_url('treasury/cashier'); ?>">Back to cashier</a><button class="btn btn-primary" type="button" onclick="window.print()" aria-label="Print receipt">Print</button></div></div>
<article class="border p-4" style="max-width:760px"><?= $renderedTemplate['html']; ?><div class="row mt-5"><div class="col-6"><div class="border-top pt-2">Payer signature</div></div><div class="col-6"><div class="border-top pt-2">Cashier signature</div></div></div></article>
<style <?= csp_style_nonce() ?>><?= $renderedTemplate['css']; ?></style>
<style <?= csp_style_nonce() ?>>@media print{.admin-sidebar,.admin-topbar,.admin-footer,.btn,.page-heading{display:none!important}main,.content-wrapper{margin:0!important;padding:0!important}article{border:0!important;max-width:none!important}}</style>
<?= $this->endSection(); ?>
