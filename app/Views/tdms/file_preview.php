<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($document['title'] ?: $document['original_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-F3w7mX95PdgyTmZZMECAngseQB83DfGTowi0iMjiWaeVhAn4FJkqJByhZMI3AhiU" crossorigin="anonymous">
</head>
<body>
<main class="container-fluid px-3 py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1"><?= esc($document['title'] ?: $document['original_name']); ?></h1>
            <p class="text-secondary mb-0"><?= esc($document['original_name']); ?> · <?= esc($document['mime_type']); ?> · <?= number_format((int) $document['file_size'] / 1024); ?> KB</p>
        </div>
        <a class="btn btn-outline-primary" href="<?= esc($downloadUrl, 'attr'); ?>"><i class="fas fa-download" aria-hidden="true"></i> Download original</a>
    </div>

    <section class="border-top border-bottom py-3" aria-labelledby="filePreviewContentsTitle">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h5 mb-0" id="filePreviewContentsTitle">Document contents</h2>
            <span class="small text-secondary">Text indexing: <?= esc(ucfirst(str_replace('_', ' ', (string) ($document['text_extraction_status'] ?? 'not processed')))); ?></span>
        </div>
        <?php if (!empty($document['text_extraction_error'])): ?>
            <p class="small text-danger"><?= esc($document['text_extraction_error']); ?></p>
        <?php endif; ?>
        <?php if (trim((string) ($document['search_text'] ?? '')) !== ''): ?>
            <pre class="border rounded p-3 bg-light overflow-auto"><?= esc($document['search_text']); ?></pre>
        <?php else: ?>
            <p class="text-secondary">No indexed text is available for this file. Download the original to view its contents.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
