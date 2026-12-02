<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Messaging</div>
            <h1 class="app-header__title">Notification delivery</h1>
            <p class="app-header__subtitle">Delivery runs through the scheduled CLI command after email is enabled and SMTP is configured.</p>
        </div>
    </header>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Recipient</th>
                        <th>Event</th>
                        <th>Channel</th>
                        <th>Status</th>
                        <th>Attempts</th>
                        <th>Last error</th>
                        <th>Created</th>
                        <th>Sent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notifications as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($row['fullname']) ?></td>
                            <td><code><?= esc($row['event_code']) ?></code></td>
                            <td><?= esc($row['channel']) ?></td>
                            <td><span class="badge text-bg-light border"><?= esc($row['status']) ?></span></td>
                            <td><?= (int) $row['attempts'] ?></td>
                            <td class="text-danger small"><?= esc($row['last_error_code'] ?? '') ?></td>
                            <td class="text-secondary small"><?= esc($row['created_at']) ?></td>
                            <td class="text-secondary small"><?= esc($row['sent_at'] ?? '') ?></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($notifications === []): ?>
                        <tr><td colspan="8" class="text-secondary">No queued notifications.</td></tr>
                    <?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
