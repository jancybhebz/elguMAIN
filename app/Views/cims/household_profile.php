<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Household profile</div>
            <h1 class="app-header__title"><?= esc($household['reference_label'] ?: $household['household_no']); ?></h1>
            <p class="app-header__subtitle"><?= esc($household['household_no']); ?> · <?= esc($household['barangay'] ?: 'Barangay unassigned'); ?> · <?= number_format((int) $household['member_count']); ?> active members</p>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/households'); ?>">
                <i data-feather="arrow-left" aria-hidden="true"></i><span>Back to households</span>
            </a>
            <?php if ($canManage) : ?>
                <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#editHouseholdModal">
                    <i data-feather="edit-2" aria-hidden="true"></i><span>Edit details</span>
                </button>
                <form method="post" action="<?= base_url('cims/households/' . $household['id'] . '/archive'); ?>" data-confirm="Archive this household record and close active memberships?">
                    <?= csrf_field(); ?>
                    <button class="btn btn-outline-danger" type="submit">
                        <i data-feather="archive" aria-hidden="true"></i><span>Archive</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <section class="app-card mb-4">
                <div class="app-card__header">
                    <h2 class="app-card__title">Members</h2>
                    <span class="badge text-bg-light border"><?= esc(ucfirst($household['verification_status'])); ?></span>
                </div>
                <?php if ($household['members'] === []) : ?>
                    <div class="app-card__body"><p class="text-secondary mb-0">No household members recorded.</p></div>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Citizen</th>
                                    <th>Relationship</th>
                                    <th>Joined</th>
                                    <th>Left</th>
                                    <th>Membership</th>
                                    <?php if ($canManage) : ?><th class="text-end actions-column">Action</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($household['members'] as $member) : ?>
                                    <tr>
                                        <td><a href="<?= base_url('cims/citizens/' . $member['citizen_id']); ?>"><?= esc($member['cid'] . ' · ' . trim(implode(' ', array_filter([$member['first_name'], $member['middle_name'], $member['last_name'], $member['suffix']])))); ?></a></td>
                                        <td><?= esc($member['relationship_type']); ?></td>
                                        <td><?= esc($member['joined_at']); ?></td>
                                        <td><?= esc($member['left_at'] ?: '—'); ?></td>
                                        <td><span class="badge <?= $member['left_at'] ? 'text-bg-secondary' : 'text-bg-success'; ?>"><?= $member['left_at'] ? 'Historical' : 'Active'; ?></span></td>
                                        <?php if ($canManage) : ?>
                                            <td class="text-end">
                                                <?php if (! $member['left_at']) : ?>
                                                    <form method="post" action="<?= base_url('cims/households/' . $household['id'] . '/members/' . $member['citizen_id'] . '/remove'); ?>" data-confirm="End this household membership?">
                                                        <?= csrf_field(); ?>
                                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                                            <i data-feather="user-minus" aria-hidden="true"></i><span>Remove</span>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($canManage) : ?>
                <section class="app-card">
                    <div class="app-card__header"><h2 class="app-card__title">Add member</h2></div>
                    <div class="app-card__body">
                        <form method="post" action="<?= base_url('cims/households/' . $household['id'] . '/members'); ?>" class="row g-2 align-items-end">
                            <?= csrf_field(); ?>
                            <div class="col-12 col-md-7"><label class="form-label" for="new_citizen_id">Citizen</label><select class="form-select" id="new_citizen_id" name="citizen_id" required><option value="">Select citizen</option><?php foreach ($citizens as $citizen) : ?><option value="<?= esc($citizen['id'], 'attr'); ?>"><?= esc($citizen['cid'] . ' · ' . trim($citizen['first_name'] . ' ' . $citizen['last_name'])); ?></option><?php endforeach; ?></select></div>
                            <div class="col-12 col-md-3"><label class="form-label" for="relationship_type">Relationship</label><select class="form-select" id="relationship_type" name="relationship_type"><?php foreach (['member','spouse','child','parent','guardian','dependent'] as $rel) : ?><option value="<?= esc($rel, 'attr'); ?>"><?= esc(ucfirst($rel)); ?></option><?php endforeach; ?></select></div>
                            <div class="col-12 col-md-2"><button class="btn btn-primary w-100" type="submit"><i data-feather="user-plus" aria-hidden="true"></i><span>Add</span></button></div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <div class="col-12 col-xl-4">
            <?php if ($canTransfer) : ?>
                <section class="app-card mb-4">
                    <div class="app-card__header"><h2 class="app-card__title">Transfer member here</h2></div>
                    <div class="app-card__body">
                        <form method="post" action="<?= base_url('cims/households/' . $household['id'] . '/transfer'); ?>" class="d-grid gap-2">
                            <?= csrf_field(); ?>
                            <label class="form-label" for="transfer_citizen_id">Citizen</label><select class="form-select" id="transfer_citizen_id" name="citizen_id" required><option value="">Select citizen</option><?php foreach ($citizens as $citizen) : ?><option value="<?= esc($citizen['id'], 'attr'); ?>"><?= esc($citizen['cid'] . ' · ' . trim($citizen['first_name'] . ' ' . $citizen['last_name'])); ?></option><?php endforeach; ?></select>
                            <label class="form-label" for="transfer_relationship">Relationship</label><select class="form-select" id="transfer_relationship" name="relationship_type"><?php foreach (['member','spouse','child','parent','guardian','dependent'] as $rel) : ?><option value="<?= esc($rel, 'attr'); ?>"><?= esc(ucfirst($rel)); ?></option><?php endforeach; ?></select>
                            <button class="btn btn-outline-primary mt-2" type="submit"><i data-feather="repeat" aria-hidden="true"></i><span>Transfer member</span></button>
                        </form>
                    </div>
                </section>

                <section class="app-card mb-4">
                    <div class="app-card__header"><h2 class="app-card__title">Change household head</h2></div>
                    <div class="app-card__body">
                        <form method="post" action="<?= base_url('cims/households/' . $household['id'] . '/head'); ?>" class="d-grid gap-2">
                            <?= csrf_field(); ?>
                            <label class="form-label" for="head_id">Active household member</label><select class="form-select" id="head_id" name="citizen_id" required><option value="">Select member</option><?php foreach ($household['members'] as $member) : if (! $member['left_at']) : ?><option value="<?= esc($member['citizen_id'], 'attr'); ?>" <?= (int) $household['head_citizen_id'] === (int) $member['citizen_id'] ? 'selected' : ''; ?>><?= esc($member['cid'] . ' · ' . trim($member['first_name'] . ' ' . $member['last_name'])); ?></option><?php endif; endforeach; ?></select>
                            <button class="btn btn-outline-primary mt-2" type="submit"><i data-feather="award" aria-hidden="true"></i><span>Set household head</span></button>
                        </form>
                    </div>
                </section>
            <?php endif; ?>

            <section class="app-card">
                <div class="app-card__header"><h2 class="app-card__title">Household history</h2></div>
                <div class="app-card__body">
                    <?php if ($household['history'] === []) : ?>
                        <p class="text-secondary mb-0">No household history recorded.</p>
                    <?php else : ?>
                        <ul class="list-unstyled mb-0"><?php foreach ($household['history'] as $event) : ?><li class="border-bottom py-2"><span class="d-block"><?= esc(str_replace('.', ' · ', $event['event_type'])); ?></span><small class="text-secondary"><?= esc($event['event_at']); ?></small></li><?php endforeach; ?></ul>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</div>

