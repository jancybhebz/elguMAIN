<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $headers = ['id'=>'ID','code'=>'Code','title'=>'Survey','version_id'=>'Version','household_id'=>'Household','survey_round'=>'Round','status'=>'Status','enumerator_user_id'=>'Enumerator','submitted_at'=>'Submitted','application_no'=>'Application','program_id'=>'Program','citizen_id'=>'Citizen','requested_amount'=>'Requested','latitude'=>'Latitude','longitude'=>'Longitude','precision_meters'=>'Precision (m)','visibility'=>'Visibility','event_uuid'=>'Event','direction'=>'Flow','source_system'=>'Source','event_type'=>'Type','payload_hash'=>'Payload hash','attempts'=>'Attempts','created_at'=>'Created']; ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Phase 4–7</div>
            <h1 class="app-header__title"><?= esc($config['title']); ?></h1>
        </div>
        <div class="app-header__actions">
            <?php if ($area === 'assistance' && $permissions['assistanceApply']) : ?>
                <a class="btn btn-outline-primary" href="<?= base_url('cims/assistance/mine'); ?>">
                    <i data-feather="file-text" aria-hidden="true"></i><span>My applications</span>
                </a>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/dashboard'); ?>">
                <i data-feather="grid" aria-hidden="true"></i><span>Dashboard</span>
            </a>
        </div>
    </header>

    <?php if ($area === 'surveys') : ?>
        <?php if ($permissions['surveyManage']) : ?>
            <section class="app-card">
                <div class="app-card__header"><h2 class="app-card__title">Create survey and publish version 1</h2></div>
                <div class="app-card__body">
                    <form method="post" action="<?= base_url('cims/surveys'); ?>" class="row g-3">
                        <?= csrf_field(); ?>
                        <div class="col-md-4"><label class="form-label" for="surveyTitle">Survey title</label><input class="form-control" id="surveyTitle" name="title" maxlength="160" required></div>
                        <div class="col-md-8"><label class="form-label" for="surveyDescription">Description</label><input class="form-control" id="surveyDescription" name="description" maxlength="2000"></div>
                        <div class="col-12"><label class="form-label" for="surveyQuestions">Question schema (JSON)</label><textarea class="form-control font-monospace" id="surveyQuestions" name="questions" rows="5" required>[{"key":"water_source","label":"Main drinking water source","type":"select","required":true,"options":["piped","well","other"]}]</textarea><div class="form-text">Question types: text, number, boolean, select. Published versions are immutable.</div></div>
                        <div class="col-md-4"><label class="form-label" for="enumerator">Assign enumerator (optional)</label><select class="form-select" id="enumerator" name="enumerator_user_id"><option value="">Do not assign yet</option><?php foreach (($users ?? []) as $user) : ?><option value="<?= (int) $user['id']; ?>"><?= esc($user['fullname']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label" for="surveyBarangay">Barangay</label><select class="form-select" id="surveyBarangay" name="barangay_id"><option value="">Any barangay</option><?php foreach ($barangays as $b) : ?><option value="<?= (int) $b['id']; ?>"><?= esc($b['name']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label" for="dueAt">Due date</label><input class="form-control" id="dueAt" type="date" name="due_at"></div>
                        <div class="col-12"><button class="btn btn-primary" type="submit"><i data-feather="send" aria-hidden="true"></i><span>Publish survey</span></button></div>
                    </form>
                </div>
            </section>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-6">
                <section class="app-card h-100">
                    <div class="app-card__header"><h2 class="app-card__title">Published surveys</h2></div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead><tr><th>Survey</th><th>Code</th><th>Version</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($surveys as $survey) : ?><tr><td class="fw-semibold"><?= esc($survey['title']); ?></td><td><code><?= esc($survey['code']); ?></code></td><td><?= (int) $survey['version_id']; ?></td><td><span class="badge text-bg-light border"><?= esc($survey['status']); ?></span></td></tr><?php endforeach; ?>
                                <?php if (! $surveys) : ?><tr><td colspan="4" class="text-secondary">No surveys published.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <div class="col-lg-6">
                <section class="app-card h-100">
                    <div class="app-card__header"><h2 class="app-card__title">My assignments</h2></div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead><tr><th>Assignment ID</th><th>Survey</th><th>Barangay</th><th>Due</th></tr></thead>
                            <tbody>
                                <?php foreach ($assignments as $assignment) : ?><tr><td><?= (int) $assignment['id']; ?></td><td class="fw-semibold"><?= esc($assignment['title']); ?></td><td><?= esc((string) ($assignment['barangay_id'] ?? 'Any')); ?></td><td><?= esc((string) ($assignment['due_at'] ?? '—')); ?></td></tr><?php endforeach; ?>
                                <?php if (! $assignments) : ?><tr><td colspan="4" class="text-secondary">No assignments for your account.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <?php if ($permissions['surveyCollect']) : ?>
            <section class="app-card">
                <div class="app-card__header"><h2 class="app-card__title">Submit assigned response</h2></div>
                <div class="app-card__body">
                    <form method="post" action="<?= base_url('cims/surveys/responses'); ?>" class="row g-3">
                        <?= csrf_field(); ?>
                        <div class="col-md-4"><label class="form-label" for="assignment">Assignment ID</label><input class="form-control" type="number" min="1" id="assignment" name="assignment_id" required></div>
                        <div class="col-md-4"><label class="form-label" for="responseHousehold">Household</label><select class="form-select" id="responseHousehold" name="household_id"><option value="">Select later</option><?php foreach ($households as $h) : ?><option value="<?= (int) $h['id']; ?>"><?= esc($h['household_no']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label" for="surveyRound">Survey round</label><input class="form-control" id="surveyRound" name="survey_round" value="Initial" maxlength="50"></div>
                        <div class="col-12"><label class="form-label" for="surveyAnswers">Answers (JSON keyed by question key)</label><textarea class="form-control font-monospace" id="surveyAnswers" name="answers_json" rows="3" required>{"water_source":"piped"}</textarea></div>
                        <div class="col-12"><button class="btn btn-outline-primary" type="submit"><i data-feather="upload" aria-hidden="true"></i><span>Submit for review</span></button></div>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    <?php elseif ($area === 'assistance') : ?>
        <section class="app-card">
            <div class="app-card__header"><h2 class="app-card__title">Programs</h2></div>
            <?php if ($permissions['assistanceManage']) : ?>
                <div class="app-card__body border-bottom">
                    <form method="post" action="<?= base_url('cims/assistance/programs'); ?>" class="row g-3">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="action" value="program">
                        <div class="col-md-3"><label class="form-label">Program code</label><input class="form-control" name="program_code" maxlength="50" required></div>
                        <div class="col-md-3"><label class="form-label">Program name</label><input class="form-control" name="name" maxlength="160" required></div>
                        <div class="col-md-3"><label class="form-label">Managing office</label><input class="form-control" name="managing_office" maxlength="160" required></div>
                        <div class="col-md-3"><label class="form-label">Fund source</label><input class="form-control" name="fund_source" maxlength="160"></div>
                        <div class="col-12"><button class="btn btn-outline-primary" type="submit"><i data-feather="plus" aria-hidden="true"></i><span>Add program</span></button></div>
                    </form>
                </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead><tr><th>Code</th><th>Program</th><th>Office</th><th>Status</th></tr></thead>
                    <tbody><?php foreach ($programs as $program) : ?><tr><td><code><?= esc($program['program_code']); ?></code></td><td class="fw-semibold"><?= esc($program['name']); ?></td><td><?= esc($program['managing_office']); ?></td><td><span class="badge text-bg-light border"><?= esc($program['status']); ?></span></td></tr><?php endforeach; ?></tbody>
                </table>
            </div>
        </section>

        <?php if ($permissions['assistanceApply']) : ?>
            <section class="app-card">
                <div class="app-card__header"><h2 class="app-card__title">Submit application</h2></div>
                <div class="app-card__body">
                    <form method="post" action="<?= base_url('cims/assistance/applications'); ?>" class="row g-3">
                        <?= csrf_field(); ?>
                        <div class="col-md-3"><label class="form-label">Program</label><select class="form-select" name="program_id" required><option value="">Select</option><?php foreach ($programs as $program) : ?><option value="<?= (int) $program['id']; ?>"><?= esc($program['name']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-3"><label class="form-label">Citizen</label><select class="form-select" name="citizen_id" required><option value="">Select</option><?php foreach ($citizens as $c) : ?><option value="<?= (int) $c['id']; ?>"><?= esc($c['citizen_no'] . ' · ' . $c['last_name'] . ', ' . $c['first_name']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-3"><label class="form-label">Household</label><select class="form-select" name="household_id"><option value="">None</option><?php foreach ($households as $h) : ?><option value="<?= (int) $h['id']; ?>"><?= esc($h['household_no']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-3"><label class="form-label">Requested amount (PHP)</label><input class="form-control" type="number" min="0.01" step="0.01" name="requested_amount"></div>
                        <div class="col-12"><label class="form-label">Purpose</label><input class="form-control" name="purpose" maxlength="500" required></div>
                        <div class="col-12"><button class="btn btn-primary" type="submit"><i data-feather="send" aria-hidden="true"></i><span>Submit application</span></button></div>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    <?php elseif ($area === 'mapping') : ?>
        <?php if ($permissions['gisManage']) : ?>
            <section class="app-card">
                <div class="app-card__header">
                    <div>
                        <h2 class="app-card__title">Record restricted household location</h2>
                        <p class="app-card__subtitle">Coordinates are visible only to staff with mapping permission.</p>
                    </div>
                </div>
                <div class="app-card__body">
                    <form method="post" action="<?= base_url('cims/mapping'); ?>" class="row g-3">
                        <?= csrf_field(); ?>
                        <div class="col-md-4"><label class="form-label">Household</label><select class="form-select" name="household_id" required><option value="">Select</option><?php foreach ($households as $h) : ?><option value="<?= (int) $h['id']; ?>"><?= esc($h['household_no']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-3"><label class="form-label">Latitude</label><input class="form-control" type="number" step="0.0000001" min="-90" max="90" name="latitude" required></div>
                        <div class="col-md-3"><label class="form-label">Longitude</label><input class="form-control" type="number" step="0.0000001" min="-180" max="180" name="longitude" required></div>
                        <div class="col-md-2"><label class="form-label">Accuracy (m)</label><input class="form-control" type="number" min="1" name="precision_meters" value="100"></div>
                        <div class="col-12"><button class="btn btn-primary" type="submit"><i data-feather="map-pin" aria-hidden="true"></i><span>Save location</span></button></div>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    <?php else : ?>
        <section class="app-card">
            <div class="app-card__header"><h2 class="app-card__title">Queue an integration event</h2></div>
            <div class="app-card__body">
                <form method="post" action="<?= base_url('cims/integrations'); ?>" class="row g-3">
                    <?= csrf_field(); ?>
                    <div class="col-md-4"><label class="form-label">Direction</label><select class="form-select" name="direction"><option value="outbox">Outbox</option><option value="inbox">Inbox</option></select></div>
                    <div class="col-md-4"><label class="form-label">Source system</label><input class="form-control" name="source_system" maxlength="80" required></div>
                    <div class="col-md-4"><label class="form-label">Event type</label><input class="form-control" name="event_type" maxlength="100" required></div>
                    <div class="col-12"><label class="form-label">JSON payload</label><textarea class="form-control font-monospace" name="payload_json" rows="4" required>{}</textarea></div>
                    <div class="col-12"><button class="btn btn-primary" type="submit"><i data-feather="send" aria-hidden="true"></i><span>Queue event</span></button></div>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Recent records</h2></div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <?php foreach ($config['columns'] as $col) : ?><th><?= esc($headers[$col] ?? ucwords(str_replace('_', ' ', $col))); ?></th><?php endforeach; ?>
                        <?php if ($area === 'assistance' || $area === 'surveys' || $area === 'integrations') : ?><th class="text-end actions-column">Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row) : ?>
                        <tr>
                            <?php foreach ($config['columns'] as $col) : ?><td><?= esc((string) ($row[$col] ?? '')); ?></td><?php endforeach; ?>
                            <?php if ($area === 'surveys' || $area === 'assistance' || $area === 'integrations') : ?>
                                <td class="text-end">
                                    <?php if ($area === 'surveys' && $row['status'] === 'submitted') : ?>
                                        <form method="post" action="<?= base_url('cims/surveys/responses/' . $row['id'] . '/approve'); ?>"><?= csrf_field(); ?><button class="btn btn-sm btn-outline-success" type="submit"><i data-feather="check" aria-hidden="true"></i><span>Approve</span></button></form>
                                    <?php elseif ($area === 'assistance' && $row['status'] === 'submitted') : ?>
                                        <form method="post" action="<?= base_url('cims/assistance/' . $row['id'] . '/review'); ?>" class="app-table-actions"><?= csrf_field(); ?><select class="form-select form-select-sm w-auto" name="outcome"><option value="eligible">Eligible</option><option value="ineligible">Ineligible</option></select><button class="btn btn-sm btn-outline-primary" type="submit">Review</button></form>
                                    <?php elseif ($area === 'assistance' && $row['status'] === 'eligible') : ?>
                                        <form method="post" action="<?= base_url('cims/assistance/' . $row['id'] . '/approve'); ?>" class="app-table-actions"><?= csrf_field(); ?><input class="form-control form-control-sm" name="approved_amount" type="number" min="0.01" step="0.01" placeholder="Approved PHP" required style="max-width:130px"><button class="btn btn-sm btn-outline-primary" type="submit"><i data-feather="check" aria-hidden="true"></i><span>Approve</span></button></form>
                                    <?php elseif ($area === 'assistance' && $row['status'] === 'approved') : ?>
                                        <form method="post" action="<?= base_url('cims/assistance/' . $row['id'] . '/release'); ?>" class="app-table-actions"><?= csrf_field(); ?><input class="form-control form-control-sm" name="amount" type="number" min="0.01" step="0.01" placeholder="Release PHP" required style="max-width:110px"><input class="form-control form-control-sm" name="release_ref" placeholder="Reference" required style="max-width:110px"><input class="form-control form-control-sm" name="received_by" placeholder="Received by" required style="max-width:120px"><button class="btn btn-sm btn-outline-primary" type="submit">Record</button></form>
                                    <?php elseif ($area === 'integrations' && $row['status'] === 'failed') : ?>
                                        <form method="post" action="<?= base_url('cims/integrations/' . $row['id'] . '/retry'); ?>"><?= csrf_field(); ?><button class="btn btn-sm btn-outline-primary" type="submit"><i data-feather="refresh-cw" aria-hidden="true"></i><span>Retry</span></button></form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (! $rows) : ?><tr><td colspan="<?= count($config['columns']) + 1; ?>" class="text-secondary">No records yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
