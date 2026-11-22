<footer class="footer">
    <div class="container-fluid">
        <div class="row text-muted">
            <div class="col-6 text-start">
                <p class="mb-0">
                    <a class="text-muted" href="#"><strong><?= esc($SystemPreferences['footer_text'] ?? 'Municipal Government of Paete'); ?></strong></a> &copy; <?= date('Y'); ?>
                    <span class="ms-2">v<?= esc($SystemPreferences['version_number'] ?? '1.0.0'); ?></span>
                </p>
            </div>
            <div class="col-6 text-end">
                <ul class="list-inline">
                    <li class="list-inline-item">
                        <a class="text-muted" href="https://github.com/gilangheavy/CI4-StarterPanel" target="_blank">Support</a>
                    </li>
                    <li class="list-inline-item">
                        <a class="text-muted" href="https://github.com/gilangheavy/CI4-StarterPanel/issues" target="_blank">Help Center</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</footer>