<?php if ($canManage) : ?>
<div class="modal fade app-form-modal" id="editHouseholdModal" tabindex="-1" aria-labelledby="editHouseholdTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div><div class="app-eyebrow">CIMS · Households</div><h2 class="modal-title fs-5" id="editHouseholdTitle">Edit household details</h2></div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= base_url('cims/households/' . $household['id']); ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="version" value="<?= esc($household['version'], 'attr'); ?>">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6"><label class="form-label" for="hh-barangay_id">Barangay</label><select class="form-select" id="hh-barangay_id" name="barangay_id" required><option value="">Select barangay</option><?php foreach ($barangays as $barangay) : ?><option value="<?= esc($barangay['id'], 'attr'); ?>" <?= (string) ($household['barangay_id'] ?? '') === (string) $barangay['id'] ? 'selected' : ''; ?>><?= esc($barangay['name']); ?></option><?php endforeach; ?></select></div>
                        <?php foreach (['reference_label'=>'Household label','household_type'=>'Household type','housing_tenure'=>'Housing tenure','structure_type'=>'Structure type','water_source'=>'Water source','electricity_access'=>'Electricity access','sanitation_facility'=>'Sanitation facility','internet_access'=>'Internet access','cooking_fuel'=>'Cooking fuel','income_bracket'=>'Income bracket','livelihood'=>'Livelihood','purok'=>'Purok / sitio','street'=>'Street','house_no'=>'House / building number','building'=>'Building','landmark'=>'Subdivision / landmark','postal_code'=>'Postal code'] as $field=>$label) : ?><div class="col-12 col-md-6"><label class="form-label" for="hh-<?= esc($field, 'attr'); ?>"><?= esc($label); ?></label><input class="form-control" id="hh-<?= esc($field, 'attr'); ?>" name="<?= esc($field, 'attr'); ?>" value="<?= esc($household[$field] ?? '', 'attr'); ?>" maxlength="180"></div><?php endforeach; ?>
                        <input type="hidden" name="municipality" value="Paete"><input type="hidden" name="province" value="Laguna">
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Save household details</span></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection(); ?>
