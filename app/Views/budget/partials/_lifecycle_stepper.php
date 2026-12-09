<?php
$currentStage = $activeFy['current_stage'] ?? 'Preparation';
$phases = [
    ['key' => 'Preparation',    'label' => '1. Preparation',    'marker' => 'Oct 16 Deadline', 'url' => base_url('budget/preparation')],
    ['key' => 'Authorization',  'label' => '2. Authorization',  'marker' => '3-Day SP Transmittal', 'url' => base_url('budget/authorization')],
    ['key' => 'Review',         'label' => '3. SP Review',      'marker' => '90-Day Review',   'url' => base_url('budget/review')],
    ['key' => 'Execution',      'label' => '4. Execution',      'marker' => 'ARO / CAFOA / DV', 'url' => base_url('budget/execution')],
    ['key' => 'Accountability', 'label' => '5. Accountability', 'marker' => 'SAAODB & Close',  'url' => base_url('budget/accountability')],
];
$stageIndex = array_search($currentStage, array_column($phases, 'key'), true);
if ($stageIndex === false) {
    $stageIndex = $currentStage === 'Closed' ? 5 : 0;
}
?>
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <div class="row g-2 text-center">
            <?php foreach ($phases as $idx => $p): ?>
                <?php
                $isDone = $idx < $stageIndex || $currentStage === 'Closed';
                $isActive = $idx === $stageIndex && $currentStage !== 'Closed';
                $badgeClass = $isDone ? 'bg-success text-white' : ($isActive ? 'bg-primary text-white shadow' : 'bg-light text-muted border');
                ?>
                <div class="col-12 col-sm-6 col-md">
                    <a href="<?= $p['url']; ?>" class="text-decoration-none d-block p-2 rounded <?= $isActive ? 'border border-primary bg-primary-subtle' : 'border bg-white'; ?>">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-1 <?= $badgeClass; ?>" style="width:28px;height:28px;">
                            <?php if ($isDone): ?>
                                <i data-feather="check" class="feather-sm"></i>
                            <?php else: ?>
                                <span class="small fw-bold"><?= $idx + 1; ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="fw-semibold small text-dark"><?= esc($p['label']); ?></div>
                        <div class="text-muted" style="font-size: 0.72rem;"><?= esc($p['marker']); ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
