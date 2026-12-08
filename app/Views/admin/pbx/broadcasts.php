<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">TTS Broadcast Campaigns</h1>
        <p class="text-muted small mb-0">Automated municipal voice announcements with trunk concurrency pacing and Paete barangay reporting.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-light text-dark border px-3 py-2">
            Active Trunk Channels: <strong><?= (int) $activeChannels; ?> / <?= (int) $maxChannels; ?></strong>
        </span>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#pbxBroadcastModal">New Broadcast Campaign</button>
    </div>
</div>

<?php if (! $masterEnabled) : ?>
    <div class="alert alert-warning small">FreePBX integration is currently disabled (<code>master_enabled = 0</code>). Outbound dialing workers will remain paused until enabled in <a href="<?= base_url('system-preferences#freepbx-integration'); ?>">System Preferences</a>.</div>
<?php endif; ?>

<div class="card border">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle data-table" id="pbxBroadcastsTable" width="100%">
                <thead>
                    <tr>
                        <th>Campaign</th>
                        <th>Office</th>
                        <th>Progress</th>
                        <th>Answered / Failed</th>
                        <th>Status</th>
                        <th>Reports</th>
                        <th class="actions-column">Controls</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($campaigns as $c) : ?>
                        <?php
                        $total = max(1, (int) $c['total_recipients']);
                        $pct = (int) min(100, round(((int) $c['completed_count'] / $total) * 100));
                        $st = (string) $c['status'];
                        $stBadge = match ($st) {
                            'running'   => 'success',
                            'completed' => 'primary',
                            'paused'    => 'warning text-dark',
                            'cancelled' => 'danger',
                            default     => 'secondary',
                        };
                        ?>
                        <tr>
                            <td>
                                <strong><?= esc($c['title']); ?></strong>
                                <div class="small text-muted"><code><?= esc($c['campaign_code']); ?></code></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= esc($c['office_code']); ?></span></td>
                            <td style="min-width:160px;">
                                <div class="progress" style="height:14px;">
                                    <div class="progress-bar" role="progressbar" style="width:<?= $pct; ?>%;" aria-valuenow="<?= $pct; ?>" aria-valuemin="0" aria-valuemax="100"><?= $pct; ?>%</div>
                                </div>
                                <div class="small text-muted"><?= (int) $c['completed_count']; ?> / <?= (int) $c['total_recipients']; ?> processed</div>
                            </td>
                            <td class="small">
                                <span class="text-success fw-semibold"><?= (int) $c['answered_count']; ?> answered</span> &middot;
                                <span class="text-danger"><?= (int) $c['failed_count']; ?> failed</span>
                            </td>
                            <td><span class="badge bg-<?= $stBadge; ?>"><?= esc(ucfirst($st)); ?></span></td>
                            <td class="text-nowrap">
                                <a href="<?= base_url('admin/pbx/broadcasts/' . $c['id'] . '/export-pdf'); ?>" target="_blank" class="btn btn-outline-danger btn-sm">PDF</a>
                                <a href="<?= base_url('admin/pbx/broadcasts/' . $c['id'] . '/export-excel'); ?>" class="btn btn-outline-success btn-sm">Excel</a>
                            </td>
                            <td class="text-nowrap">
                                <?php if (in_array($st, ['draft', 'paused', 'scheduled'], true)) : ?>
                                    <form action="<?= base_url('admin/pbx/broadcasts/' . $c['id'] . '/resume'); ?>" method="post" class="d-inline">
                                        <?= csrf_field(); ?>
                                        <button type="submit" class="btn btn-success btn-sm">Start</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($st === 'running') : ?>
                                    <form action="<?= base_url('admin/pbx/broadcasts/' . $c['id'] . '/pause'); ?>" method="post" class="d-inline">
                                        <?= csrf_field(); ?>
                                        <button type="submit" class="btn btn-warning btn-sm">Pause</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (! in_array($st, ['completed', 'cancelled'], true)) : ?>
                                    <form action="<?= base_url('admin/pbx/broadcasts/' . $c['id'] . '/cancel'); ?>" method="post" class="d-inline" data-confirm="Cancel this broadcast campaign?">
                                        <?= csrf_field(); ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 3-Step Broadcast Campaign Composer Modal -->
