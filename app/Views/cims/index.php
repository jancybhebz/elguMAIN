<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
    .cims-feature-card {
        border: 1px solid var(--admin-line, #e7ebef);
        overflow: hidden;
        transition: transform 0.16s ease, box-shadow 0.16s ease;
    }

    .cims-feature-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 0.6rem 1.35rem rgba(32, 43, 54, 0.09) !important;
    }

    .cims-svg-wrap {
        height: 148px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-bottom: 1px solid var(--admin-line, #e7ebef);
        padding: 1rem;
    }

    .cims-svg-wrap svg {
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
        'dashboard' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="CIMS Dashboard illustration">
  <rect x="26" y="12" width="148" height="92" rx="10" fill="#FFFFFF" stroke="#BFD6F2" stroke-width="2"/>
  <rect x="38" y="24" width="38" height="24" rx="5" fill="#E8F2FB" stroke="#2878C7" stroke-width="1.6"/>
  <rect x="81" y="24" width="38" height="24" rx="5" fill="#E8F2FB" stroke="#2878C7" stroke-width="1.6"/>
  <rect x="124" y="24" width="38" height="24" rx="5" fill="#2878C7"/>
  <rect x="38" y="58" width="124" height="34" rx="6" fill="#F8FAFC" stroke="#E2E8F0" stroke-width="1.5"/>
  <rect x="48" y="74" width="14" height="12" rx="2" fill="#93C5FD"/>
  <rect x="68" y="66" width="14" height="20" rx="2" fill="#3B82F6"/>
  <rect x="88" y="70" width="14" height="16" rx="2" fill="#60A5FA"/>
  <rect x="108" y="62" width="14" height="24" rx="2" fill="#2878C7"/>
  <rect x="128" y="68" width="14" height="18" rx="2" fill="#258B68"/>
</svg>
SVG,
        'citizens' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Citizen Registry illustration">
  <rect x="26" y="16" width="148" height="84" rx="10" fill="#FFFFFF" stroke="#BFD6F2" stroke-width="2"/>
  <rect x="26" y="16" width="148" height="18" rx="10" fill="#2878C7"/>
  <circle cx="62" cy="58" r="13" fill="#E8F2FB" stroke="#2878C7" stroke-width="2"/>
  <path d="M44 86c0-9 8-15 18-15s18 6 18 15" stroke="#2878C7" stroke-width="2" stroke-linecap="round" fill="#FFFFFF"/>
  <rect x="92" y="48" width="66" height="7" rx="3.5" fill="#334155"/>
  <rect x="92" y="61" width="52" height="5" rx="2.5" fill="#CBD5E1"/>
  <rect x="92" y="72" width="42" height="5" rx="2.5" fill="#E2E8F0"/>
  <rect x="92" y="82" width="28" height="6" rx="3" fill="#258B68"/>
</svg>
SVG,
        'households' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Household Registry illustration">
  <path d="M38 56L100 16l62 40" stroke="#0284C7" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="48" y="52" width="104" height="50" rx="8" fill="#FFFFFF" stroke="#7DD3FC" stroke-width="2"/>
  <circle cx="78" cy="70" r="8" fill="#E0F2FE" stroke="#0284C7" stroke-width="1.8"/>
  <path d="M66 92c0-6 5-10 12-10s12 4 12 10" stroke="#0284C7" stroke-width="1.8" stroke-linecap="round"/>
  <circle cx="104" cy="72" r="7" fill="#E0F2FE" stroke="#0EA5E9" stroke-width="1.8"/>
  <path d="M93 92c0-5 5-9 11-9s11 4 11 9" stroke="#0EA5E9" stroke-width="1.8" stroke-linecap="round"/>
  <circle cx="126" cy="75" r="5.5" fill="#BAE6FD" stroke="#0284C7" stroke-width="1.6"/>
  <path d="M118 92c0-4 3.5-7 8-7s8 3 8 7" stroke="#0284C7" stroke-width="1.6" stroke-linecap="round"/>
</svg>
SVG,
        'classifications' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Classifications illustration">
  <rect x="28" y="20" width="66" height="34" rx="8" fill="#FFFFFF" stroke="#94A3B8" stroke-width="2"/>
  <circle cx="44" cy="37" r="6" fill="#64748B"/>
  <rect x="56" y="34" width="28" height="6" rx="3" fill="#CBD5E1"/>
  <rect x="106" y="20" width="66" height="34" rx="8" fill="#FFFFFF" stroke="#94A3B8" stroke-width="2"/>
  <circle cx="122" cy="37" r="6" fill="#2878C7"/>
  <rect x="134" y="34" width="28" height="6" rx="3" fill="#CBD5E1"/>
  <rect x="28" y="64" width="66" height="34" rx="8" fill="#FFFFFF" stroke="#94A3B8" stroke-width="2"/>
  <circle cx="44" cy="81" r="6" fill="#258B68"/>
  <rect x="56" y="78" width="28" height="6" rx="3" fill="#CBD5E1"/>
  <rect x="106" y="64" width="66" height="34" rx="8" fill="#FFFFFF" stroke="#94A3B8" stroke-width="2"/>
  <circle cx="122" cy="81" r="6" fill="#D97706"/>
  <rect x="134" y="78" width="28" height="6" rx="3" fill="#CBD5E1"/>
</svg>
SVG,
        'verification' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Identity Verification illustration">
  <path d="M100 14l42 16v28c0 24-17 40-42 46-25-6-42-22-42-46V30l42-16z" fill="#FFFFFF" stroke="#86EFAC" stroke-width="2.5"/>
  <path d="M100 22l34 13v23c0 19-13 32-34 38-21-6-34-19-34-38V35l34-13z" fill="#ECFDF5"/>
  <circle cx="100" cy="58" r="18" fill="#258B68"/>
  <path d="M92 58l5.5 5.5 11-11" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
        'documents' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Citizen Documents illustration">
  <rect x="56" y="14" width="82" height="90" rx="8" fill="#E0F2FE" stroke="#7DD3FC" stroke-width="2"/>
  <rect x="44" y="20" width="82" height="84" rx="8" fill="#FFFFFF" stroke="#0284C7" stroke-width="2"/>
  <rect x="58" y="36" width="54" height="6" rx="3" fill="#0284C7"/>
  <rect x="58" y="50" width="54" height="5" rx="2.5" fill="#CBD5E1"/>
  <rect x="58" y="61" width="42" height="5" rx="2.5" fill="#E2E8F0"/>
  <rect x="58" y="72" width="48" height="5" rx="2.5" fill="#CBD5E1"/>
  <circle cx="136" cy="78" r="18" fill="#0284C7" stroke="#FFFFFF" stroke-width="3"/>
  <path d="M129 78l4.5 4.5 9.5-9.5" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
        'duplicates' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Duplicate Review illustration">
  <rect x="34" y="20" width="68" height="72" rx="8" fill="#FFFFFF" stroke="#FCD34D" stroke-width="2"/>
  <circle cx="68" cy="44" r="10" fill="#FEF3C7" stroke="#D97706" stroke-width="1.8"/>
  <rect x="48" y="62" width="40" height="5" rx="2.5" fill="#CBD5E1"/>
  <rect x="54" y="72" width="28" height="5" rx="2.5" fill="#E2E8F0"/>
  <rect x="98" y="24" width="68" height="72" rx="8" fill="#FFFFFF" stroke="#F59E0B" stroke-width="2"/>
  <circle cx="132" cy="48" r="10" fill="#FEF3C7" stroke="#D97706" stroke-width="1.8"/>
  <rect x="112" y="66" width="40" height="5" rx="2.5" fill="#CBD5E1"/>
  <circle cx="100" cy="58" r="14" fill="#F59E0B" stroke="#FFFFFF" stroke-width="2.5"/>
  <path d="M100 51v8m0 4v1" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round"/>
</svg>
SVG,
        'merges' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Merge Requests illustration">
  <rect x="28" y="20" width="56" height="30" rx="6" fill="#FFFFFF" stroke="#FCD34D" stroke-width="2"/>
  <rect x="36" y="32" width="40" height="6" rx="3" fill="#F59E0B"/>
  <rect x="28" y="66" width="56" height="30" rx="6" fill="#FFFFFF" stroke="#FCD34D" stroke-width="2"/>
  <rect x="36" y="78" width="40" height="6" rx="3" fill="#D97706"/>
  <path d="M88 35h18v46H88M106 58h16" stroke="#D97706" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="124" y="36" width="48" height="44" rx="8" fill="#F59E0B"/>
  <path d="M140 58l6 6 12-12" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
        'cbms' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="CBMS Rounds illustration">
  <rect x="48" y="16" width="104" height="88" rx="10" fill="#FFFFFF" stroke="#BFD6F2" stroke-width="2"/>
  <rect x="78" y="10" width="44" height="14" rx="5" fill="#2878C7"/>
  <rect x="64" y="38" width="14" height="14" rx="3" fill="#E8F2FB" stroke="#2878C7" stroke-width="1.6"/>
  <path d="M67 45l3 3 5-5" stroke="#2878C7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="86" y="42" width="50" height="6" rx="3" fill="#64748B"/>
  <rect x="64" y="60" width="14" height="14" rx="3" fill="#E8F2FB" stroke="#2878C7" stroke-width="1.6"/>
  <path d="M67 67l3 3 5-5" stroke="#2878C7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="86" y="64" width="44" height="6" rx="3" fill="#94A3B8"/>
  <rect x="64" y="82" width="14" height="14" rx="3" fill="#F1F5F9" stroke="#CBD5E1" stroke-width="1.6"/>
  <rect x="86" y="86" width="38" height="6" rx="3" fill="#CBD5E1"/>
</svg>
SVG,
        'imports' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Data Imports illustration">
  <rect x="34" y="22" width="132" height="76" rx="10" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"/>
  <path d="M46 74h108v12a4 4 0 0 1-4 4H50a4 4 0 0 1-4-4V74z" fill="#F1F5F9"/>
  <circle cx="100" cy="48" r="20" fill="#64748B"/>
  <path d="M100 37v18m-7-7l7 7 7-7" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
        'reports' => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Reports and Exports illustration">
  <rect x="34" y="14" width="132" height="88" rx="10" fill="#FFFFFF" stroke="#86EFAC" stroke-width="2"/>
  <rect x="52" y="60" width="16" height="28" rx="3" fill="#A7F3D0"/>
  <rect x="76" y="46" width="16" height="42" rx="3" fill="#34D399"/>
  <rect x="100" y="54" width="16" height="34" rx="3" fill="#10B981"/>
  <rect x="124" y="34" width="16" height="54" rx="3" fill="#258B68"/>
  <path d="M56 44l24-12 24 8 28-16" stroke="#258B68" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
SVG,
        default => <<<'SVG'
<svg viewBox="0 0 200 116" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="CIMS Preferences illustration">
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
                    <span class="badge bg-primary-subtle text-primary fw-semibold">CIMS Portal</span>
                    <span class="badge bg-light text-dark border fw-normal"><?= count($features); ?> Features</span>
                </div>
                <h1 class="h3 fw-bold mb-1">Citizens Information Management System</h1>
                <p class="text-muted mb-0">
                    Centralized citizen registry, household profiling, identity verification, CBMS rounds, and municipal reporting.
                </p>
            </div>
        </div>
    </div>

    <?php if ($features !== []) : ?>
        <div class="row g-3">
            <?php foreach ($features as $feature) : ?>
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <div class="card border-0 shadow-sm h-100 cims-feature-card">
                        <div class="card-img-top cims-svg-wrap bg-<?= esc($feature['tone'], 'attr'); ?>-subtle">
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
                <p class="mb-0">No CIMS features are assigned to your current role.</p>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection(); ?>
