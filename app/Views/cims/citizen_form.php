<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $c = $citizen ?? []; $value = static fn ($key, $default = '') => old($key, $c[$key] ?? $default); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3"><div><div class="text-uppercase small text-secondary">CIMS · Citizens</div><h1 class="h3 mb-0"><?= esc($title); ?></h1></div><a class="btn btn-outline-secondary" href="<?= base_url('cims/citizens'); ?>">Back to registry</a></div>
    <?php if ($citizen !== null) : ?><p class="text-secondary">Citizen ID: <strong><?= esc($citizen['cid']); ?></strong></p><?php endif; ?>
    <form method="post" action="<?= esc($action, 'attr'); ?>" class="needs-validation" novalidate>
        <?= csrf_field(); ?>
        <?php if ($citizen !== null) : ?><input type="hidden" name="version" value="<?= esc($citizen['version'], 'attr'); ?>"><?php endif; ?>
        <section class="border-top py-3"><h2 class="h5 mb-3">Personal information</h2><div class="row g-3">
            <?php foreach (['first_name'=>'First name','middle_name'=>'Middle name','last_name'=>'Last name','suffix'=>'Suffix','preferred_name'=>'Preferred name'] as $field => $label) : ?>
                <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="<?= esc($field, 'attr'); ?>"><?= esc($label); ?><?= in_array($field, ['first_name','last_name'], true) ? ' *' : ''; ?></label><input class="form-control" id="<?= esc($field, 'attr'); ?>" name="<?= esc($field, 'attr'); ?>" value="<?= esc($value($field), 'attr'); ?>" maxlength="100" <?= in_array($field, ['first_name','last_name'], true) ? 'required' : ''; ?>></div>
            <?php endforeach; ?>
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="birth_date">Birth date</label><input class="form-control" type="date" id="birth_date" name="birth_date" value="<?= esc($value('birth_date'), 'attr'); ?>" max="<?= date('Y-m-d'); ?>"></div>
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="birth_place">Birthplace</label><input class="form-control" id="birth_place" name="birth_place" value="<?= esc($value('birth_place'), 'attr'); ?>" maxlength="180"></div>
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="sex">Sex</label><select class="form-select" id="sex" name="sex"><option value="">Select</option><?php foreach (['Female','Male','Prefer not to say'] as $option) : ?><option <?= $value('sex') === $option ? 'selected' : ''; ?>><?= esc($option); ?></option><?php endforeach; ?></select></div>
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="civil_status">Civil status</label><select class="form-select" id="civil_status" name="civil_status"><option value="">Select</option><?php foreach (['Single','Married','Widowed','Separated'] as $option) : ?><option <?= $value('civil_status') === $option ? 'selected' : ''; ?>><?= esc($option); ?></option><?php endforeach; ?></select></div>
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="nationality">Nationality</label><input class="form-control" id="nationality" name="nationality" value="<?= esc($value('nationality', 'Filipino'), 'attr'); ?>" maxlength="80"></div>
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="residency_status">Residency status</label><select class="form-select" id="residency_status" name="residency_status"><?php foreach (['permanent'=>'Permanent','temporary'=>'Temporary','non_resident'=>'Non-resident'] as $key=>$label) : ?><option value="<?= esc($key, 'attr'); ?>" <?= $value('residency_status', 'permanent') === $key ? 'selected' : ''; ?>><?= esc($label); ?></option><?php endforeach; ?></select></div>
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="occupation">Occupation</label><input class="form-control" id="occupation" name="occupation" value="<?= esc($value('occupation'), 'attr'); ?>" maxlength="120"></div>
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="educational_attainment">Educational attainment</label><input class="form-control" id="educational_attainment" name="educational_attainment" value="<?= esc($value('educational_attainment'), 'attr'); ?>" maxlength="120"></div>
        </div></section>
        <section class="border-top py-3"><h2 class="h5 mb-3">Contact</h2><div class="row g-3">
            <div class="col-12 col-md-4"><label class="form-label" for="contact_type">Contact type</label><select class="form-select" id="contact_type" name="contact_type"><option value="phone">Phone</option><option value="email">Email</option></select></div>
            <div class="col-12 col-md-8"><label class="form-label" for="contact_value">Phone or email</label><input class="form-control" id="contact_value" name="contact_value" value="<?= esc(old('contact_value'), 'attr'); ?>" maxlength="255" autocomplete="off"></div>
        </div></section>
        <section class="border-top py-3"><h2 class="h5 mb-3">Current address</h2><div class="row g-3">
            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="barangay_id">Barangay</label><select class="form-select" id="barangay_id" name="barangay_id" required><option value="">Select barangay</option><?php foreach ($barangays as $barangay) : ?><option value="<?= esc($barangay['id'], 'attr'); ?>" <?= (string) $value('barangay_id', $c['barangay_id'] ?? '') === (string) $barangay['id'] ? 'selected' : ''; ?>><?= esc($barangay['name']); ?></option><?php endforeach; ?></select></div>
            <?php foreach (['purok'=>'Purok / sitio','street'=>'Street','house_no'=>'House / building number','building'=>'Building','landmark'=>'Subdivision / landmark','postal_code'=>'Postal code'] as $field=>$label) : ?><div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="<?= esc($field, 'attr'); ?>"><?= esc($label); ?></label><input class="form-control" id="<?= esc($field, 'attr'); ?>" name="<?= esc($field, 'attr'); ?>" value="<?= esc($value($field), 'attr'); ?>" maxlength="180"></div><?php endforeach; ?>
            <input type="hidden" name="municipality" value="Paete"><input type="hidden" name="province" value="Laguna">
        </div></section>
        <div class="d-flex justify-content-end gap-2 border-top pt-3"><a class="btn btn-outline-secondary" href="<?= base_url('cims/citizens'); ?>">Cancel</a><button class="btn btn-primary" type="submit">Save citizen</button></div>
    </form>
</div>
<?= $this->endSection(); ?>
