<?= $this->extend('layouts/citizen_portal'); ?>
<?= $this->section('content'); ?>
<div class="row justify-content-center"><div class="col-12 col-md-8 col-lg-6">
    <h1 class="h3">Create citizen portal account</h1>
    <p class="text-secondary">Email verification is required. A separate municipal review is required before a citizen record can be linked.</p>
    <form method="post" action="<?= base_url('citizen-portal/register'); ?>" class="border-top pt-3">
        <?= csrf_field(); ?>
        <div class="mb-3"><label class="form-label" for="fullname">Full name</label><input class="form-control" id="fullname" name="fullname" maxlength="255" required autocomplete="name" value="<?= esc(old('fullname') ?? ''); ?>"></div>
        <div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" type="email" id="email" name="email" maxlength="255" required autocomplete="email" value="<?= esc(old('email') ?? ''); ?>"></div>
        <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" minlength="12" maxlength="4096" required autocomplete="new-password"></div>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Create account</button><a class="btn btn-outline-secondary" href="<?= base_url('login'); ?>">Return to sign in</a></div>
    </form>
</div></div>
<?= $this->endSection(); ?>
