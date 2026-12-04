<?= $this->extend('layouts/main'); ?>
<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= base_url('assets/js/leaflet/leaflet.css'); ?>">
<style <?= csp_style_nonce() ?>>
    #cims-household-map { height: 460px; width: 100%; border-radius: 8px; border: 1px solid #d9e2ec; }
</style>
<?= $this->endSection(); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · GIS</div>
            <h1 class="app-header__title">Household &amp; Barangay Map</h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/households'); ?>">
                <i data-feather="home" aria-hidden="true"></i><span>Households</span>
            </a>
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/dashboard'); ?>">
                <i data-feather="grid" aria-hidden="true"></i><span>Dashboard</span>
            </a>
        </div>
    </header>

    <div class="app-filter-bar">
        <select id="map-barangay-filter" class="form-select" style="max-width:260px" aria-label="Filter map by barangay">
            <option value="">All barangays</option>
            <?php foreach ($barangays as $barangay) : ?>
                <option value="<?= (int) $barangay['id']; ?>"><?= esc($barangay['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="small text-secondary" id="map-marker-count"></span>
    </div>

    <div class="row g-4">
        <div class="col-12 <?= $canManage ? 'col-xl-8' : ''; ?>">
            <section class="app-card">
                <div class="app-card__header">
                    <h2 class="app-card__title">Recorded Household Locations</h2>
                    <?php if ($canManage) : ?><span class="small text-secondary">Click the map to pick coordinates</span><?php endif; ?>
                </div>
                <div class="app-card__body">
                    <div id="cims-household-map" role="region" aria-label="Household location map"></div>
                </div>
            </section>
        </div>

        <?php if ($canManage) : ?>
            <div class="col-12 col-xl-4">
                <section class="app-card">
                    <div class="app-card__header"><h2 class="app-card__title">Record household location</h2></div>
                    <div class="app-card__body">
                        <form method="post" action="<?= base_url('cims/mapping'); ?>" class="d-grid gap-3">
                            <?= csrf_field(); ?>
                            <div>
                                <label class="form-label" for="map_household_id">Household</label>
                                <select class="form-select" id="map_household_id" name="household_id" required>
                                    <option value="">Select household</option>
                                    <?php foreach ($households as $h) : ?>
                                        <option value="<?= (int) $h['id']; ?>"><?= esc($h['household_no'] . ($h['reference_label'] ? ' · ' . $h['reference_label'] : '') . ($h['barangay_name'] ? ' (' . $h['barangay_name'] . ')' : '')); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label" for="map_latitude">Latitude</label>
                                    <input class="form-control" id="map_latitude" name="latitude" type="number" step="0.000001" min="-90" max="90" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label" for="map_longitude">Longitude</label>
                                    <input class="form-control" id="map_longitude" name="longitude" type="number" step="0.000001" min="-180" max="180" required>
                                </div>
                            </div>
                            <div>
                                <label class="form-label" for="map_precision">Precision (meters)</label>
                                <input class="form-control" id="map_precision" name="precision_meters" type="number" min="1" max="5000" value="25">
                            </div>
                            <button class="btn btn-primary" type="submit">
                                <i data-feather="map-pin" aria-hidden="true"></i><span>Save coordinates</span>
                            </button>
                        </form>
                    </div>
                </section>
            </div>
        <?php endif; ?>
    </div>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Location records</h2></div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Household</th>
                        <th>Barangay</th>
                        <th>Latitude</th>
                        <th>Longitude</th>
                        <th>Precision</th>
                        <th>Recorded</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($locations === []) : ?>
                        <tr><td colspan="7" class="text-secondary">No household coordinates recorded yet.</td></tr>
                    <?php else : ?>
                        <?php foreach ($locations as $loc) : ?>
                            <tr data-barangay-id="<?= (int) ($loc['barangay_id'] ?? 0); ?>">
                                <td class="fw-semibold"><?= esc($loc['household_no'] . ($loc['reference_label'] ? ' · ' . $loc['reference_label'] : '')); ?></td>
                                <td><?= esc($loc['barangay_name'] ?: 'Unassigned'); ?></td>
                                <td><?= esc($loc['latitude']); ?></td>
                                <td><?= esc($loc['longitude']); ?></td>
                                <td><?= (int) $loc['precision_meters']; ?> m</td>
                                <td class="text-secondary small"><?= esc($loc['created_at']); ?></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('cims/households?view=' . (int) $loc['household_id']); ?>">View household</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script src="<?= base_url('assets/js/leaflet/leaflet.js'); ?>"></script>
<script <?= csp_script_nonce() ?>>
(function () {
    const locations = <?= json_encode($locations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const canManage = <?= $canManage ? 'true' : 'false'; ?>;
    const baseHouseholdsUrl = '<?= base_url('cims/households?view='); ?>';

    const map = L.map('cims-household-map').setView([14.3653, 121.4820], 14);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const markerLayer = L.layerGroup().addTo(map);
    let pickMarker = null;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));

    const renderMarkers = (barangayId) => {
        markerLayer.clearLayers();
        const filtered = locations.filter((loc) => !barangayId || Number(loc.barangay_id) === Number(barangayId));
        const bounds = [];

        filtered.forEach((loc) => {
            const lat = Number(loc.latitude);
            const lng = Number(loc.longitude);
            if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;
            bounds.push([lat, lng]);
            const label = (loc.household_no || '') + (loc.reference_label ? ' · ' + loc.reference_label : '');
            const popupHtml =
                '<strong>' + escapeHtml(label) + '</strong><br>' +
                'Barangay: ' + escapeHtml(loc.barangay_name || 'Unassigned') + '<br>' +
                'Precision: ' + escapeHtml(loc.precision_meters) + ' m<br>' +
                '<a href="' + baseHouseholdsUrl + encodeURIComponent(loc.household_id) + '">Open household</a>';
            L.marker([lat, lng]).bindPopup(popupHtml).addTo(markerLayer);
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [28, 28], maxZoom: 16 });
        }
        const countEl = document.getElementById('map-marker-count');
        if (countEl) {
            countEl.textContent = filtered.length + ' location' + (filtered.length === 1 ? '' : 's') + ' shown';
        }
        document.querySelectorAll('tbody tr[data-barangay-id]').forEach((tr) => {
            const rowBarangay = tr.getAttribute('data-barangay-id');
            tr.classList.toggle('d-none', Boolean(barangayId) && rowBarangay !== String(barangayId));
        });
    };

    if (canManage) {
        map.on('click', function (e) {
            const lat = e.latlng.lat.toFixed(6);
            const lng = e.latlng.lng.toFixed(6);
            const latInput = document.getElementById('map_latitude');
            const lngInput = document.getElementById('map_longitude');
            if (latInput) latInput.value = lat;
            if (lngInput) lngInput.value = lng;
            if (pickMarker) {
                pickMarker.setLatLng(e.latlng);
            } else {
                pickMarker = L.marker(e.latlng).addTo(map);
            }
            pickMarker.bindPopup('Selected: ' + lat + ', ' + lng).openPopup();
        });
    }

    document.getElementById('map-barangay-filter')?.addEventListener('change', function () {
        renderMarkers(this.value);
    });

    renderMarkers('');
})();
</script>
<?= $this->endSection(); ?>
