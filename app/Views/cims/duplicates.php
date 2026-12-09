<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Data Quality</div>
            <h1 class="app-header__title">Identity duplicate review</h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/merges'); ?>">
                <i data-feather="git-merge" aria-hidden="true"></i><span>View merge approvals</span>
            </a>
        </div>
    </header>

    <section class="app-card">
        <div class="app-card__header">
            <div>
                <h2 class="app-card__title">Run candidate matching</h2>
                <p class="app-card__subtitle">Candidate scores prioritize manual review; records are never merged automatically.</p>
            </div>
        </div>
        <div class="app-card__body">
            <form method="post" class="row g-2 align-items-end" action="<?= base_url('cims/duplicates/scan'); ?>">
                <?= csrf_field(); ?>
                <div class="col-12 col-md-5">
                    <label class="form-label" for="citizen_id">Citizen</label>
                    <select class="form-select" id="citizen_id" name="citizen_id" required>
                        <?php foreach ($citizens as $citizen) : ?>
                            <option value="<?= esc($citizen['id'], 'attr'); ?>"><?= esc($citizen['cid'] . ' · ' . $citizen['last_name'] . ', ' . $citizen['first_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-primary" type="submit">
                        <i data-feather="search" aria-hidden="true"></i><span>Scan selected record</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Open cases</h2></div>
        <?php if ($cases === []) : ?>
            <div class="app-empty">No open duplicate cases.</div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><th>Citizen A</th><th>Citizen B</th><th>Score</th><th>Signals</th><th class="text-end actions-column">Review</th></tr></thead>
                    <tbody>
                        <?php foreach ($cases as $case) : ?>
                            <tr>
                                <td><?= esc($case['first_cid'] . ' · ' . $case['first_last_name'] . ', ' . $case['first_name']); ?></td>
                                <td><?= esc($case['candidate_cid'] . ' · ' . $case['candidate_last_name'] . ', ' . $case['candidate_first_name']); ?></td>
                                <td><span class="badge text-bg-warning"><?= esc(number_format((float) $case['score'], 0)); ?>%</span></td>
                                <td><?= esc(implode(', ', json_decode($case['reasons_json'], true) ?: [])); ?></td>
                                <td class="text-end">
                                    <form method="post" action="<?= base_url('cims/duplicates/' . $case['id'] . '/review'); ?>" class="app-table-actions">
                                        <?= csrf_field(); ?>
                                        <input name="note" class="form-control form-control-sm" maxlength="500" placeholder="Review evidence" required style="max-width:170px">
                                        <button name="decision" value="confirmed_duplicate" class="btn btn-sm btn-outline-primary" type="submit">
                                            <i data-feather="check" aria-hidden="true"></i><span>Confirm duplicate</span>
                                        </button>
                                        <button name="decision" value="not_duplicate" class="btn btn-sm btn-outline-secondary" type="submit">
                                            <i data-feather="x" aria-hidden="true"></i><span>Not a duplicate</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Confirmed duplicate pairs</h2></div>
        <?php if ($confirmed === []) : ?>
            <div class="app-empty">No confirmed duplicate cases.</div>
        <?php else : ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><th>Source candidate</th><th>Potential surviving record</th><th>Review</th><th class="text-end actions-column">Merge request</th></tr></thead>
                    <tbody>
                        <?php foreach ($confirmed as $case) : ?>
                            <tr>
                                <td><?= esc($case['first_cid'] . ' · ' . $case['first_last_name'] . ', ' . $case['first_name']); ?></td>
                                <td><?= esc($case['candidate_cid'] . ' · ' . $case['candidate_last_name'] . ', ' . $case['candidate_first_name']); ?></td>
                                <td><?= esc($case['review_note']); ?></td>
                                <td class="text-end">
                                    <form method="post" action="<?= base_url('cims/merges'); ?>" class="d-inline-flex flex-wrap justify-content-end align-items-end gap-2">
                                        <?= csrf_field(); ?>
                                        <input type="hidden" name="case_id" value="<?= esc($case['id'], 'attr'); ?>">
                                        <label class="form-label small mb-0 text-start">Record to merge
                                            <select class="form-select form-select-sm" name="source_id">
                                                <option value="<?= esc($case['citizen_id'], 'attr'); ?>"><?= esc($case['first_cid']); ?></option>
                                                <option value="<?= esc($case['candidate_citizen_id'], 'attr'); ?>"><?= esc($case['candidate_cid']); ?></option>
                                            </select>
                                        </label>
                                        <label class="form-label small mb-0 text-start">Surviving record
                                            <select class="form-select form-select-sm" name="survivor_id">
                                                <option value="<?= esc($case['candidate_citizen_id'], 'attr'); ?>"><?= esc($case['candidate_cid']); ?></option>
                                                <option value="<?= esc($case['citizen_id'], 'attr'); ?>"><?= esc($case['first_cid']); ?></option>
                                            </select>
                                        </label>
                                        <input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Reason for proposed survivor" required style="max-width:180px">
                                        <button class="btn btn-sm btn-primary" type="submit">
                                            <i data-feather="git-merge" aria-hidden="true"></i><span>Request merge approval</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection(); ?>
