<footer class="footer admin-footer">
    <div class="admin-footer__inner">
        <span><strong><?= esc($SystemPreferences['footer_text'] ?? 'Municipal Government of Paete'); ?></strong> &copy; <?= date('Y'); ?></span>
        <?php $commitHash = (new \App\Services\GitCommitHashService())->shortHash(); ?>
        <span class="admin-footer__version"><?= esc($SystemPreferences['version_number'] ?? '1.0.0'); ?> : <?= esc($commitHash); ?></span>
    </div>
</footer>
