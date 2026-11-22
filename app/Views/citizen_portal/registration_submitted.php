<?= $this->extend('layouts/citizen_portal'); ?>
<?= $this->section('content'); ?>
<h1 class="h3">Check your email</h1>
<p class="mb-3">If account enrollment was accepted, a single-use email verification link is queued. Follow that link before signing in.</p>
<p><a href="<?= base_url('login'); ?>">Return to sign in</a></p>
<?= $this->endSection(); ?>
