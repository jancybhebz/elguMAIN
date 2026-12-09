<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
    .procurement-feature-card {
        border: 1px solid var(--admin-line, #e7ebef);
        overflow: hidden;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }

    .procurement-feature-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 0.6rem 1.35rem rgba(32, 43, 54, 0.09) !important;
    }

    .procurement-svg-wrap {
        height: 148px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-bottom: 1px solid var(--admin-line, #e7ebef);
        padding: 1rem;
    }

    .procurement-svg-wrap svg {
        width: 100%;
        height: 100%;
        max-width: 210px;
        max-height: 118px;
    }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$features = is_array($features ?? null) ? $features : [];

$renderFeatureSvg = static function (string $key): string {
    return match ($key) {
        'ppmp' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="PPMP Planning illustration">
  <rect x="28" y="10" width="144" height="96" rx="10" fill="#FFFFFF" stroke="#BFD6F2" stroke-width="2"/>
  <rect x="28" y="10" width="144" height="22" rx="10" fill="#2878C7"/>
  <circle cx="44" cy="21" r="3.5" fill="#FFFFFF" fill-opacity="0.85"/>
  <circle cx="56" cy="21" r="3.5" fill="#FFFFFF" fill-opacity="0.55"/>
  <rect x="44" y="44" width="16" height="16" rx="4" fill="#E8F2FB" stroke="#2878C7" stroke-width="1.8"/>
  <path d="M48 52l3 3 5-6" stroke="#2878C7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="68" y="46" width="84" height="6" rx="3" fill="#CBD5E1"/>
  <rect x="68" y="56" width="56" height="4" rx="2" fill="#E2E8F0"/>
  <rect x="44" y="72" width="16" height="16" rx="4" fill="#E8F2FB" stroke="#2878C7" stroke-width="1.8"/>
  <path d="M48 80l3 3 5-6" stroke="#2878C7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="68" y="74" width="76" height="6" rx="3" fill="#CBD5E1"/>
  <rect x="68" y="84" width="44" height="4" rx="2" fill="#E2E8F0"/>
</svg>
SVG,
        'app' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="APP Consolidation illustration">
  <rect x="26" y="16" width="74" height="24" rx="6" fill="#FFFFFF" stroke="#7DD3FC" stroke-width="2"/>
  <rect x="34" y="25" width="44" height="6" rx="3" fill="#0284C7"/>
  <rect x="26" y="46" width="74" height="24" rx="6" fill="#FFFFFF" stroke="#7DD3FC" stroke-width="2"/>
  <rect x="34" y="55" width="52" height="6" rx="3" fill="#0EA5E9"/>
  <rect x="26" y="76" width="74" height="24" rx="6" fill="#FFFFFF" stroke="#7DD3FC" stroke-width="2"/>
  <rect x="34" y="85" width="38" height="6" rx="3" fill="#38BDF8"/>
  <path d="M106 28h14v60h-14M120 58h14" stroke="#0284C7" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="136" y="34" width="40" height="48" rx="8" fill="#0284C7"/>
  <rect x="144" y="46" width="24" height="5" rx="2.5" fill="#FFFFFF"/>
  <rect x="144" y="56" width="18" height="5" rx="2.5" fill="#BAE6FD"/>
  <rect x="144" y="66" width="22" height="5" rx="2.5" fill="#BAE6FD"/>
</svg>
SVG,
        'pr' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Purchase Request illustration">
  <rect x="46" y="14" width="96" height="92" rx="10" fill="#FFFFFF" stroke="#BFD6F2" stroke-width="2"/>
  <rect x="74" y="8" width="40" height="14" rx="5" fill="#2878C7"/>
  <rect x="62" y="36" width="64" height="6" rx="3" fill="#64748B"/>
  <rect x="62" y="48" width="52" height="5" rx="2.5" fill="#CBD5E1"/>
  <rect x="62" y="62" width="64" height="6" rx="3" fill="#94A3B8"/>
  <rect x="62" y="74" width="40" height="5" rx="2.5" fill="#CBD5E1"/>
  <circle cx="144" cy="80" r="20" fill="#258B68" stroke="#FFFFFF" stroke-width="3"/>
  <path d="M136 80l5 5 11-11" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
        'suppliers' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Suppliers Registry illustration">
  <rect x="34" y="36" width="76" height="64" rx="8" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"/>
  <path d="M28 36l8-16h72l8 16H28z" fill="#64748B"/>
  <rect x="46" y="50" width="20" height="20" rx="4" fill="#E2E8F0"/>
  <rect x="76" y="50" width="22" height="50" rx="4" fill="#94A3B8"/>
  <circle cx="144" cy="48" r="14" fill="#E2E8F0" stroke="#64748B" stroke-width="2"/>
  <path d="M122 92c0-11 10-18 22-18s22 7 22 18" stroke="#64748B" stroke-width="2.2" stroke-linecap="round" fill="#FFFFFF"/>
  <circle cx="164" cy="84" r="11" fill="#258B68" stroke="#FFFFFF" stroke-width="2"/>
  <path d="M159 84l3.5 3.5 6.5-6.5" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
        'awards' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Notices of Award illustration">
  <rect x="36" y="14" width="106" height="86" rx="10" fill="#FFFFFF" stroke="#FCD34D" stroke-width="2"/>
  <rect x="52" y="30" width="60" height="7" rx="3.5" fill="#D97706"/>
  <rect x="52" y="45" width="74" height="5" rx="2.5" fill="#CBD5E1"/>
  <rect x="52" y="56" width="64" height="5" rx="2.5" fill="#E2E8F0"/>
  <rect x="52" y="74" width="38" height="6" rx="3" fill="#94A3B8"/>
  <circle cx="144" cy="60" r="20" fill="#F59E0B" stroke="#FFFFFF" stroke-width="3"/>
  <path d="M135 76l-4 22 13-7 13 7-4-22" fill="#D97706"/>
  <path d="M144 50l2.8 5.6 6.2.9-4.5 4.4 1.1 6.1-5.6-2.9-5.6 2.9 1.1-6.1-4.5-4.4 6.2-.9L144 50z" fill="#FFFFFF"/>
</svg>
SVG,
        'po' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Purchase Order illustration">
  <path d="M44 14h92a8 8 0 0 1 8 8v82l-11-7-11 7-11-7-11 7-11-7-11 7-11-7-11 7-12-7V22a8 8 0 0 1 8-8z" fill="#FFFFFF" stroke="#86EFAC" stroke-width="2"/>
  <rect x="60" y="28" width="56" height="7" rx="3.5" fill="#258B68"/>
  <rect x="60" y="44" width="68" height="5" rx="2.5" fill="#CBD5E1"/>
  <rect x="60" y="55" width="52" height="5" rx="2.5" fill="#E2E8F0"/>
  <rect x="60" y="69" width="68" height="6" rx="3" fill="#94A3B8"/>
  <circle cx="146" cy="76" r="20" fill="#258B68" stroke="#FFFFFF" stroke-width="3"/>
  <text x="146" y="82" text-anchor="middle" fill="#FFFFFF" font-size="18" font-weight="700" font-family="Inter, Arial, sans-serif">&#8369;</text>
</svg>
SVG,
        'ntp' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Notice to Proceed illustration">
  <rect x="26" y="26" width="148" height="64" rx="12" fill="#FFFFFF" stroke="#7DD3FC" stroke-width="2"/>
  <line x1="48" y1="70" x2="152" y2="70" stroke="#E0F2FE" stroke-width="4" stroke-linecap="round"/>
  <line x1="48" y1="70" x2="112" y2="70" stroke="#0284C7" stroke-width="4" stroke-linecap="round"/>
  <circle cx="52" cy="70" r="6" fill="#0284C7"/>
  <circle cx="100" cy="70" r="6" fill="#0284C7"/>
  <circle cx="148" cy="70" r="6" fill="#BAE6FD" stroke="#0284C7" stroke-width="2"/>
  <circle cx="100" cy="43" r="15" fill="#0284C7"/>
  <path d="M96 37l11 6-11 6V37z" fill="#FFFFFF"/>
</svg>
SVG,
        default => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Procurement Preferences illustration">
  <rect x="34" y="16" width="132" height="84" rx="12" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"/>
  <line x1="54" y1="38" x2="146" y2="38" stroke="#CBD5E1" stroke-width="4" stroke-linecap="round"/>
  <circle cx="84" cy="38" r="8" fill="#334155"/>
  <line x1="54" y1="58" x2="146" y2="58" stroke="#CBD5E1" stroke-width="4" stroke-linecap="round"/>
  <circle cx="122" cy="58" r="8" fill="#2878C7"/>
  <line x1="54" y1="78" x2="146" y2="78" stroke="#CBD5E1" stroke-width="4" stroke-linecap="round"/>
  <circle cx="96" cy="78" r="8" fill="#258B68"/>
</svg>
SVG,
    };
};
?>

<div class="container-fluid p-0">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-primary-subtle text-primary fw-semibold">Procurement Portal</span>
                    <span class="badge bg-light text-dark border fw-normal"><?= count($features); ?> Features</span>
                </div>
                <h1 class="h3 fw-bold mb-1">Procurement Management</h1>
                <p class="text-muted mb-0">
                    End-to-end municipal procurement workflows from PPMP planning and APP consolidation to Purchase Orders and Notice to Proceed.
                </p>
            </div>
        </div>
    </div>

    <?php if ($features !== []) : ?>
        <div class="row g-3">
            <?php foreach ($features as $feature) : ?>
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <div class="card border-0 shadow-sm h-100 procurement-feature-card">
                        <div class="card-img-top procurement-svg-wrap bg-<?= esc($feature['tone'], 'attr'); ?>-subtle">
                            <?= $renderFeatureSvg((string) $feature['key']); ?>
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <span class="badge bg-<?= esc($feature['tone'], 'attr'); ?>-subtle text-<?= esc($feature['tone'], 'attr'); ?> fw-semibold">
                                    <?= esc($feature['stage']); ?>
                                </span>
                            </div>
                            <h2 class="h5 fw-bold mb-2">
                                <a href="<?= esc(base_url($feature['url']), 'attr'); ?>" class="text-decoration-none text-reset">
                                    <?= esc($feature['title']); ?>
                                </a>
                            </h2>
                            <p class="text-muted small mb-3">
                                <?= esc($feature['description']); ?>
                            </p>
                            <div class="mt-auto pt-2 border-top d-flex justify-content-end">
                                <a href="<?= esc(base_url($feature['url']), 'attr'); ?>" class="btn btn-sm btn-outline-<?= esc($feature['tone'], 'attr'); ?> d-inline-flex align-items-center gap-1">
                                    <span>Open</span>
                                    <i data-feather="arrow-right" style="width:14px;height:14px;" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-5 text-center text-muted">
                <i data-feather="lock" class="mb-2" style="width:28px;height:28px;" aria-hidden="true"></i>
                <p class="mb-0">No procurement features are assigned to your current role.</p>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection(); ?>
