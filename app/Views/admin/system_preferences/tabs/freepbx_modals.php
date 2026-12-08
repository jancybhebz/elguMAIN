<?php
/** @var list<array> $Offices */
/** @var list<array> $AllUsers */
?>
<!-- Modal 1: Department Routing Mapping -->
<div class="modal fade app-form-modal" id="pbxMappingModal" tabindex="-1" aria-labelledby="pbxMappingModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form action="<?= base_url('admin/pbx/mappings/save'); ?>" method="post" id="pbxMappingForm">
                <?= csrf_field(); ?>
                <input type="hidden" name="id" id="pbxMapId">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="pbxMappingModalTitle">Department PBX Routing</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="pbxMapOfficeCode">Office Code</label>
                            <input type="text" class="form-control" id="pbxMapOfficeCode" name="office_code" placeholder="MDRRMO" maxlength="30" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="pbxMapOfficeName">Office Name</label>
                            <input type="text" class="form-control" id="pbxMapOfficeName" name="office_name" placeholder="Municipal Disaster Risk Reduction & Management Office" maxlength="120" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pbxMapDestType">Destination Type</label>
                            <select class="form-select" id="pbxMapDestType" name="destination_type">
                                <option value="extension">Extension</option>
                                <option value="ring_group">Ring Group</option>
                                <option value="queue">Queue</option>
                                <option value="ivr">IVR</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pbxMapDestNum">PBX Destination #</label>
                            <input type="text" class="form-control" id="pbxMapDestNum" name="pbx_destination_number" maxlength="20" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pbxMapDid">Inbound DID</label>
                            <input type="text" class="form-control" id="pbxMapDid" name="inbound_did" maxlength="30">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="pbxMapFailover">Failover Number</label>
                            <input type="text" class="form-control" id="pbxMapFailover" name="failover_number" maxlength="30">
                        </div>
                        <div class="col-md-6 d-flex align-items-end gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="pbxMapAutoTicket" name="auto_create_ticket" value="1">
                                <label class="form-check-label" for="pbxMapAutoTicket">Auto-create ticket on missed call</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="pbxMapActive" name="is_active" value="1" checked>
                                <label class="form-check-label" for="pbxMapActive">Active</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        Save Routing
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Agent Extension Assignment -->
<div class="modal fade app-form-modal" id="pbxExtensionModal" tabindex="-1" aria-labelledby="pbxExtensionModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form action="<?= base_url('admin/pbx/extensions/save'); ?>" method="post" id="pbxExtensionForm">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="pbxExtensionModalTitle">Assign Desk Extension</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="pbxExtUserId">Staff User</label>
                        <select class="form-select" id="pbxExtUserId" name="user_id" required>
                            <option value="">Select user...</option>
                            <?php foreach (($AllUsers ?? []) as $u) : ?>
                                <option value="<?= (int) $u['id']; ?>"><?= esc(($u['fullname'] ?? $u['username']) . ' (' . ($u['username'] ?? '') . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label" for="pbxExtNumber">PBX Extension</label>
                            <input type="text" class="form-control" id="pbxExtNumber" name="pbx_extension" maxlength="20" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label" for="pbxExtOffice">Office Code</label>
                            <input type="text" class="form-control" id="pbxExtOffice" name="office_code" maxlength="30" placeholder="BPLO">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="pbxExtCidLabel">Caller ID Label</label>
                        <input type="text" class="form-control" id="pbxExtCidLabel" name="caller_id_label" maxlength="80">
                    </div>
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="pbxExtScreenpop" name="enable_screenpop" value="1" checked>
                        <label class="form-check-label" for="pbxExtScreenpop">Enable Incoming Screen-Pop</label>
                    </div>
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="pbxExtClickCall" name="enable_click_to_call" value="1" checked>
                        <label class="form-check-label" for="pbxExtClickCall">Enable Click-to-Call</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="pbxExtPrimary" name="is_primary_desk" value="1" checked>
                        <label class="form-check-label" for="pbxExtPrimary">Primary Desk</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        Save Extension
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 3: TTS Voice Prompt Composer -->
<div class="modal fade app-form-modal" id="pbxTtsModal" tabindex="-1" aria-labelledby="pbxTtsModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form action="<?= base_url('admin/pbx/tts/save'); ?>" method="post" id="pbxTtsForm">
                <?= csrf_field(); ?>
                <input type="hidden" name="id" id="pbxTtsId">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="pbxTtsModalTitle">TTS Voice Prompt Composer</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label" for="pbxTtsTitle">Prompt Title</label>
                            <input type="text" class="form-control" id="pbxTtsTitle" name="title" maxlength="150" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pbxTtsSlug">Prompt Slug (filename)</label>
                            <input type="text" class="form-control" id="pbxTtsSlug" name="prompt_slug" maxlength="80" placeholder="bplo_renewal_notice" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pbxTtsOffice">Office Code</label>
                            <input type="text" class="form-control" id="pbxTtsOffice" name="office_code" maxlength="30" placeholder="MDRRMO">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="pbxTtsCat">Category</label>
                            <select class="form-select" id="pbxTtsCat" name="prompt_category">
                                <option value="outbound_notice">Outbound Notice</option>
                                <option value="emergency_alert">Emergency Alert</option>
                                <option value="ivr_greeting">IVR Greeting</option>
                                <option value="queue_hold">Queue Hold</option>
                                <option value="after_hours">After Hours</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="pbxTtsLang">Language</label>
                            <input type="text" class="form-control" id="pbxTtsLang" name="language_code" value="fil-PH">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="pbxTtsVoice">Voice ID / Studio Preset</label>
                            <input type="text" class="form-control" id="pbxTtsVoice" name="voice_id" list="pbxTtsStudioVoicesList" placeholder="af_heart / fil-PH-Standard-A">
                            <datalist id="pbxTtsStudioVoicesList">
                                <?php foreach (($ttsStudioVoices ?? []) as $sv) : ?>
                                    <option value="<?= esc($sv['voice_code'], 'attr'); ?>"><?= esc(($sv['display_name'] ?? $sv['voice_code']) . ' [' . ($sv['engine_driver'] ?? 'studio') . ']'); ?></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="pbxTtsRate">Rate</label>
                            <input type="number" step="0.05" min="0.50" max="1.50" class="form-control" id="pbxTtsRate" name="speaking_rate" value="0.95">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="pbxTtsScript">Raw Announcement Script</label>
                            <textarea class="form-control" id="pbxTtsScript" name="raw_script" rows="4" required placeholder="Magandang araw mula sa Pamahalaang Bayan ng Paete..."></textarea>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0">Compiled W3C SSML Preview</label>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnPreviewSsml">Compile SSML Preview</button>
                            </div>
                            <pre class="bg-light border rounded p-2 small mb-0" id="pbxSsmlPreview" style="max-height:140px;overflow:auto;">Click "Compile SSML Preview" to inspect Philippine telephony SSML tags.</pre>
                        </div>
                        <?php if (! empty($ttsStudioGenerations)) : ?>
                        <div class="col-12">
                            <label class="form-label small fw-semibold" for="pbxTtsStudioGenId">Or Import Audio from Voice Synthesis Studio (optional)</label>
                            <select class="form-select form-select-sm" id="pbxTtsStudioGenId" name="studio_generation_id">
                                <option value="">— Synthesize from script above —</option>
                                <?php foreach ($ttsStudioGenerations as $sg) : ?>
                                    <option value="<?= (int) $sg['id']; ?>">
                                        #<?= (int) $sg['id']; ?> &middot; <?= esc($sg['voice_code'] ?? ''); ?> &middot; <?= esc(mb_strimwidth((string) ($sg['input_text'] ?? ''), 0, 70, '...')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="pbxTtsSynthNow" name="synthesize_now" value="1" checked>
                                <label class="form-check-label" for="pbxTtsSynthNow">Synthesize 8kHz PCM WAV immediately on save</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        Save Prompt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
