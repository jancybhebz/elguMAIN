<?= $this->extend('layouts/citizen_portal'); ?>
<?= $this->section('content'); ?>
<h1 class="h3">Email verification</h1>
<?php if ($verified) : ?><p>Your email is verified. You can now <a href="<?= base_url('login'); ?>">sign in</a>.</p><?php else : ?><p>This verification link is invalid, expired, or already used. Request a new account verification through the municipal office.</p><?php endif; ?>
<?= $this->endSection(); ?>
