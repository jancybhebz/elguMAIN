<footer class="footer admin-footer">
    <div class="admin-footer__inner">
        <span><strong><?= esc($SystemPreferences['footer_text'] ?? 'Municipal Government of Paete'); ?></strong> &copy; <?= date('Y'); ?></span>
        <span class="admin-footer__version">Version <?= esc($SystemPreferences['version_number'] ?? '1.0.0'); ?></span>
    </div>
</footer>
