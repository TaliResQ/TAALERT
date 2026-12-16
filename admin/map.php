
<?php
session_start();

$current_page = 'map.php';

/*
|--------------------------------------------------------------------------
| TALIRESQ MAP MONITORING
|--------------------------------------------------------------------------
| PHP 7.4+
| Leaflet 1.9.4
| Supabase PostgreSQL
|--------------------------------------------------------------------------
*/

// Add your existing admin authentication guard here.
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Map Monitoring | TaliResQ</title>

    <link rel="stylesheet" href="assets/style.css?v=20261114i">
    <link rel="stylesheet" href="assets/map.css?v=20261217a">

    <link rel="icon" type="image/png" href="assets/log.png">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <link rel="stylesheet"
          href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        .map-page {
            padding: 25px;
        }

        .map-page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 22px;
        }

        .map-page-header .eyebrow {
            color: #16839a;
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 1.5px;
        }

        .map-page-header h1 {
            margin: 5px 0;
        }

        .map-header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .live-status {
            font-size: 12px;
            color: #16834b;
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .live-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #22a65b;
            display: inline-block;
            animation: livePulse 1.5s infinite;
        }

        @keyframes livePulse {
            50% { opacity: .35; }
        }

        .map-button {
            border: 0;
            border-radius: 7px;
            background: #123c58;
            color: white;
            padding: 10px 15px;
            cursor: pointer;
            font-weight: 600;
        }

        .map-button:hover {
            opacity: .88;
        }

        .secondary-button {
            background: #edf3f7;
            color: #23445b;
            border: 1px solid #dce5eb;
        }

        .map-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .summary-card {
            background: white;
            border: 1px solid #e5ebef;
            border-radius: 10px;
            padding: 17px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .summary-icon {
            width: 43px;
            height: 43px;
            border-radius: 10px;
            background: #e7f4f7;
            color: #147d92;
            display: grid;
            place-items: center;
            font-size: 19px;
        }

        .priority-icon {
            background: #fff0ed;
            color: #d34839;
        }

        .summary-card p {
            margin: 0 0 5px;
            font-size: 12px;
            color: #77848d;
        }

        .summary-card h2 {
            margin: 0;
            font-size: 22px;
        }

        .map-workspace {
            display: grid;
            grid-template-columns: 310px minmax(0, 1fr);
            gap: 17px;
            align-items: stretch;
        }

        .map-sidebar-panel,
        .map-main-panel {
            background: white;
            border: 1px solid #e5ebef;
            border-radius: 10px;
            overflow: hidden;
        }

        .map-sidebar-panel {
            max-height: 850px;
            overflow-y: auto;
        }

        .panel-heading {
            display: flex;
            justify-content: space-between;
            padding: 18px;
            border-bottom: 1px solid #edf0f2;
        }

        .panel-heading h2,
        .map-control-section h3 {
            margin: 0;
            font-size: 15px;
        }

        .panel-heading p,
        .panel-hint {
            color: #82909a;
            font-size: 11px;
            margin: 5px 0 0;
        }

        .map-control-section {
            padding: 16px;
            border-bottom: 1px solid #edf0f2;
        }

        .map-control-section label:not(.layer-toggle) {
            font-size: 12px;
            font-weight: 600;
        }

        .search-box {
            margin-top: 9px;
            border: 1px solid #dce4e9;
            border-radius: 7px;
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 0 10px;
        }

        .search-box input {
            border: 0;
            outline: none;
            width: 100%;
            padding: 11px 0;
            background: transparent;
        }

        .panel-button-row {
            display: flex;
            gap: 7px;
            margin-top: 10px;
        }

        .panel-button-row button {
            flex: 1;
            font-size: 11px;
            padding: 9px 5px;
        }

        .layer-toggle {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 16px;
            cursor: pointer;
            font-size: 12px;
        }

        .layer-toggle input {
            accent-color: #147d92;
        }

        .layer-toggle small {
            display: block;
            font-size: 10px;
            color: #89949b;
            margin-top: 3px;
        }

        .layer-swatch {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .incident-swatch { background: #c43b36; }
        .flood-swatch { background: #2584d4; }
        .landslide-swatch { background: #c48b32; }
        .places-swatch { background: #169b75; }

        .section-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .count-pill {
            background: #e8f2f5;
            color: #147d92;
            padding: 3px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .place-list,
        .incident-list {
            margin-top: 12px;
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .place-list-item,
        .incident-list-item {
            width: 100%;
            border: 1px solid #edf0f2;
            background: white;
            border-radius: 7px;
            padding: 10px;
            text-align: left;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            color: #314858;
        }

        .place-list-item:hover,
        .incident-list-item:hover {
            background: #f2f8fa;
            border-color: #bddbe2;
        }

        .incident-list-item-static {
            cursor: default;
        }

        .incident-item-indicator {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .priority-critical { background: #a91e2b; }
        .priority-high { background: #e05242; }
        .priority-moderate { background: #dc9a2e; }
        .priority-low { background: #24976d; }
        .priority-unknown { background: #82919a; }

        .incident-item-content {
            flex: 1;
            min-width: 0;
        }

        .incident-item-content > strong,
        .incident-item-content > small {
            display: block;
        }

        .incident-item-content > strong {
            font-size: 12px;
        }

        .incident-item-content > small {
            color: #87939a;
            font-size: 10px;
            margin-top: 4px;
        }

        .incident-item-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 6px;
        }

        .priority-badge {
            display: inline-block;
            color: white;
            font-size: 9px;
            padding: 3px 7px;
            border-radius: 12px;
        }

        .map-main-panel {
            min-width: 0;
        }

        .map-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 13px 17px;
            border-bottom: 1px solid #edf0f2;
        }

        .map-location-label {
            font-size: 13px;
            font-weight: 700;
            color: #25445b;
        }

        #map {
            height: 650px;
            width: 100%;
            z-index: 1;
        }

        .map-legend {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            padding: 13px 17px;
            font-size: 10px;
            color: #64737d;
        }

        .legend-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .incident-legend { background: #c43b36; }
        .flood-legend { background: #2584d4; }
        .landslide-legend { background: #c48b32; }
        .place-legend { background: #169b75; }

        .map-disclaimer {
            margin: 0;
            padding: 0 17px 15px;
            color: #85929b;
            font-size: 10px;
        }

        .empty-state {
            color: #89959c;
            font-size: 11px;
            padding: 10px;
        }

        .api-message {
            font-size: 10px;
            margin-top: 12px;
        }

        .success-message { color: #16834b; }
        .error-message { color: #c43b36; }

        .incident-popup {
            min-width: 210px;
            max-width: 280px;
            line-height: 1.5;
            font-size: 12px;
        }

        .incident-popup p {
            margin: 5px 0;
            overflow-wrap: anywhere;
        }

        .incident-popup a {
            color: #147d92;
            font-weight: 600;
        }

        @media (max-width: 1050px) {
            .map-workspace {
                grid-template-columns: 270px minmax(0, 1fr);
            }
        }

        @media (max-width: 800px) {
            .map-page {
                padding: 15px;
            }

            .map-page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .map-summary {
                grid-template-columns: 1fr;
            }

            .map-workspace {
                grid-template-columns: 1fr;
            }

            .map-sidebar-panel {
                max-height: 600px;
            }

            #map {
                height: 500px;
            }
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<main class="map-page">

    <header class="map-page-header">

        <div>
            <p class="eyebrow">TALIRESQ COMMAND CENTER</p>
            <h1 class="admin-page-title">Map Monitoring</h1>

            <p class="page-description">
                Monitor resident-reported incidents and available hazard layers.
            </p>
        </div>

        <div class="map-header-actions">

            <span class="live-status">
                <span class="live-dot"></span>
                Live incident monitoring
            </span>

            <button type="button" id="refreshIncidents" class="map-button">
                <i class="fa-solid fa-rotate-right"></i>
                Refresh
            </button>

        </div>

    </header>

    <!-- SUMMARY -->

    <section class="map-summary">

        <article class="summary-card">
            <span class="summary-icon">
                <i class="fa-solid fa-location-dot"></i>
            </span>

            <div>
                <p>Active incidents</p>
                <h2 id="activeIncidentCount">0</h2>
            </div>
        </article>

        <article class="summary-card">
            <span class="summary-icon priority-icon">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </span>

            <div>
                <p>High / critical priority</p>
                <h2 id="highPriorityCount">0</h2>
            </div>
        </article>

        <article class="summary-card">
            <span class="summary-icon">
                <i class="fa-solid fa-clock"></i>
            </span>

            <div>
                <p>Last updated</p>
                <h2 id="lastUpdated" style="font-size:15px">
                    Not yet updated
                </h2>
            </div>
        </article>

    </section>

    <!-- MAP WORKSPACE -->

    <section class="map-workspace">

        <aside class="map-sidebar-panel">

            <div class="panel-heading">
                <div>
                    <h2>Map controls</h2>
                    <p>Manage visible map information.</p>
                </div>

                <i class="fa-solid fa-sliders"></i>
            </div>

            <!-- SEARCH -->

            <div class="map-control-section">

                <label for="mapSearch">Search mapped places</label>

                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>

                    <input
                        type="search"
                        id="mapSearch"
                        placeholder="Search a place..."
                        autocomplete="off">
                </div>

                <div class="panel-button-row">

                    <button type="button"
                            id="showAllPlaces"
                            class="map-button secondary-button">
                        Show all
                    </button>

                    <button type="button"
                            id="resetMap"
                            class="map-button secondary-button">
                        Reset map
                    </button>

                </div>

            </div>

            <!-- LAYERS -->

            <div class="map-control-section">

                <h3>Map layers</h3>

                <label class="layer-toggle">
                    <input type="checkbox" id="toggleIncidents" checked>

                    <span class="layer-swatch incident-swatch"></span>

                    <span>
                        <strong>Reported incidents</strong>
                        <small>Active resident reports</small>
                    </span>
                </label>

                <label class="layer-toggle">
                    <input type="checkbox" id="toggleFlood">

                    <span class="layer-swatch flood-swatch"></span>

                    <span>
                        <strong>Flood susceptibility</strong>
                        <small>MGB / GeoRisk layer</small>
                    </span>
                </label>

                <label class="layer-toggle">
                    <input type="checkbox" id="toggleLandslide">

                    <span class="layer-swatch landslide-swatch"></span>

                    <span>
                        <strong>Landslide susceptibility</strong>
                        <small>MGB layer</small>
                    </span>
                </label>

                <label class="layer-toggle">
                    <input type="checkbox" id="togglePlaces" checked>

                    <span class="layer-swatch places-swatch"></span>

                    <span>
                        <strong>KMZ mapped places</strong>
                        <small>Talisay route map</small>
                    </span>
                </label>

            </div>

            <!-- PLACES -->

            <div class="map-control-section">

                <div class="section-title-row">
                    <h3>Mapped places</h3>
                    <span class="count-pill" id="placeCount">0</span>
                </div>

                <div id="placeList" class="place-list">
                    <p class="empty-state">Loading mapped places...</p>
                </div>

            </div>

            <!-- INCIDENTS -->

            <div class="map-control-section">

                <div class="section-title-row">
                    <h3>Active incidents</h3>
                    <span class="count-pill" id="incidentListCount">0</span>
                </div>

                <p class="panel-hint">
                    Select a report to view its location on the map.
                </p>

                <div id="incidentList" class="incident-list">
                    <p class="empty-state">Loading incidents...</p>
                </div>

                <p id="incidentApiMessage"
                   class="api-message"
                   role="status">
                    Connecting to incident service...
                </p>

            </div>

        </aside>

        <!-- MAIN MAP -->

        <div class="map-main-panel">

            <div class="map-toolbar">

                <div class="map-location-label">
                    <i class="fa-solid fa-map-location-dot"></i>
                    Talisay, Batangas
                </div>

                <button type="button"
                        id="fullscreenMap"
                        class="map-button secondary-button">

                    <i class="fa-solid fa-expand"></i>
                    Fullscreen

                </button>

            </div>

            <div id="map" aria-label="TaliResQ incident map"></div>

            <div class="map-legend">

                <strong>Legend</strong>

                <span>
                    <i class="legend-dot incident-legend"></i>
                    Reported incident
                </span>

                <span>
                    <i class="legend-dot flood-legend"></i>
                    Flood susceptibility
                </span>

                <span>
                    <i class="legend-dot landslide-legend"></i>
                    Landslide susceptibility
                </span>

                <span>
                    <i class="legend-dot place-legend"></i>
                    Mapped place
                </span>

            </div>

            <p class="map-disclaimer">
                Hazard overlays represent susceptibility information,
                not live hazard detection. Incident markers require valid
                latitude and longitude. Always verify reports before dispatching
                responders.
            </p>

        </div>

    </section>

</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script src="https://unpkg.com/leaflet-omnivore@0.3.4/leaflet-omnivore.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/esri-leaflet@3.0.14/dist/esri-leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    'use strict';

    /*
    |--------------------------------------------------------------------------
    | CONFIGURATION
    |--------------------------------------------------------------------------
    */

    const TALISAY_CENTER = [14.095, 121.018];
    const DEFAULT_ZOOM = 13;

    const KMZ_URL = 'mapping/talisay-route-map.kmz';

    const INCIDENT_API_URL = 'assets/live-incidents.php';

    const REFRESH_INTERVAL = 5000;

    /*
    |--------------------------------------------------------------------------
    | ELEMENTS
    |--------------------------------------------------------------------------
    */

    const incidentList = document.getElementById('incidentList');
    const placeList = document.getElementById('placeList');

    const incidentListCount =
        document.getElementById('incidentListCount');

    const incidentApiMessage =
        document.getElementById('incidentApiMessage');

    /*
    |--------------------------------------------------------------------------
    | MAP INITIALIZATION
    |--------------------------------------------------------------------------
    */

    if (!window.L) {
        alert('Leaflet could not be loaded.');
        return;
    }

    const map = L.map('map', {
        zoomControl: true,
        preferCanvas: true
    }).setView(TALISAY_CENTER, DEFAULT_ZOOM);

    const streetLayer = L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }
    ).addTo(map);

    const satelliteLayer = L.tileLayer(
        'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri'
        }
    );

    L.control.layers({
        'Street map': streetLayer,
        'Satellite imagery': satelliteLayer
    }).addTo(map);

    /*
    |--------------------------------------------------------------------------
    | HAZARD LAYERS
    |--------------------------------------------------------------------------
    */

    const floodLayer = L.esri
        ? L.esri.dynamicMapLayer({
            url: 'https://ulap-hazards.georisk.gov.ph/arcgis/rest/services/MGBPublic/Flood/MapServer',
            opacity: 0.45,
            layers: [0]
        })
        : null;

    const landslideLayer = L.esri
        ? L.esri.dynamicMapLayer({
            url: 'https://controlmap.mgb.gov.ph/arcgis/rest/services/GeospatialDataInventory_Public/GDI_Detailed_Rain_induced_Landslide_Susceptibility_Public/MapServer',
            opacity: 0.45
        })
        : null;

    /*
    |--------------------------------------------------------------------------
    | INCIDENT LAYER
    |--------------------------------------------------------------------------
    */

    const incidentLayer = L.layerGroup().addTo(map);

    const incidentMarkers = new Map();

    let currentIncidents = [];
    let allPlaces = [];
    let placeLayer = null;
    let refreshInProgress = false;
    let refreshTimer = null;

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    function safeText(value, fallback = 'Not specified') {

        if (
            value === null ||
            value === undefined ||
            String(value).trim() === ''
        ) {
            return fallback;
        }

        return String(value);
    }

    function escapeHtml(value) {

        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[character]));
    }

    function normalizePriority(priority) {
        return safeText(priority, 'Unspecified').toLowerCase();
    }

    function priorityClass(priority) {

        const value = normalizePriority(priority);

        if (value.includes('critical') || value.includes('extreme')) {
            return 'priority-critical';
        }

        if (value.includes('high') || value.includes('severe')) {
            return 'priority-high';
        }

        if (value.includes('medium') || value.includes('moderate')) {
            return 'priority-moderate';
        }

        if (value.includes('low')) {
            return 'priority-low';
        }

        return 'priority-unknown';
    }

    function isHighPriority(priority) {

        const value = normalizePriority(priority);

        return value.includes('critical') ||
               value.includes('extreme') ||
               value.includes('high') ||
               value.includes('severe');
    }

    function validCoordinates(latitude, longitude) {

        if (
            latitude === null ||
            latitude === undefined ||
            longitude === null ||
            longitude === undefined
        ) {
            return false;
        }

        const lat = Number(latitude);
        const lng = Number(longitude);

        return Number.isFinite(lat) &&
               Number.isFinite(lng) &&
               lat >= -90 &&
               lat <= 90 &&
               lng >= -180 &&
               lng <= 180 &&
               !(lat === 0 && lng === 0);
    }

    function formatDate(value) {

        if (!value) {
            return 'Date not available';
        }

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) {
            return safeText(value);
        }

        return date.toLocaleString('en-PH', {
            dateStyle: 'medium',
            timeStyle: 'short'
        });
    }

    /*
    |--------------------------------------------------------------------------
    | SUMMARY CARDS
    |--------------------------------------------------------------------------
    */

    function updateSummary(incidents) {

        document.getElementById('activeIncidentCount').textContent =
            incidents.length;

        document.getElementById('highPriorityCount').textContent =
            incidents.filter(item =>
                isHighPriority(item.priority_level)
            ).length;

        document.getElementById('lastUpdated').textContent =
            new Date().toLocaleTimeString('en-PH', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
    }

    /*
    |--------------------------------------------------------------------------
    | INCIDENT POPUP
    |--------------------------------------------------------------------------
    */

    function incidentPopup(incident) {

        const photo = incident.photo_url
            ? `<p>
                <a href="${escapeHtml(incident.photo_url)}"
                   target="_blank"
                   rel="noopener noreferrer">
                   <i class="fa-solid fa-image"></i>
                   View submitted photo
                </a>
               </p>`
            : '';

        return `
            <div class="incident-popup">

                <strong>
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    ${escapeHtml(safeText(incident.category, 'Incident'))}
                </strong>

                <hr>

                <p>
                    <b>Report ID:</b>
                    ${escapeHtml(safeText(incident.report_id, incident.id))}
                </p>

                <p>
                    <b>Location:</b>
                    ${escapeHtml(safeText(incident.location))}
                </p>

                <p>
                    <b>Description:</b>
                    ${escapeHtml(safeText(incident.description))}
                </p>

                <p>
                    <b>Priority:</b>
                    ${escapeHtml(safeText(incident.priority_level))}
                </p>

                <p>
                    <b>Status:</b>
                    ${escapeHtml(safeText(incident.report_status, 'Active'))}
                </p>

                <p>
                    <b>Date reported:</b>
                    ${escapeHtml(formatDate(incident.created_at))}
                </p>

                ${photo}

            </div>
        `;
    }

    /*
    |--------------------------------------------------------------------------
    | RENDER INCIDENT MARKERS
    |--------------------------------------------------------------------------
    */

    function renderIncidents(incidents) {

        currentIncidents = incidents;

        incidentLayer.clearLayers();
        incidentMarkers.clear();

        incidents.forEach(incident => {

            if (!validCoordinates(
                incident.latitude,
                incident.longitude
            )) {
                return;
            }

            const lat = Number(incident.latitude);
            const lng = Number(incident.longitude);

            const highPriority =
                isHighPriority(incident.priority_level);

            const marker = L.circleMarker([lat, lng], {

                radius: highPriority ? 10 : 8,

                color: '#ffffff',

                weight: 2,

                fillColor: highPriority
                    ? '#c62828'
                    : '#147d92',

                fillOpacity: 0.95

            });

            marker.bindPopup(incidentPopup(incident));

            marker.addTo(incidentLayer);

            incidentMarkers.set(
                String(incident.id),
                marker
            );

        });

        updateSummary(incidents);

        renderIncidentList(incidents);
    }

    /*
    |--------------------------------------------------------------------------
    | INCIDENT LIST
    |--------------------------------------------------------------------------
    */

    function renderIncidentList(incidents) {

        incidentList.replaceChildren();

        incidentListCount.textContent = incidents.length;

        if (incidents.length === 0) {

            incidentList.innerHTML = `
                <p class="empty-state">
                    No active resident incident reports found.
                </p>
            `;

            return;
        }

        incidents.forEach(incident => {

            const hasCoordinates = validCoordinates(
                incident.latitude,
                incident.longitude
            );

            const item = document.createElement(
                hasCoordinates ? 'button' : 'article'
            );

            if (hasCoordinates) {
                item.type = 'button';
            }

            item.className = hasCoordinates
                ? 'incident-list-item'
                : 'incident-list-item incident-list-item-static';

            const title = safeText(incident.category, 'Incident');

            const location = safeText(
                incident.location,
                'Location not specified'
            );

            const priority = safeText(
                incident.priority_level,
                'Unspecified'
            );

            item.innerHTML = `

                <span class="incident-item-indicator ${priorityClass(priority)}"></span>

                <span class="incident-item-content">

                    <strong>${escapeHtml(title)}</strong>

                    <small>${escapeHtml(location)}</small>

                    <span class="incident-item-meta">

                        <span class="priority-badge ${priorityClass(priority)}">
                            ${escapeHtml(priority)}
                        </span>

                        <small>
                            ${escapeHtml(safeText(incident.report_status, 'Active'))}
                        </small>

                    </span>

                    <small>
                        ${escapeHtml(formatDate(incident.created_at))}
                    </small>

                </span>

                ${hasCoordinates
                    ? '<i class="fa-solid fa-chevron-right"></i>'
                    : '<small>No coordinates</small>'}

            `;

            if (hasCoordinates) {

                item.addEventListener('click', function () {

                    const marker = incidentMarkers.get(
                        String(incident.id)
                    );

                    if (!marker) return;

                    map.flyTo(marker.getLatLng(), 17, {
                        duration: 0.6
                    });

                    marker.openPopup();

                });

            }

            incidentList.appendChild(item);

        });
    }

    /*
    |--------------------------------------------------------------------------
    | FETCH LIVE INCIDENTS
    |--------------------------------------------------------------------------
    */

    async function loadIncidents() {

        if (refreshInProgress) return;

        refreshInProgress = true;

        try {

            const response = await fetch(INCIDENT_API_URL, {

                method: 'GET',

                cache: 'no-store',

                headers: {
                    'Accept': 'application/json'
                }

            });

            if (!response.ok) {
                throw new Error(
                    'HTTP error: ' + response.status
                );
            }

            const result = await response.json();

            if (
                !result.success ||
                !Array.isArray(result.data)
            ) {
                throw new Error(
                    result.message || 'Invalid incident response.'
                );
            }

            /*
             * Safety filter:
             * Never display records already marked resolved.
             */

            const activeIncidents = result.data.filter(incident => {

                return incident.resolved_at === null ||
                       incident.resolved_at === undefined;

            });

            renderIncidents(activeIncidents);

            incidentApiMessage.textContent =
                `Connected. ${activeIncidents.length} active incident(s) retrieved.`;

            incidentApiMessage.className =
                'api-message success-message';

        } catch (error) {

            console.error('Incident API error:', error);

            incidentApiMessage.textContent =
                'Unable to load incidents. Check the database connection and API path.';

            incidentApiMessage.className =
                'api-message error-message';

        } finally {

            refreshInProgress = false;

        }
    }

    /*
    |--------------------------------------------------------------------------
    | KMZ MAPPED PLACES
    |--------------------------------------------------------------------------
    */

    function getFeatureName(layer) {

        const properties = layer.feature?.properties || {};

        const keys = [
            'name',
            'Name',
            'NAME',
            'description',
            'Description',
            'title',
            'Title'
        ];

        for (const key of keys) {

            if (
                properties[key] &&
                String(properties[key]).trim()
            ) {
                return String(properties[key]).trim();
            }

        }

        return 'Mapped place';
    }

    function renderPlaces(searchTerm = '') {

        placeList.replaceChildren();

        const filtered = allPlaces.filter(place => {

            return place.name
                .toLowerCase()
                .includes(searchTerm.toLowerCase());

        });

        document.getElementById('placeCount').textContent =
            filtered.length;

        if (!filtered.length) {

            placeList.innerHTML = `
                <p class="empty-state">
                    No matching mapped places found.
                </p>
            `;

            return;
        }

        filtered.forEach(place => {

            const button = document.createElement('button');

            button.type = 'button';

            button.className = 'place-list-item';

            button.innerHTML = `
                <i class="fa-solid fa-location-dot"></i>
                <span>${escapeHtml(place.name)}</span>
                <i class="fa-solid fa-chevron-right"></i>
            `;

            button.addEventListener('click', function () {

                if (place.bounds && place.bounds.isValid()) {

                    map.fitBounds(place.bounds, {
                        padding: [30, 30],
                        maxZoom: 17
                    });

                } else if (place.center) {

                    map.flyTo(place.center, 16);

                }

                place.layer?.openPopup?.();

            });

            placeList.appendChild(button);

        });
    }

    async function loadKmz() {

        if (
            !window.JSZip ||
            !window.omnivore?.kml?.parse
        ) {

            placeList.innerHTML = `
                <p class="empty-state">
                    KMZ loader could not be initialized.
                </p>
            `;

            return;
        }

        try {

            const response = await fetch(KMZ_URL, {
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error('KMZ file not found.');
            }

            const archive = await JSZip.loadAsync(
                await response.arrayBuffer()
            );

            const kmlFile = Object.values(archive.files).find(file => {

                return !file.dir && /\.kml$/i.test(file.name);

            });

            if (!kmlFile) {
                throw new Error('No KML document found in KMZ.');
            }

            const kmlText = await kmlFile.async('text');

            placeLayer = omnivore.kml.parse(kmlText);

            placeLayer.addTo(map);

            allPlaces = [];

            placeLayer.eachLayer(layer => {

                const name = getFeatureName(layer);

                layer.bindPopup(
                    `<strong>${escapeHtml(name)}</strong>`
                );

                const bounds =
                    typeof layer.getBounds === 'function'
                        ? layer.getBounds()
                        : null;

                let center = null;

                if (bounds && bounds.isValid()) {

                    center = bounds.getCenter();

                } else if (typeof layer.getLatLng === 'function') {

                    center = layer.getLatLng();

                }

                allPlaces.push({
                    name,
                    layer,
                    bounds,
                    center
                });

            });

            renderPlaces();

            if (allPlaces.length > 0) {

                const bounds = placeLayer.getBounds();

                if (bounds.isValid()) {

                    map.fitBounds(bounds, {
                        padding: [20, 20]
                    });

                }

            }

        } catch (error) {

            console.error('KMZ loading error:', error);

            placeList.innerHTML = `
                <p class="empty-state">
                    Could not load mapping/talisay-route-map.kmz.
                    Check that the file exists.
                </p>
            `;

        }
    }

    /*
    |--------------------------------------------------------------------------
    | MAP LAYER CONTROLS
    |--------------------------------------------------------------------------
    */

    function setOverlay(layer, enabled) {

        if (!layer) return;

        if (enabled) {

            layer.addTo(map);

        } else {

            map.removeLayer(layer);

        }
    }

    document.getElementById('toggleIncidents')
        .addEventListener('change', function () {

            setOverlay(incidentLayer, this.checked);

        });

    document.getElementById('toggleFlood')
        .addEventListener('change', function () {

            if (!floodLayer) {

                alert('Flood layer is unavailable.');

                this.checked = false;

                return;
            }

            setOverlay(floodLayer, this.checked);

        });

    document.getElementById('toggleLandslide')
        .addEventListener('change', function () {

            if (!landslideLayer) {

                alert('Landslide layer is unavailable.');

                this.checked = false;

                return;
            }

            setOverlay(landslideLayer, this.checked);

        });

    document.getElementById('togglePlaces')
        .addEventListener('change', function () {

            if (placeLayer) {
                setOverlay(placeLayer, this.checked);
            }

        });

    /*
    |--------------------------------------------------------------------------
    | SEARCH AND RESET
    |--------------------------------------------------------------------------
    */

    document.getElementById('mapSearch')
        .addEventListener('input', function () {

            renderPlaces(this.value.trim());

        });

    document.getElementById('showAllPlaces')
        .addEventListener('click', function () {

            if (placeLayer && placeLayer.getBounds().isValid()) {

                map.fitBounds(placeLayer.getBounds(), {
                    padding: [25, 25]
                });

            } else {

                map.setView(TALISAY_CENTER, DEFAULT_ZOOM);

            }

        });

    document.getElementById('resetMap')
        .addEventListener('click', function () {

            map.setView(TALISAY_CENTER, DEFAULT_ZOOM);

            document.getElementById('mapSearch').value = '';

            renderPlaces();

        });

    /*
    |--------------------------------------------------------------------------
    | MANUAL REFRESH
    |--------------------------------------------------------------------------
    */

    document.getElementById('refreshIncidents')
        .addEventListener('click', loadIncidents);

    /*
    |--------------------------------------------------------------------------
    | FULLSCREEN
    |--------------------------------------------------------------------------
    */

    document.getElementById('fullscreenMap')
        .addEventListener('click', async function () {

            const workspace =
                document.querySelector('.map-main-panel');

            try {

                if (!document.fullscreenElement) {

                    await workspace.requestFullscreen();

                } else {

                    await document.exitFullscreen();

                }

            } catch (error) {

                console.error('Fullscreen error:', error);

            }

            setTimeout(function () {
                map.invalidateSize();
            }, 250);

        });

    document.addEventListener('fullscreenchange', function () {

        setTimeout(function () {
            map.invalidateSize();
        }, 250);

    });

    /*
    |--------------------------------------------------------------------------
    | INITIALIZE
    |--------------------------------------------------------------------------
    */

    loadKmz();

    loadIncidents();

    // Automatically retrieve database changes every five seconds.
    refreshTimer = window.setInterval(
        loadIncidents,
        REFRESH_INTERVAL
    );

    setTimeout(function () {
        map.invalidateSize();
    }, 300);

});
</script>

</body>
</html>
