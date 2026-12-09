<div class="modal fade app-form-modal" id="formUserModal" tabindex="-1" aria-labelledby="formUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="formUserModalLabel">Create New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('users/create-user'); ?>" method="POST">
                <?= csrf_field(); ?>
                <div class="modal-body">
                    <input type="hidden" name="userID" id="userID">
                    <div class="mb-3">
                        <label for="inputFullname" class="col-form-label">Full Name:</label>
                        <input type="text" class="form-control" name="inputFullname" id="inputFullname" required>
                    </div>
                    <div class="mb-3">
                        <label for="inputUsername" class="col-form-label">Username:</label>
                        <input type="text" class="form-control" name="inputUsername" id="inputUsername" required>
                    </div>
                    <div class="mb-3">
                        <label for="inputPassword" class="col-form-label">Password:</label>
                        <input type="password" class="form-control" name="inputPassword" id="inputPassword" required>
                    </div>
                    <div class="mb-3">
                        <label class="col-form-label">Roles &amp; Related Modules:</label>
                        <div class="border rounded p-2" style="max-height: 220px; overflow-y: auto;">
                            <?php foreach ($UserRole as $userRole) :
                                $rid = (int) ($userRole['id'] ?? 0);
                                $relatedModules = $RoleModules[$rid] ?? [];
                            ?>
                                <div class="form-check py-1 border-bottom">
                                    <input class="form-check-input" type="checkbox" name="inputRoles[]" value="<?= esc((string) $rid, 'attr'); ?>" id="modalRole_<?= esc((string) $rid, 'attr'); ?>">
                                    <label class="form-check-label d-block" for="modalRole_<?= esc((string) $rid, 'attr'); ?>">
                                        <span class="fw-semibold"><?= esc($userRole['role_name']); ?></span>
                                        <?php if ($relatedModules !== []) : ?>
                                            <span class="d-flex flex-wrap gap-1 mt-1">
                                                <?php foreach ($relatedModules as $modLabel) : ?>
                                                    <span class="badge bg-light text-secondary border fw-normal"><?= esc($modLabel); ?></span>
                                                <?php endforeach; ?>
                                            </span>
                                        <?php endif; ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create user</button>
                </div>
            </form>
        </div>
    </div>
</div>
