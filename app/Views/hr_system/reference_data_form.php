<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="mb-3"><a href="<?= base_url('hr-system/reference-data/' . rawurlencode((string) ($selected['slug'] ?? ''))); ?>">HR reference data</a></div>
<h1 class="h3 mb-3"><?= esc($title); ?></h1>
<?php if ($error !== '') : ?>
    <div class="alert alert-warning" role="status"><?= esc($error); ?></div>
<?php elseif ($selected !== null) : ?>
    <form method="post" action="<?= base_url('hr-system/reference-data/' . rawurlencode($selected['slug']) . '/save' . ($recordId === '' ? '' : '/' . rawurlencode($recordId))); ?>" class="row g-3" novalidate>
        <?= csrf_field(); ?>
        <?php foreach ($selected['fields'] as $name => $field) : ?>
            <?php if ($name === $selected['key'] && ($recordId !== '' || $field['auto_increment'])) { continue; } ?>
            <?php $value = old($name, $record[$name] ?? ($field['default'] ?? '')); $type = $field['type']; ?>
            <div class="col-md-6">
                <label class="form-label" for="field-<?= esc($name, 'attr'); ?>"><?= esc($field['label']); ?><?= ! $field['nullable'] && $field['default'] === null && ! $field['auto_increment'] ? ' *' : ''; ?></label>
                <?php if (in_array($type, ['text', 'tinytext', 'mediumtext', 'longtext'], true) || ($field['max_length'] ?? 0) > 180) : ?>
                    <textarea class="form-control" id="field-<?= esc($name, 'attr'); ?>" name="<?= esc($name, 'attr'); ?>" rows="3" maxlength="<?= (int) ($field['max_length'] ?? 4000); ?>" <?= ! $field['nullable'] && $field['default'] === null && ! $field['auto_increment'] ? 'required' : ''; ?>><?= esc((string) $value); ?></textarea>
                <?php else : ?>
                    <?php $inputType = str_contains($type, 'date') ? ($type === 'datetime' || $type === 'timestamp' ? 'datetime-local' : 'date') : (str_contains($type, 'int') || str_contains($type, 'decimal') || str_contains($type, 'float') ? 'number' : 'text'); ?>
                    <input class="form-control" type="<?= esc($inputType, 'attr'); ?>" id="field-<?= esc($name, 'attr'); ?>" name="<?= esc($name, 'attr'); ?>" value="<?= esc((string) $value, 'attr'); ?>" <?= $inputType === 'number' ? 'step="any"' : ''; ?> maxlength="<?= (int) ($field['max_length'] ?? 255); ?>" <?= ! $field['nullable'] && $field['default'] === null && ! $field['auto_increment'] ? 'required' : ''; ?>>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i> Save</button>
            <a class="btn btn-outline-secondary" href="<?= base_url('hr-system/reference-data/' . rawurlencode($selected['slug'])); ?>">Cancel</a>
        </div>
    </form>
<?php endif; ?>
<?= $this->endSection(); ?>
