<?php if (empty($embeddedModal)) { $this->extend('layouts/main'); $this->section('content'); } ?>
<div class="modal fade app-form-modal" id="cimsHouseholdFormModal" tabindex="-1" aria-labelledby="cimsHouseholdFormTitle" aria-hidden="true" <?= empty($embeddedModal) || old('reference_label') !== null ? 'data-open-on-load="true"' : ''; ?>>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">CIMS · Households</div>
                    <h1 class="modal-title fs-5" id="cimsHouseholdFormTitle">Register household</h1>
                </div>
                <?php if (! empty($embeddedModal)) : ?>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                <?php else : ?>
                    <a class="btn-close" href="<?= base_url('cims/households'); ?>" aria-label="Close"></a>
                <?php endif; ?>
            </div>
            <form id="cimsHouseholdForm" method="post" action="<?= base_url('cims/households'); ?>">
                <?= csrf_field(); ?>
                <?php if (! empty($embeddedModal)) : ?><input type="hidden" name="return_to" value="households"><?php endif; ?>
                <div class="modal-body">
                    <section class="app-modal-section">
                        <h2 class="app-modal-section__title">Household</h2>
                        <div class="row g-3">
                            <div class="col-12 col-md-6"><label class="form-label" for="reference_label">Household name or reference *</label><input class="form-control" id="reference_label" name="reference_label" maxlength="160" value="<?= esc(old('reference_label'), 'attr'); ?>" required></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="head_citizen_id">Household head</label><select class="form-select" id="head_citizen_id" name="head_citizen_id"><option value="">Select later</option><?php foreach ($citizens as $citizen) : ?><option value="<?= esc($citizen['id'], 'attr'); ?>"><?= esc($citizen['cid'] . ' · ' . trim($citizen['first_name'] . ' ' . $citizen['last_name'])); ?></option><?php endforeach; ?></select></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="household_type">Household type</label><input class="form-control" id="household_type" name="household_type" maxlength="60"></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="housing_tenure">Housing tenure</label><input class="form-control" id="housing_tenure" name="housing_tenure" maxlength="60"></div>
                        </div>
                    </section>
                    <section class="app-modal-section">
                        <h2 class="app-modal-section__title">Dwelling address</h2>
                        <div class="row g-3">
                            <div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="barangay_id">Barangay</label><select class="form-select" id="barangay_id" name="barangay_id" required><option value="">Select barangay</option><?php foreach ($barangays as $barangay) : ?><option value="<?= esc($barangay['id'], 'attr'); ?>"><?= esc($barangay['name']); ?></option><?php endforeach; ?></select></div>
                            <?php foreach (['purok'=>'Purok / sitio','street'=>'Street','house_no'=>'House / building number','building'=>'Building','landmark'=>'Subdivision / landmark','postal_code'=>'Postal code'] as $field=>$label) : ?><div class="col-12 col-md-6 col-xl-4"><label class="form-label" for="<?= esc($field, 'attr'); ?>"><?= esc($label); ?></label><input class="form-control" id="<?= esc($field, 'attr'); ?>" name="<?= esc($field, 'attr'); ?>" maxlength="180"></div><?php endforeach; ?>
                            <input type="hidden" name="municipality" value="Paete"><input type="hidden" name="province" value="Laguna">
                        </div>
                    </section>
                </div>
                <div class="modal-footer">
                    <?php if (! empty($embeddedModal)) : ?>
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <?php else : ?>
                        <a class="btn btn-outline-secondary" href="<?= base_url('cims/households'); ?>">Cancel</a>
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="save" aria-hidden="true"></i><span>Save household</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php if (empty($embeddedModal)) { $this->endSection(); } ?>