<div class="modal fade app-form-modal" id="pbxBroadcastModal" tabindex="-1" aria-labelledby="pbxBroadcastModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form action="<?= base_url('admin/pbx/broadcasts/create'); ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="pbxBroadcastModalTitle">New TTS Broadcast Campaign</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><h3 class="h6 fw-bold border-bottom pb-1">Step 1: Campaign &amp; Deployed TTS Prompt</h3></div>
                        <div class="col-md-4">
                            <label class="form-label" for="bcastTitle">Campaign Title</label>
                            <input type="text" class="form-control" id="bcastTitle" name="title" required placeholder="Typhoon Advisory — Barangay Quinale">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bcastOffice">Sponsoring Office</label>
                            <input type="text" class="form-control" id="bcastOffice" name="office_code" required placeholder="MDRRMO">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bcastPrompt">TTS Voice Prompt</label>
                            <select class="form-select" id="bcastPrompt" name="tts_prompt_id" required>
                                <option value="">Select synthesized/deployed prompt...</option>
                                <?php foreach ($prompts as $p) : ?>
                                    <option value="<?= (int) $p['id']; ?>"><?= esc($p['title'] . ' (' . $p['deploy_status'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12 mt-3"><h3 class="h6 fw-bold border-bottom pb-1">Step 2: Recipients (Paete Barangays, CSV, or Quick List)</h3></div>
                        <div class="col-md-4">
                            <label class="form-label">Filter CIMS Citizens by Barangay</label>
                            <div class="border rounded p-2" style="max-height:150px;overflow:auto;">
                                <?php foreach ($barangays as $brgy) : ?>
                                    <div class="form-check form-check-sm">
                                        <input class="form-check-input" type="checkbox" name="barangays[]" value="<?= esc($brgy, 'attr'); ?>" id="brgy_<?= esc(md5($brgy), 'attr'); ?>">
                                        <label class="form-check-label small" for="brgy_<?= esc(md5($brgy), 'attr'); ?>"><?= esc($brgy); ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bcastCsv">Or Upload CSV (<code>phone,name,barangay</code>)</label>
                            <input type="file" class="form-control mb-2" id="bcastCsv" name="recipients_csv" accept=".csv,text/csv">
                            <label class="form-label" for="bcastDefaultBrgy">Default Barangay</label>
                            <select class="form-select form-select-sm" id="bcastDefaultBrgy" name="default_barangay">
                                <option value="">None</option>
                                <?php foreach ($barangays as $brgy) : ?>
                                    <option value="<?= esc($brgy, 'attr'); ?>"><?= esc($brgy); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bcastQuick">Or Quick List (one per line: <code>0917...,Name,Barangay</code>)</label>
                            <textarea class="form-control font-monospace small" id="bcastQuick" name="quick_recipients" rows="5" placeholder="09171234567,Juan Dela Cruz,Quinale"></textarea>
                        </div>

                        <div class="col-12 mt-3"><h3 class="h6 fw-bold border-bottom pb-1">Step 3: Pacing, Retries &amp; Schedule</h3></div>
                        <div class="col-md-2">
                            <label class="form-label" for="bcastRepeat">Repeat Prompt</label>
                            <input type="number" min="1" max="5" class="form-control" id="bcastRepeat" name="repeat_count" value="2">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="bcastConc">Max Concurrent</label>
                            <input type="number" min="1" max="10" class="form-control" id="bcastConc" name="max_concurrent_calls" value="3">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="bcastRetries">Max Retries</label>
                            <input type="number" min="0" max="5" class="form-control" id="bcastRetries" name="max_retries" value="2">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="bcastCallback">Callback Extension</label>
                            <input type="text" class="form-control" id="bcastCallback" name="callback_extension" placeholder="e.g. 101">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="bcastSched">Schedule At (optional)</label>
                            <input type="datetime-local" class="form-control" id="bcastSched" name="scheduled_at">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="bcastStartNow" name="start_immediately" value="1">
                                <label class="form-check-label" for="bcastStartNow">Start campaign immediately (if not scheduled)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        Create Campaign
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
