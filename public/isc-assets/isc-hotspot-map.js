(function () {
  var mapEl = document.getElementById("map");
  if (!mapEl || !window.L) {
    return;
  }

  var boundariesUrl = mapEl.getAttribute("data-boundaries-url") || "";
  var overlayUrl = mapEl.getAttribute("data-overlay-url") || "";
  var pobUrl = mapEl.getAttribute("data-pob-url") || "";
  var pobExportUrl = mapEl.getAttribute("data-pob-export-url") || "";
  var postEventUrl = mapEl.getAttribute("data-post-event-url") || "";
  var postEventTrailUrl = mapEl.getAttribute("data-post-event-trail-url") || "";
  var postEventExportUrl = mapEl.getAttribute("data-post-event-export-url") || "";
  var cctvUrl = mapEl.getAttribute("data-cctv-url") || "";
  var cctvExportUrl = mapEl.getAttribute("data-cctv-export-url") || "";
  var mapsInterventionsUrl = mapEl.getAttribute("data-maps-interventions-url") || "";
  var mapsInterventionsExportUrl = mapEl.getAttribute("data-maps-interventions-export-url") || "";
  var mapsHazardReportsUrl = mapEl.getAttribute("data-maps-hazard-reports-url") || "";
  var mapsHazardReportsListUrl = mapEl.getAttribute("data-maps-hazard-reports-list-url") || "";
  var mapsHazardReportsListExportUrl = mapEl.getAttribute("data-maps-hazard-reports-list-export-url") || "";
  var mapsHazardReportsHistoricalUrl = mapEl.getAttribute("data-maps-hazard-reports-historical-url") || "";
  var mapsHazardReportsHistoricalExportUrl = mapEl.getAttribute("data-maps-hazard-reports-historical-export-url") || "";
  var mapsHazardEmployeesUrl = mapEl.getAttribute("data-maps-hazard-employees-url") || "";
  var mapsHazardSysUserUrl = mapEl.getAttribute("data-maps-hazard-sysuser-url") || "";
  var mapsHazardLokasiUrl = mapEl.getAttribute("data-maps-hazard-lokasi-url") || "";
  var mapsHazardDetailLokasiUrl = mapEl.getAttribute("data-maps-hazard-detail-lokasi-url") || "";
  var mapsHazardPjaBcUrl = mapEl.getAttribute("data-maps-hazard-pja-bc-url") || "";
  var mapsHazardPjaMitraUrl = mapEl.getAttribute("data-maps-hazard-pja-mitra-url") || "";
  var interventionsUrl = mapEl.getAttribute("data-interventions-url") || "";

  var listEl = document.getElementById("zone-list");
  var countEl = document.getElementById("gm-count");
  var loadingEl = document.getElementById("map-loading");
  var liveStatus = document.getElementById("gm-status");
  var panel = document.getElementById("gm-panel");
  var resultsEl = document.getElementById("gm-results");
  var placeEl = document.getElementById("gm-place");
  var placeTitle = document.getElementById("gm-place-title");
  var placeSub = document.getElementById("gm-place-sub");
  var placeHero = document.getElementById("gm-place-hero");
  var placeFacts = document.getElementById("gm-place-facts");
  var placeData = document.getElementById("gm-place-data");
  var searchInput = document.getElementById("gm-search-input");
  var searchClear = document.getElementById("gm-search-clear");
  var layersBtn = document.getElementById("gm-layers-btn");
  var layersPop = document.getElementById("gm-layers-pop");
  var layersThumb = document.getElementById("gm-layers-thumb");
  var saveLabel = document.getElementById("gm-save-label");
  var toastEl = document.getElementById("gm-toast");
  var toastTimer = 0;

  var scope = "semua";
  var query = "";
  var listMode = "all";
  var railView = "home";
  var showOps = true;
  var showBesigma = true;
  var showPeople = true;
  var showHazard = true;
  var showCctv = false;
  var showLabels = true;
  var selected = null;
  var recents = [];
  var saved = loadSaved();
  var iupkLayers = [];
  var besigmaGeo = { type: "FeatureCollection", features: [] };
  var besigmaRecords = [];
  var overlay = { violations: [], entries: [] };
  var pobPeople = [];
  var pobSource = "demo";
  var peopleByKey = {};
  var pobCheckins = [];
  var pobReconcile = {};
  var pobSummary = {};
  var hudSite = "";
  var rosterFilter = { type: "", site: "", safety: "", kind: "" };
  var postEventDate = "";
  var postEventQuery = "";
  var postEventTimer = 0;
  var postEventAbort = null;
  var personTrailAbort = null;
  var postEventKind = "";
  var postEventEntries = [];
  var cctvCameras = [];
  var cctvById = {};
  var cctvSummary = null;
  var cctvSite = "";
  var cctvStatus = "";
  var cctvQuery = "";
  var cctvTimer = 0;
  var ivTasks = [];
  var ivSummary = null;
  var ivTypes = [];
  var ivTypeLabels = {};
  var ivCanCreate = false;
  var ivEntity = "";
  var ivStatus = "";
  var ivKind = "";
  var ivSite = "";
  var ivQuery = "";
  var ivTimer = 0;
  var ivFocusId = 0;
  var ivKnownTaskIds = null;
  var ivSoundMuted = false;
  try {
    ivSoundMuted = window.localStorage.getItem("isc_maps_iv_sound_muted") === "1";
  } catch (err) {
    ivSoundMuted = false;
  }
  var hrReports = [];
  var hrSummary = null;
  var histReports = [];
  var histSummary = null;
  var histStatusLabels = {};
  var histStatus = "";
  var histQuery = "";
  var histTimer = 0;
  var trailLayer = L.layerGroup();

  var sgiAttribution = mapEl.getAttribute("data-wmts-attribution") || "Drone Imagery © SGI";
  var wmtsProxyUrl = mapEl.getAttribute("data-wmts-proxy-url") || "";
  var wmsUrl = mapEl.getAttribute("data-wms-url") || "";
  var wmsLayerName = mapEl.getAttribute("data-wms-layer") || "basemap:basemap_allsite";
  var satUrl = "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}";
  var satOpts = {
    attribution: "Tiles © Esri",
    maxZoom: 22,
    maxNativeZoom: 18,
    minZoom: 5
  };
  var satUnderlay = L.tileLayer(satUrl, satOpts);
  var osm = L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: "© OpenStreetMap",
    maxZoom: 22,
    maxNativeZoom: 19,
    minZoom: 5
  });
  var dark = L.tileLayer("https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png", {
    attribution: "© OpenStreetMap © CARTO",
    maxZoom: 22,
    maxNativeZoom: 18,
    minZoom: 5
  });
  var sgiOpts = {
    attribution: sgiAttribution,
    maxZoom: 22,
    maxNativeZoom: 22,
    minZoom: 5,
    opacity: 1,
    tms: false,
    pane: "sgi",
    className: "sgi-overlay"
  };
  var sgiOverlay = wmtsProxyUrl
    ? L.tileLayer(wmtsProxyUrl, sgiOpts)
    : (wmsUrl ? L.tileLayer.wms(wmsUrl, Object.assign({}, sgiOpts, {
      layers: wmsLayerName,
      format: "image/png",
      transparent: true,
      version: "1.1.1",
      uppercase: true,
      tiled: true
    })) : null);
  var basemaps = { sgi: satUnderlay, map: osm, dark: dark };

  var map = L.map("map", {
    center: [2.08, 117.42],
    zoom: 10,
    minZoom: 5,
    maxZoom: 22,
    layers: [satUnderlay],
    zoomControl: false,
    attributionControl: true
  });

  L.control.scale({ imperial: false, position: "bottomright" }).addTo(map);

  map.createPane("sgi");
  map.getPane("sgi").style.zIndex = 350;
  if (sgiOverlay) {
    sgiOverlay.addTo(map);
  }

  map.createPane("iupk");
  map.getPane("iupk").style.zIndex = 450;
  map.createPane("hazard");
  map.getPane("hazard").style.zIndex = 470;
  map.createPane("violation");
  map.getPane("violation").style.zIndex = 485;
  map.createPane("cctv");
  map.getPane("cctv").style.zIndex = 580;
  map.createPane("people");
  map.getPane("people").style.zIndex = 620;
  map.createPane("trail");
  map.getPane("trail").style.zIndex = 630;
  map.createPane("labels");
  map.getPane("labels").style.zIndex = 650;
  map.getPane("labels").style.pointerEvents = "none";
  if (map.getPane("popupPane")) {
    map.getPane("popupPane").style.zIndex = 850;
  }

  var iupkRenderer = L.canvas({ pane: "iupk", padding: 0.8 });
  var cctvRenderer = L.canvas({ pane: "cctv", padding: 0.4 });
  var labelsLayer = L.layerGroup();
  var peopleLayer = L.layerGroup();
  var cctvLayer = L.layerGroup();
  trailLayer.addTo(map);
  var violationFocusLayer = L.geoJSON(null, {
    pane: "violation",
    style: function (feature) {
      var kind = ((feature && feature.properties) || {}).hazard_kind || "";
      var color = kind === "employee_competence" ? "#e37400" : (kind === "unit_danger" ? "#7627bb" : "#c5221f");
      return { color: color, weight: 4, fillColor: color, fillOpacity: 0.4 };
    },
    onEachFeature: function (feature, layer) {
      var p = feature.properties || {};
      layer.bindTooltip("Zona dilanggar: " + (p.name || p.code || "Besigma"), {
        permanent: true,
        direction: "center",
        className: "iupk-tip gm-violation-zone-tip"
      });
    }
  });
  var hazardLayer = L.geoJSON(null, {
    pane: "hazard",
    style: function (feature) {
      var kind = ((feature && feature.properties) || {}).hazard_kind || "";
      var color = kind === "employee_competence" ? "#e37400" : (kind === "unit_danger" ? "#7627bb" : "#c5221f");
      return { color: color, weight: 2, fillColor: color, fillOpacity: 0.28 };
    },
    onEachFeature: function (feature, layer) {
      var p = feature.properties || {};
      var title = p.hazard_kind_label || p.name || "Zona berbahaya";
      layer.bindTooltip(title, { sticky: true, className: "iupk-tip" });
      layer.on("click", function () {
        openPlace({
          kind: "hazard",
          title: p.name || "Zona berbahaya",
          meta: [p.aktivitas, p.hazard_kind_label || p.risk_name].filter(Boolean).join(" · ") || "Zona bahaya",
          badge: p.hazard_kind_label || "UNSAFE",
          props: p,
          layer: layer
        });
      });
    }
  });

  function iupkStyle() {
    return { color: "#d4ff7a", weight: 3, fillColor: "#7cb342", fillOpacity: 0.2 };
  }

  function iupkHover() {
    return { color: "#fff59d", weight: 4.5, fillColor: "#9ccc65", fillOpacity: 0.32 };
  }

  function iupkSelected() {
    return { color: "#1a73e8", weight: 5, fillColor: "#1a73e8", fillOpacity: 0.28 };
  }

  var opsLayer = L.geoJSON(window.IUPK_BOUNDARY || { type: "FeatureCollection", features: [] }, {
    pane: "iupk",
    renderer: iupkRenderer,
    style: iupkStyle,
    onEachFeature: function (feature, layer) {
      var p = feature.properties || {};
      var luas = formatHa(p.Luas);
      var title = [p.Site, p.Layer].filter(Boolean).join(" · ");
      layer.bindTooltip((title || "Konsesi IUPK") + (luas ? " · " + luas : ""), { sticky: true, className: "iupk-tip" });
      layer.on("click", function () {
        openPlace(itemFromIupk(feature, layer));
      });
      layer.on("mouseover", function () {
        if (!selected || selected.layer !== layer) {
          layer.setStyle(iupkHover());
        }
      });
      layer.on("mouseout", function () {
        paintSelection();
      });
      iupkLayers.push({ feature: feature, layer: layer });
    }
  });

  function besigmaColor(props) {
    return props.risk_color || props.status_color || "#1a73e8";
  }

  function besigmaStyle(feature) {
    var color = besigmaColor((feature && feature.properties) || {});
    return {
      color: color,
      weight: 2.5,
      fillColor: color,
      fillOpacity: 0.22
    };
  }

  var besigmaLayer = L.geoJSON({ type: "FeatureCollection", features: [] }, {
    style: besigmaStyle,
    pointToLayer: function (feature, latlng) {
      var color = besigmaColor((feature && feature.properties) || {});
      return L.circleMarker(latlng, { radius: 8, color: color, fillColor: color, fillOpacity: 0.9, weight: 2 });
    },
    onEachFeature: function (feature, layer) {
      var item = itemFromBesigma(feature.properties || {}, layer);
      layer.bindTooltip(item.title, { sticky: true, className: "iupk-tip" });
      layer.on("click", function () {
        openPlace(item);
      });
    }
  });

  opsLayer.addTo(map);

  function loadSaved() {
    try {
      return JSON.parse(localStorage.getItem("isc-maps-saved") || "[]");
    } catch (e) {
      return [];
    }
  }

  function persistSaved() {
    localStorage.setItem("isc-maps-saved", JSON.stringify(saved.slice(0, 40)));
    if (railView === "saved") {
      paintSavedView();
    }
  }

  function hideLoading() {
    if (loadingEl) {
      loadingEl.hidden = true;
    }
  }

  function formatHa(value) {
    if (value == null || value === "") {
      return "";
    }
    return Number(value).toLocaleString("id-ID", { maximumFractionDigits: 0 }) + " ha";
  }

  function formatDuration(seconds) {
    var n = Number(seconds);
    if (!isFinite(n) || n < 0) {
      return "—";
    }
    var m = Math.floor(n / 60);
    var s = Math.floor(n % 60);
    if (m >= 60) {
      var h = Math.floor(m / 60);
      m = m % 60;
      return h + "j " + m + "m";
    }
    return m + "m " + s + "d";
  }

  function fitOps() {
    if (opsLayer.getLayers().length) {
      map.fitBounds(opsLayer.getBounds(), { padding: [56, 56] });
    }
  }

  function esc(value) {
    return String(value == null || value === "" ? "—" : value)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function toast(message) {
    if (!toastEl) {
      return;
    }
    toastEl.textContent = message;
    toastEl.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(function () {
      toastEl.hidden = true;
    }, 1800);
  }

  function itemKey(item) {
    if (item.kind === "person" && item.props && item.props.key) {
      return "person:" + item.props.key;
    }
    if (item.kind === "cctv" && item.props && item.props.id) {
      return "cctv:" + item.props.id;
    }
    return item.kind + ":" + item.title;
  }

  function itemFromIupk(feature, layer) {
    var p = feature.properties || {};
    return {
      kind: "iupk",
      title: p.Site || p.Layer || "IUPK",
      meta: [p.Layer, formatHa(p.Luas)].filter(Boolean).join(" · "),
      badge: p.Layer || "IUPK",
      props: p,
      layer: layer
    };
  }

  function siteCodeOf(record) {
    return String((record && (record.site_code || record.iupk_site_code)) || "");
  }

  function matchesHudSite(record) {
    return !hudSite || siteCodeOf(record) === hudSite;
  }

  function presenceLabel(person) {
    var presence = (person && person.presence) || "";
    if (presence === "in") {
      return "Dalam konsesi";
    }
    if (presence === "out") {
      return "Di luar konsesi";
    }
    return "Lokasi tidak diketahui";
  }

  function formatWhen(value) {
    if (!value) {
      return "";
    }
    var d = new Date(value);
    if (isNaN(d.getTime())) {
      return String(value);
    }
    return d.toLocaleString("id-ID", { day: "numeric", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" });
  }

  function dateFromTimestamp(value) {
    if (!value) {
      return todayIsoDate();
    }
    var match = String(value).match(/^(\d{4}-\d{2}-\d{2})/);
    if (match) {
      return match[1];
    }
    var d = new Date(value);
    if (isNaN(d.getTime())) {
      return todayIsoDate();
    }
    var m = String(d.getMonth() + 1).padStart(2, "0");
    var day = String(d.getDate()).padStart(2, "0");
    return d.getFullYear() + "-" + m + "-" + day;
  }

  function personPopupHtml(person) {
    var p = person || {};
    var safety = p.safety === "unsafe" ? (p.hazard_kind_label || "Unsafe") : (p.safety === "safe" ? "Safe" : "—");
    var gps = (p.lat && p.lng) ? (Number(p.lat).toFixed(5) + ", " + Number(p.lng).toFixed(5)) : "Tidak ada GPS";
    var stClass = "st" + (p.safety === "unsafe" ? " is-unsafe" : (p.presence === "out" ? " is-out" : ""));
    var where = [p.hazard_name, p.pit_name, p.iupk_site || p.site_label || p.site_code].filter(Boolean).join(" · ");
    var when = formatWhen(p.entered_at) || formatWhen(p.gps_updated_at);
    var action = p.violation_action || (p.safety === "unsafe" ? (p.hazard_kind_label || "Masuk zona berbahaya") : "");
    return "" +
      "<div class=\"gm-person-pop\">" +
      "<b>" + esc(p.name || p.sid || "Personel") + "</b>" +
      "<span class=\"meta\">" + esc([p.sid, p.company, p.job_title].filter(Boolean).join(" · ")) + "</span>" +
      "<span class=\"" + stClass + "\">" + esc(presenceLabel(p) + " · " + safety) + "</span>" +
      (action ? "<span class=\"act\">" + esc(action) + "</span>" : "") +
      (where ? "<span class=\"meta\">Di " + esc(where) + "</span>" : "") +
      (when ? "<span class=\"meta\">" + esc(when) + (p.besigma_status ? " · " + esc(p.besigma_status) : "") + "</span>" : "") +
      "<span class=\"meta\">GPS " + esc(gps) + "</span>" +
      "</div>";
  }

  function itemFromCheckin(row) {
    var p = row || {};
    return {
      kind: "person",
      title: p.name || p.sid || "Check-in",
      meta: [p.company, p.site_label || p.gate, "RFID"].filter(Boolean).join(" · "),
      badge: "IN",
      props: Object.assign({ presence: "in", safety: null }, p),
      layer: peopleByKey[p.key] || peopleByKey["sid:" + (p.sid || "")] || null
    };
  }

  function itemFromCctv(camera, layer) {
    var p = camera || {};
    return {
      kind: "cctv",
      title: p.name || p.no_cctv || "CCTV",
      meta: [p.no_cctv, p.site || p.site_code, p.company].filter(Boolean).join(" · "),
      badge: p.ok ? "LIVE" : "CCTV",
      props: p,
      layer: layer || cctvById[p.id] || null
    };
  }

  function itemFromPerson(person, layer) {
    var p = person || {};
    return {
      kind: "person",
      title: p.name || p.sid || "Personel",
      meta: [p.company, p.job_title, p.hazard_name || p.iupk_site || p.presence].filter(Boolean).join(" · "),
      badge: p.safety === "unsafe" ? (p.hazard_kind_label || "UNSAFE") : (p.presence === "in" ? "IN" : (p.stale ? "STALE" : "OUT")),
      props: p,
      layer: layer || peopleByKey[p.key] || null
    };
  }

  function itemFromBesigma(props, layer) {
    var p = props || {};
    return {
      kind: "besigma",
      title: p.name || p.title || p.code || p.label || ("Boundary #" + (p.id || "")),
      meta: [p.hazard_kind_label, p.status_name, p.type, p.site_label || p.site_code || p.site_name, p.pit_name].filter(Boolean).join(" · ") || "Besigma",
      badge: p.hazard_kind_label || p.status_name || p.type || "DB",
      props: p,
      layer: layer || layerForBesigmaId(p.id)
    };
  }

  function layerForBesigmaId(id) {
    if (id == null) {
      return null;
    }
    var found = null;
    besigmaLayer.eachLayer(function (layer) {
      if (found) {
        return;
      }
      var props = (layer.feature && layer.feature.properties) || {};
      if (String(props.id) === String(id)) {
        found = layer;
      }
    });
    return found;
  }

  function boundaryNameOf(props) {
    return String((props && (props.name || props.title || props.code)) || "").trim().toLowerCase();
  }

  function featureMatchesPerson(feature, person) {
    if (!feature || !person) {
      return false;
    }
    var props = feature.properties || {};
    var id = String(person.hazard_boundary_id || "");
    var name = String(person.hazard_name || "").trim().toLowerCase();
    if (id && String(props.id || "") === id) {
      return true;
    }
    var title = boundaryNameOf(props);
    return !!(name && title && (title === name || title.indexOf(name) !== -1 || name.indexOf(title) !== -1));
  }

  function findViolatedBoundaryFeature(person) {
    var found = null;
    function consider(layer) {
      if (found || !layer || !layer.feature) {
        return;
      }
      if (featureMatchesPerson(layer.feature, person) && layer.feature.geometry) {
        found = layer.feature;
      }
    }
    var byId = person && person.hazard_boundary_id ? layerForBesigmaId(person.hazard_boundary_id) : null;
    if (byId && byId.feature && byId.feature.geometry) {
      return byId.feature;
    }
    besigmaLayer.eachLayer(consider);
    if (found) {
      return found;
    }
    hazardLayer.eachLayer(consider);
    if (found) {
      return found;
    }
    ((besigmaGeo && besigmaGeo.features) || []).forEach(function (feature) {
      if (!found && featureMatchesPerson(feature, person) && feature.geometry) {
        found = feature;
      }
    });
    return found;
  }

  function clearViolatedBoundary() {
    violationFocusLayer.clearLayers();
    if (map.hasLayer(violationFocusLayer)) {
      map.removeLayer(violationFocusLayer);
    }
  }

  function fitViolationContext(extraLayer) {
    var bounds = null;
    function extend(layer) {
      if (!layer) {
        return;
      }
      if (layer.getBounds) {
        var b = layer.getBounds();
        if (b && b.isValid && b.isValid()) {
          bounds = bounds ? bounds.extend(b) : b;
        }
      } else if (layer.getLatLng) {
        var ll = layer.getLatLng();
        bounds = bounds ? bounds.extend(ll) : L.latLngBounds(ll, ll);
      }
    }
    violationFocusLayer.eachLayer(extend);
    extend(extraLayer);
    if (selected && selected.layer) {
      extend(selected.layer);
    }
    if (bounds && bounds.isValid && bounds.isValid()) {
      map.fitBounds(bounds, { padding: [64, 64], maxZoom: 16 });
    }
  }

  function focusViolatedBoundary(person) {
    clearViolatedBoundary();
    if (!person || (!person.hazard_boundary_id && !person.hazard_name)) {
      return false;
    }
    var feature = findViolatedBoundaryFeature(person);
    if (!feature || !feature.geometry) {
      toast("Polygon zona " + (person.hazard_name || "Besigma") + " belum ada di data peta.");
      return false;
    }
    violationFocusLayer.addData(feature);
    violationFocusLayer.addTo(map);
    fitViolationContext(null);
    return true;
  }

  function allItems() {
    var items = [];
    iupkLayers.forEach(function (entry) {
      items.push(itemFromIupk(entry.feature, entry.layer));
    });
    var source = besigmaRecords.length ? besigmaRecords : (besigmaGeo.features || []).map(function (feature) {
      return feature.properties || {};
    });
    source.forEach(function (props) {
      items.push(itemFromBesigma(props, layerForBesigmaId(props.id)));
    });
    pobPeople.forEach(function (person) {
      items.push(itemFromPerson(person, peopleByKey[person.key]));
    });
    if (showCctv && railView === "cctv") {
      cctvCameras.forEach(function (camera) {
        if (!matchesHudSite(camera)) {
          return;
        }
        items.push(itemFromCctv(camera, cctvById[camera.id]));
      });
    }
    return items;
  }

  function visibleItems() {
    var q = query.trim().toLowerCase();
    if (listMode === "roster") {
      return rosterItems().filter(function (item) {
        if (!q) {
          return true;
        }
        return (item.title + " " + item.meta + " " + item.badge).toLowerCase().indexOf(q) !== -1;
      });
    }
    return allItems().filter(function (item) {
      if (scope === "iupk" && item.kind !== "iupk") {
        return false;
      }
      if (scope === "besigma" && item.kind !== "besigma") {
        return false;
      }
      if (scope === "people" && item.kind !== "person") {
        return false;
      }
      if (item.kind === "cctv" && (!showCctv || (scope !== "semua" && scope !== "cctv"))) {
        return false;
      }
      if (listMode === "saved" && saved.indexOf(itemKey(item)) === -1) {
        return false;
      }
      if (listMode === "recents" && recents.indexOf(itemKey(item)) === -1) {
        return false;
      }
      if (!q) {
        return true;
      }
      return (item.title + " " + item.meta + " " + item.badge).toLowerCase().indexOf(q) !== -1;
    });
  }

  function applyScope() {
    if (showOps && (scope === "semua" || scope === "iupk")) {
      if (!map.hasLayer(opsLayer)) {
        opsLayer.addTo(map);
      }
    } else if (map.hasLayer(opsLayer)) {
      map.removeLayer(opsLayer);
    }

    if (showBesigma && (scope === "semua" || scope === "besigma")) {
      if (!map.hasLayer(besigmaLayer)) {
        besigmaLayer.addTo(map);
      }
    } else if (map.hasLayer(besigmaLayer)) {
      map.removeLayer(besigmaLayer);
    }

    if (showPeople && (scope === "semua" || scope === "people")) {
      if (!map.hasLayer(peopleLayer)) {
        peopleLayer.addTo(map);
      }
    } else if (map.hasLayer(peopleLayer)) {
      map.removeLayer(peopleLayer);
    }

    if (showHazard && (scope === "semua" || scope === "people" || scope === "iupk")) {
      if (!map.hasLayer(hazardLayer)) {
        hazardLayer.addTo(map);
      }
    } else if (map.hasLayer(hazardLayer)) {
      map.removeLayer(hazardLayer);
    }
    if (violationFocusLayer.getLayers().length && !map.hasLayer(violationFocusLayer)) {
      violationFocusLayer.addTo(map);
    }

    if (showCctv && railView === "cctv" && (scope === "semua" || scope === "cctv")) {
      if (!map.hasLayer(cctvLayer)) {
        cctvLayer.addTo(map);
      }
    } else if (map.hasLayer(cctvLayer)) {
      map.removeLayer(cctvLayer);
    }

    if (showLabels) {
      if (!map.hasLayer(labelsLayer)) {
        labelsLayer.addTo(map);
      }
    } else if (map.hasLayer(labelsLayer)) {
      map.removeLayer(labelsLayer);
    }

    paintSelection();
    renderList();
  }

  function paintSelection() {
    opsLayer.eachLayer(function (layer) {
      layer.setStyle(selected && selected.layer === layer ? iupkSelected() : iupkStyle());
    });
    besigmaLayer.eachLayer(function (layer) {
      var on = selected && selected.layer === layer;
      if (layer.setStyle) {
        layer.setStyle({
          color: on ? "#174ea6" : "#1a73e8",
          weight: on ? 4 : 2,
          fillColor: on ? "#174ea6" : "#1a73e8",
          fillOpacity: on ? 0.32 : 0.16
        });
      }
    });
  }

  function addLabels() {
    labelsLayer.clearLayers();
    iupkLayers.forEach(function (entry) {
      addLabelForLayer(entry.layer, (entry.feature.properties || {}).Layer || (entry.feature.properties || {}).Site || "IUPK");
    });
    besigmaLayer.eachLayer(function (layer) {
      var p = (layer.feature && layer.feature.properties) || {};
      addLabelForLayer(layer, p.name || p.title || p.code || p.Layer || "Boundary");
    });
    if (showLabels) {
      labelsLayer.addTo(map);
    }
  }

  function addLabelForLayer(layer, name) {
    var center = null;
    if (layer.getBounds) {
      center = layer.getBounds().getCenter();
    } else if (layer.getLatLng) {
      center = layer.getLatLng();
    }
    if (!center) {
      return;
    }
    L.marker(center, {
      pane: "labels",
      interactive: false,
      keyboard: false,
      icon: L.divIcon({
        className: "gm-label-wrap",
        html: '<span class="gm-label">' + esc(name) + "</span>",
        iconSize: [0, 0],
        iconAnchor: [0, 0]
      })
    }).addTo(labelsLayer);
  }

  function chipsHtml(item) {
    if (item.kind === "person") {
      var person = item.props || {};
      var chips = [];
      if (person.presence) {
        chips.push('<span class="gm-chip">' + esc(person.presence) + "</span>");
      }
      if (person.safety) {
        chips.push('<span class="gm-chip ' + (person.safety === "unsafe" ? "alert" : "") + '">' + esc(person.hazard_kind_label || person.safety) + "</span>");
      }
      return chips.length ? '<span class="gm-chips">' + chips.join("") + "</span>" : "";
    }
    if (item.kind !== "besigma") {
      return "";
    }
    var p = item.props || {};
    var chips = [];
    if (p.status_name) {
      chips.push('<span class="gm-chip">' + esc(p.status_name) + "</span>");
    }
    if (p.risk_name) {
      chips.push('<span class="gm-chip risk">' + esc(p.risk_name) + "</span>");
    }
    if (p.violations_count) {
      chips.push('<span class="gm-chip alert">' + esc(p.violations_count) + " pelanggaran</span>");
    }
    if (p.entries_count) {
      chips.push('<span class="gm-chip">' + esc(p.entries_count) + " entry</span>");
    }
    if (!p.has_geometry) {
      chips.push('<span class="gm-chip muted">tanpa geometri</span>');
    }
    return chips.length ? '<span class="gm-chips">' + chips.join("") + "</span>" : "";
  }

  function pinSvg() {
    return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/></svg>';
  }

  function renderList() {
    if (!listEl) {
      return;
    }
    var items = visibleItems();
    if (countEl) {
      countEl.textContent = String(items.length) + (listMode === "roster" ? " orang" : " tempat");
    }
    var exportBtn = document.getElementById("gm-roster-export");
    if (exportBtn) {
      exportBtn.hidden = listMode !== "roster";
    }
    setText("hud-zone-count", allItems().length);
    listEl.innerHTML = "";
    if (!items.length) {
      listEl.innerHTML = '<p class="gm-item"><span class="copy"><b>Tidak ada hasil</b><span class="meta">Ubah kata kunci atau filter.</span></span></p>';
      return;
    }
    items.forEach(function (item) {
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "gm-item" + (selected && itemKey(selected) === itemKey(item) ? " is-on" : "");
      btn.innerHTML =
        '<span class="gm-pin ' + item.kind + '">' + pinSvg() + "</span>" +
        '<span class="copy"><b>' + esc(item.title) + '</b><span class="meta">' + esc(item.meta) + "</span>" +
        chipsHtml(item) + "</span>";
      btn.addEventListener("click", function () {
        openPlace(item);
      });
      listEl.appendChild(btn);
    });
  }

  function flyToItem(item) {
    if (!item || !item.layer) {
      return;
    }
    if (item.layer.getBounds) {
      map.fitBounds(item.layer.getBounds(), { padding: [72, 72], maxZoom: 13 });
    } else if (item.layer.getLatLng) {
      map.setView(item.layer.getLatLng(), 14);
    }
  }

  function syncSaveButton() {
    var act = document.getElementById("gm-act-save");
    if (!act || !selected) {
      return;
    }
    var on = saved.indexOf(itemKey(selected)) !== -1;
    act.classList.toggle("is-saved", on);
    if (saveLabel) {
      saveLabel.textContent = on ? "Tersimpan" : "Simpan";
    }
  }

  function openPlace(item) {
    if (railView === "postevent" || railView === "interventions" || railView === "historical") {
      return;
    }
    if (item && item.kind === "cctv") {
      focusCctv(item.props || {});
      return;
    }
    if (railView === "cctv") {
      return;
    }
    selected = item;
    recents = [itemKey(item)].concat(recents.filter(function (key) { return key !== itemKey(item); })).slice(0, 12);
    if (railView === "recents") {
      paintRecentsView();
    }
    if (item.kind === "person" && listMode !== "roster") {
      var presence = (item.props && item.props.presence) || "in";
      listMode = "roster";
      rosterFilter = { type: presence === "out" ? "out" : "in", safety: "", kind: "" };
    }
    openPanel();
    if (resultsEl) {
      resultsEl.hidden = true;
    }
    if (placeEl) {
      placeEl.hidden = false;
      placeEl.classList.toggle("is-person", item.kind === "person");
    }
    if (searchInput) {
      searchInput.value = item.title;
    }
    if (searchClear) {
      searchClear.hidden = false;
    }
    if (placeTitle) {
      placeTitle.textContent = item.title;
    }
    if (placeSub) {
      var kindLabel = item.kind === "iupk"
        ? "Konsesi IUPK · "
        : (item.kind === "person" ? "Personel · " : (item.kind === "hazard" ? "Zona berbahaya · " : "Boundary Besigma · "));
      placeSub.textContent = kindLabel + item.meta;
    }
    if (placeHero) {
      placeHero.classList.toggle("is-safe", item.kind === "person" && (item.props || {}).safety !== "unsafe");
      placeHero.classList.toggle("is-unsafe", item.kind === "person" && (item.props || {}).safety === "unsafe");
      if (item.kind === "person") {
        var safety = (item.props || {}).safety === "unsafe" ? "UNSAFE" : "SAFE";
        placeHero.textContent = (item.props || {}).site_code || item.badge || safety;
      } else {
        placeHero.textContent = item.badge || (item.kind === "iupk" ? "IUPK" : "DB");
      }
      placeHero.setAttribute("data-site", item.kind === "person"
        ? ((item.props || {}).site_code || item.badge || "IUPK")
        : (item.badge || "IUPK"));
    }
    if (placeFacts) {
      placeFacts.innerHTML = factsFromProps(item);
    }
    if (placeData) {
      placeData.textContent = JSON.stringify(item.props || {}, null, 2);
    }
    setTab("overview");
    syncSaveButton();
    paintSelection();
    renderList();
    if (item.kind === "person" && (!item.layer || !item.layer.getLatLng)) {
      toast("Tidak ada koordinat GPS untuk orang ini.");
    }
    flyToItem(item);
    if (item.layer && item.layer.openPopup) {
      item.layer.openPopup();
    }
    if (item.kind === "person") {
      focusViolatedBoundary(item.props || {});
      loadPersonTrail(item.props || {});
    } else if (railView !== "postevent") {
      clearTrail();
      clearViolatedBoundary();
    }
  }

  function factsFromProps(item) {
    var p = item.props || {};
    var rows = [];
    if (item.kind === "iupk") {
      rows.push(fact("pin", item.title, "Site / nama"));
      rows.push(fact("tag", item.badge, "Layer / status"));
      rows.push(fact("area", formatHa(p.Luas) || "—", "Luas"));
      rows.push(fact("db", "BounderyBC.js", "Sumber"));
      return rows.join("");
    }
    if (item.kind === "person") {
      var gpsText = (p.lat && p.lng) ? (Number(p.lat).toFixed(5) + ", " + Number(p.lng).toFixed(5)) : "Tidak ada GPS";
      var where = [p.hazard_name, p.pit_name, p.iupk_site || p.site_label || p.site_code].filter(Boolean).join(" · ") || "—";
      var when = formatWhen(p.entered_at) || formatWhen(p.gps_updated_at) || "—";
      var unsafe = p.safety === "unsafe" || p.from_violation;
      if (unsafe) {
        rows.push(fact("alert", p.violation_action || p.hazard_kind_label || "Masuk zona berbahaya", "Apa yang dilanggar"));
        rows.push(fact("pin", where, "Di mana"));
        rows.push(fact("area", p.hazard_name || "—", "Boundary Besigma yang dilanggar"));
        rows.push(fact("tag", when, "Kapan"));
        if (p.hazard_activity) {
          rows.push(fact("in", p.hazard_activity, "Aktivitas di zona"));
        }
        if (p.besigma_status) {
          rows.push(fact("db", p.besigma_status, "Status Besigma"));
        }
        if (p.duration_seconds) {
          rows.push(fact("tag", formatDuration(p.duration_seconds), "Durasi di zona"));
        }
      }
      rows.push(fact("pin", p.name || "—", "Nama"));
      rows.push(fact("tag", p.sid || "—", "SID"));
      rows.push(fact("tag", p.company || "—", "Perusahaan"));
      rows.push(fact("tag", p.job_title || "—", "Jabatan"));
      if (p.division) {
        rows.push(fact("tag", p.division, "Divisi / departemen"));
      }
      rows.push(fact("area", presenceLabel(p), "In / Out konsesi"));
      rows.push(fact("area", p.iupk_site || p.site_label || p.site_code || "—", "Zona IUPK / site"));
      rows.push(fact("tag", gpsText, "Koordinat GPS terakhir"));
      if (p.gps_updated_at) {
        rows.push(fact("tag", formatWhen(p.gps_updated_at), "GPS diperbarui"));
      }
      if (!unsafe) {
        rows.push(fact("db", p.hazard_kind_label || p.safety || "—", "Status keselamatan"));
      }
      rows.push(fact("tag", p.intervention_status || "belum ada", "Status intervensi"));
      rows.push(fact("in", "Jalur GPS hari ini dimuat di peta", "Historical"));
      return rows.join("");
    }
    if (item.kind === "hazard") {
      rows.push(fact("pin", p.name || item.title, "Nama zona"));
      rows.push(fact("tag", p.aktivitas || "—", "Aktivitas"));
      rows.push(fact("tag", p.risk_name || "tinggi", "Potensi bahaya"));
      return rows.join("");
    }
    var labels = {
      id: "ID",
      name: "Nama",
      title: "Judul",
      code: "Kode",
      type: "Tipe",
      category: "Kategori",
      description: "Deskripsi",
      status_name: "Status",
      risk_name: "Risk",
      site: "Site",
      location: "Lokasi",
      area: "Area",
      department: "Departemen",
      is_active: "Aktif",
      entries_count: "Entry",
      violations_count: "Pelanggaran",
      created_at: "Dibuat",
      updated_at: "Diubah"
    };
    Object.keys(labels).forEach(function (key) {
      if (p[key] == null || p[key] === "") {
        return;
      }
      rows.push(fact("tag", p[key], labels[key]));
    });
    Object.keys(p).forEach(function (key) {
      if (labels[key] || /id$|_id$|color|geometry|has_geometry/.test(key)) {
        return;
      }
      if (p[key] == null || p[key] === "" || typeof p[key] === "object") {
        return;
      }
      rows.push(fact("tag", p[key], key.replace(/_/g, " ")));
    });
    if (!rows.length) {
      rows.push(fact("db", "Besigma", "Sumber"));
    }
    return rows.join("");
  }

  function fact(kind, value, label) {
    var icons = {
      pin: "<path d='M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z'/>",
      tag: "<path d='M4 8h16M4 12h10M4 16h13'/>",
      area: "<path d='M4 7h16v12H4z'/>",
      db: "<ellipse cx='12' cy='6' rx='7' ry='3'/><path d='M5 6v8c0 1.7 3.1 3 7 3s7-1.3 7-3V6'/>",
      alert: "<path d='M12 4 21 19H3L12 4z'/><path d='M12 10v4M12 16v.5'/>",
      in: "<path d='M12 4v12'/><path d='m7 11 5 5 5-5'/>"
    };
    return (
      "<li class=\"gm-fact gm-fact-" + kind + "\"><svg viewBox='0 0 24 24'>" + (icons[kind] || icons.tag) + "</svg>" +
      "<div>" + esc(value) + "<small>" + esc(label) + "</small></div></li>"
    );
  }

  function closePlace() {
    selected = null;
    if (resultsEl) {
      resultsEl.hidden = false;
    }
    if (placeEl) {
      placeEl.hidden = true;
      placeEl.classList.remove("is-person");
    }
    if (placeHero) {
      placeHero.classList.remove("is-safe", "is-unsafe");
    }
    paintSelection();
    renderList();
    if (railView !== "postevent") {
      clearTrail();
      clearViolatedBoundary();
    }
  }

  function syncShell() {
    var shell = document.querySelector(".gm-shell");
    if (!shell) {
      return;
    }
    var panelClosed = !!(panel && panel.classList.contains("is-closed"));
    var rosterOn = !panelClosed && listMode === "roster";
    var rfidTypes = { both: 1, gap_br: 1, gap_rb: 1, current: 1 };
    shell.classList.toggle("is-panel-closed", panelClosed);
    shell.classList.toggle("is-roster", rosterOn);
    shell.classList.toggle("is-roster-checkin", rosterOn && rosterFilter.type === "checkin");
    shell.classList.toggle("is-roster-rfid", rosterOn && !!rfidTypes[rosterFilter.type]);
    shell.classList.toggle("is-roster-kind", rosterOn && !!rosterFilter.kind);
    shell.classList.toggle("is-roster-safety", rosterOn && !rosterFilter.kind && (rosterFilter.safety === "safe" || rosterFilter.safety === "unsafe"));
  }

  function openPanel() {
    if (railView === "postevent" || railView === "cctv" || railView === "interventions" || railView === "historical") {
      return;
    }
    if (panel) {
      panel.classList.remove("is-closed");
    }
    syncShell();
  }

  function closePanel() {
    if (panel) {
      panel.classList.add("is-closed");
    }
    syncShell();
  }

  function exitPanelToHome() {
    listMode = "all";
    rosterFilter = { type: "in", site: hudSite, safety: "", kind: "" };
    document.querySelectorAll("[data-roster]").forEach(function (el) {
      el.classList.remove("is-on");
    });
    var exportBtn = document.getElementById("gm-roster-export");
    if (exportBtn) {
      exportBtn.hidden = true;
    }
    var kicker = document.querySelector(".gm-results-head .gm-kicker");
    if (kicker) {
      kicker.textContent = "Boundary Besigma";
    }
    if (liveStatus) {
      liveStatus.textContent = mapEl.getAttribute("data-connected") === "1"
        ? "Besigma terhubung"
        : "IUPK tampil · Besigma belum terhubung";
    }
    closePlace();
    closePanel();
    applyScope();
    syncShell();
  }

  function replayViewAnim() {
    var view = document.querySelector(".gm-hud-view.is-on");
    if (!view) {
      return;
    }
    view.classList.remove("is-anim");
    void view.offsetWidth;
    view.classList.add("is-anim");
  }

  function setRailView(name) {
    railView = name || "home";
    if (railView === "saved" || railView === "recents") {
      railView = "home";
    }
    document.querySelectorAll("[data-rail]").forEach(function (el) {
      el.classList.toggle("is-on", el.getAttribute("data-rail") === railView);
    });
    document.querySelectorAll(".gm-hud-view").forEach(function (view) {
      var on = view.getAttribute("data-view") === railView;
      view.classList.toggle("is-on", on);
      view.hidden = !on;
    });
    var shell = document.querySelector(".gm-shell");
    if (shell) {
      shell.classList.toggle("is-postevent", railView === "postevent");
      shell.classList.toggle("is-cctv", railView === "cctv");
      shell.classList.toggle("is-interventions", railView === "interventions");
      shell.classList.toggle("is-historical", railView === "historical");
    }
    closePanel();
    closePlace();
    if (railView === "menu") {
      listMode = "all";
      paintMenuView();
    } else if (railView === "postevent") {
      listMode = "all";
      if (searchInput) {
        searchInput.placeholder = "Cari nama atau SID";
        postEventQuery = searchInput.value || "";
        query = postEventQuery;
      }
      loadPostEventRoster();
    } else if (railView === "cctv") {
      listMode = "all";
      showCctv = true;
      var cctvToggle = document.querySelector("[data-layer=\"cctv\"]");
      if (cctvToggle) {
        cctvToggle.checked = true;
      }
      if (searchInput) {
        searchInput.placeholder = "Cari nama atau nomor CCTV";
        cctvQuery = searchInput.value || "";
        query = cctvQuery;
      }
      loadCctv(true);
    } else if (railView === "interventions") {
      listMode = "all";
      if (searchInput) {
        searchInput.placeholder = "Cari nama, nopol, atau pelanggaran";
        ivQuery = searchInput.value || "";
        query = ivQuery;
      }
      loadInterventions(true);
      loadHazardReports(true);
    } else if (railView === "historical") {
      listMode = "all";
      if (searchInput) {
        searchInput.placeholder = "Cari pelapor, site, atau ketidaksesuaian";
        histQuery = searchInput.value || "";
        query = histQuery;
      }
      loadHistorical(true);
    } else {
      listMode = "all";
      showCctv = false;
      var cctvOff = document.querySelector("[data-layer=\"cctv\"]");
      if (cctvOff) {
        cctvOff.checked = false;
      }
      if (map.hasLayer(cctvLayer)) {
        map.removeLayer(cctvLayer);
      }
    }
    if (railView !== "postevent" && railView !== "cctv" && railView !== "interventions" && railView !== "historical") {
      clearTrail();
      if (searchInput) {
        searchInput.placeholder = "Cari zona, site, atau boundary";
      }
      replayViewAnim();
    }
  }

  function paintMenuView() {
    setText("hud-zone-count", allItems().length);
  }

  function paintSavedView() {
    setText("hud-saved-count", saved.length);
    renderPlaceCards("gm-saved-cards", saved, "Belum ada lokasi disimpan", "Buka zona lalu ketuk Simpan.");
  }

  function paintRecentsView() {
    setText("hud-recent-count", recents.length);
    renderPlaceCards("gm-recent-cards", recents, "Belum ada riwayat", "Zona yang Anda buka akan muncul di sini.");
  }

  function todayIsoDate() {
    var now = new Date();
    var m = String(now.getMonth() + 1).padStart(2, "0");
    var d = String(now.getDate()).padStart(2, "0");
    return now.getFullYear() + "-" + m + "-" + d;
  }

  function withQuery(url, params) {
    var next = url || "";
    Object.keys(params).forEach(function (key) {
      if (params[key] == null || params[key] === "") {
        return;
      }
      next += (next.indexOf("?") >= 0 ? "&" : "?") + encodeURIComponent(key) + "=" + encodeURIComponent(params[key]);
    });
    return next;
  }

  function clockLabel(value) {
    if (!value) {
      return "";
    }
    var match = String(value).match(/(\d{2}:\d{2})/);
    return match ? match[1] : String(value);
  }

  function clearTrail() {
    trailLayer.clearLayers();
  }

  function loadPostEventRoster() {
    if (!postEventUrl) {
      return;
    }
    var dateInput = document.getElementById("hud-postevent-date");
    if (!postEventDate) {
      postEventDate = todayIsoDate();
    }
    if (dateInput && !dateInput.value) {
      dateInput.value = postEventDate;
    }
    if (dateInput && dateInput.value) {
      postEventDate = dateInput.value;
    }
    if (postEventAbort) {
      postEventAbort.abort();
    }
    postEventAbort = new AbortController();
    paintPostEventRoster({ loading: true, count: "…", entries: [] });
    fetch(withQuery(postEventUrl, { date: postEventDate, q: postEventQuery }), {
      headers: { Accept: "application/json" },
      signal: postEventAbort.signal
    })
      .then(function (res) {
        if (!res.ok) {
          var error = new Error("HTTP " + res.status);
          error.status = res.status;
          throw error;
        }
        return res.json();
      })
      .then(function (payload) {
        paintPostEventRoster(payload || {});
      })
      .catch(function (err) {
        if (err && err.name === "AbortError") {
          return;
        }
        paintPostEventRoster({ error: true, status: err && err.status, entries: [], count: 0 });
      });
  }

  function paintPostEventRoster(payload) {
    // Unit di-hide dulu dari Post-event (permintaan user) — cuma tampilkan
    // orang. Difilter di sini supaya postEventEntries tidak pernah berisi
    // unit sama sekali (headline, filter pill, dan kartu ikut konsisten).
    var entries = (payload.entries || []).filter(function (row) { return row.entity !== "unit"; });
    var total = entries.length;
    setText("hud-postevent-headline", payload.loading ? "…" : total);
    setText("hud-postevent-count", payload.loading ? "…" : total);
    setText("hud-postevent-people", payload.loading ? "…" : total);
    var target = document.getElementById("gm-postevent-cards");
    if (!target) {
      return;
    }
    target.innerHTML = "";
    if (payload.loading) {
      var loading = document.createElement("article");
      loading.className = "gm-hud-card is-empty";
      loading.innerHTML = "<p class=\"gm-hud-kicker\">Memuat jejak</p><p class=\"gm-hud-hint\" style=\"margin:0\">Mencari orang dan unit untuk tanggal ini…</p>";
      target.appendChild(loading);
      return;
    }
    if (payload.error) {
      postEventEntries = [];
      var failed = document.createElement("article");
      failed.className = "gm-hud-card is-empty";
      failed.innerHTML = "<p class=\"gm-hud-kicker\">Gagal memuat</p><p class=\"gm-hud-hint\" style=\"margin:0\">Server timeout atau sibuk. Ketik nama, SID, atau nopol lalu cari lagi.</p>";
      target.appendChild(failed);
      replayViewAnim();
      return;
    }
    postEventEntries = entries;
    renderPostEventCards();
  }

  function visiblePostEventEntries() {
    if (postEventKind === "unit") {
      return postEventEntries.filter(function (row) { return row.entity === "unit"; });
    }
    if (postEventKind === "person") {
      return postEventEntries.filter(function (row) { return row.entity !== "unit"; });
    }
    return postEventEntries;
  }

  function renderPostEventCards() {
    var target = document.getElementById("gm-postevent-cards");
    if (!target) {
      return;
    }
    var entries = visiblePostEventEntries();
    target.innerHTML = "";
    if (!entries.length) {
      var empty = document.createElement("article");
      empty.className = "gm-hud-card is-empty";
      var hint;
      if (postEventKind === "unit") {
        hint = postEventQuery
          ? "Tidak ada unit yang cocok dengan nopol atau nama ini."
          : "Tidak ada unit dengan GPS aktif di tanggal ini. Cari nopol di kotak cari.";
      } else if (postEventKind === "person") {
        hint = postEventQuery
          ? "Tidak ada orang yang cocok dengan pencarian ini."
          : "Tidak ada orang dengan GPS aktif di tanggal ini. Cari nama atau SID.";
      } else {
        hint = postEventQuery
          ? "Tidak ada orang atau unit yang cocok dengan pencarian ini."
          : "Ketik nama, SID, atau nopol di kotak cari. Tanpa pencarian, hanya yang GPS-nya masih aktif di tanggal ini yang tampil.";
      }
      empty.innerHTML = "<p class=\"gm-hud-kicker\">Tidak ada jejak</p><p class=\"gm-hud-hint\" style=\"margin:0\">" + hint + "</p>";
      target.appendChild(empty);
      replayViewAnim();
      return;
    }
    entries.forEach(function (row, i) {
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "gm-hud-card gm-hud-place";
      btn.style.animationDelay = (0.08 + i * 0.05) + "s";
      var kind = row.entity === "unit" ? "unit" : "person";
      var tagClass = row.entered ? "tag is-in" : (kind === "unit" ? "tag is-unit" : "tag");
      var tagText = row.entered ? "Masuk" : (kind === "unit" ? "Unit" : "GPS");
      var timeRange = [clockLabel(row.first_at), clockLabel(row.last_at)].filter(Boolean).join(" – ");
      var gpsLabel = row.has_trail || row.point_count ? (row.point_count ? row.point_count + " titik" : "jejak GPS") : "tanpa GPS";
      var meta = [kind === "unit" ? (row.job_title || "Unit") : null, row.company, row.site || row.site_code, timeRange, gpsLabel]
        .filter(Boolean)
        .join(" · ");
      btn.innerHTML =
        "<span class=\"gm-pin " + (kind === "unit" ? "besigma" : "people") + "\">" + pinSvg() + "</span>" +
        "<span class=\"copy\"><b>" + esc(row.name || row.sid || "Tanpa nama") + "</b><span class=\"meta\">" + esc(meta) + "</span></span>" +
        "<span class=\"" + tagClass + "\">" + tagText + "</span>";
      btn.addEventListener("click", function () {
        target.querySelectorAll(".gm-hud-place").forEach(function (el) {
          el.classList.toggle("is-on", el === btn);
        });
        loadPostEventTrail(row);
      });
      target.appendChild(btn);
    });
    replayViewAnim();
  }

  function loadPostEventTrail(row) {
    if (!postEventTrailUrl || !row || !row.id) {
      toast("Jejak tidak tersedia.");
      return;
    }
    toast("Memuat jalur GPS…");
    fetch(withQuery(postEventTrailUrl, {
      entity: row.entity === "unit" ? "unit" : "person",
      id: row.id,
      date: postEventDate
    }), { headers: { Accept: "application/json" } })
      .then(function (res) {
        if (!res.ok) {
          throw new Error("HTTP " + res.status);
        }
        return res.json();
      })
      .then(function (payload) {
        drawTrail(row, (payload && payload.points) || []);
      })
      .catch(function () {
        toast("Gagal memuat jejak. Coba lagi atau pilih tanggal lain.");
      });
  }

  function loadPersonTrail(person) {
    if (railView === "postevent" || !postEventTrailUrl || !person) {
      return;
    }
    var id = person.entity === "unit" ? (person.unit_id || person.id || "") : (person.user_id || "");
    if (!id) {
      return;
    }
    if (personTrailAbort) {
      personTrailAbort.abort();
    }
    personTrailAbort = new AbortController();
    var date = dateFromTimestamp(person.entered_at || person.gps_updated_at);
    fetch(withQuery(postEventTrailUrl, {
      entity: person.entity === "unit" ? "unit" : "person",
      id: id,
      date: date
    }), { headers: { Accept: "application/json" }, signal: personTrailAbort.signal })
      .then(function (res) {
        if (!res.ok) {
          throw new Error("HTTP " + res.status);
        }
        return res.json();
      })
      .then(function (payload) {
        if (!selected || selected.kind !== "person") {
          return;
        }
        drawTrail(person, (payload && payload.points) || [], {
          silent: true,
          violationLabel: person.violation_action || person.hazard_kind_label || ""
        });
        var count = (payload && payload.point_count) || ((payload && payload.points) || []).length;
        if (placeFacts && count) {
          var note = document.createElement("li");
          note.innerHTML = "<svg viewBox='0 0 24 24'><path d='M4 12h16M12 4v16'/></svg><div>" + esc(count + " titik GPS") + "<small>Historical hari ini " + esc(date) + "</small></div>";
          placeFacts.appendChild(note);
        }
      })
      .catch(function (err) {
        if (err && err.name === "AbortError") {
          return;
        }
      });
  }

  function drawTrail(row, points, options) {
    options = options || {};
    clearTrail();
    if (!points.length) {
      if (!options.silent) {
        toast("Belum ada titik GPS untuk " + ((row && row.name) || "entitas ini") + ".");
      }
      return;
    }
    var latlngs = points.map(function (p) {
      return [Number(p.lat), Number(p.lng)];
    }).filter(function (p) {
      return p[0] && p[1];
    });
    if (latlngs.length < 2) {
      if (latlngs.length === 1) {
        L.circleMarker(latlngs[0], { pane: "trail", radius: 7, color: "#0284c7", fillColor: "#0284c7", fillOpacity: 1, weight: 2 }).addTo(trailLayer);
        if (!options.silent) {
          map.setView(latlngs[0], 15);
        }
      }
      if (!options.silent) {
        toast("Titik GPS terlalu sedikit untuk menggambar jalur.");
      }
      return;
    }
    var line = L.polyline(latlngs, {
      pane: "trail",
      color: row && row.entity === "unit" ? "#7c3aed" : "#c5221f",
      weight: 4,
      opacity: 0.92,
      lineJoin: "round",
      lineCap: "round"
    }).addTo(trailLayer);
    L.marker(latlngs[0], {
      pane: "trail",
      icon: L.divIcon({ className: "", html: "<span class=\"gm-trail-dot start\"></span>", iconSize: [12, 12], iconAnchor: [6, 6] })
    }).bindTooltip("Mulai " + clockLabel(points[0].at), { direction: "top" }).addTo(trailLayer);
    var step = Math.max(1, Math.floor(latlngs.length / 5));
    for (var i = step; i < latlngs.length - 1; i += step) {
      L.circleMarker(latlngs[i], {
        pane: "trail",
        radius: 4,
        color: "#fff",
        fillColor: "#c5221f",
        fillOpacity: 1,
        weight: 1.5
      }).bindTooltip(clockLabel(points[i].at), { direction: "top" }).addTo(trailLayer);
    }
    var endTip = options.violationLabel
      ? (options.violationLabel + " · " + clockLabel(points[points.length - 1].at))
      : ("Terakhir " + clockLabel(points[points.length - 1].at));
    L.marker(latlngs[latlngs.length - 1], {
      pane: "trail",
      icon: L.divIcon({ className: "", html: "<span class=\"gm-trail-dot end\"></span>", iconSize: [12, 12], iconAnchor: [6, 6] })
    }).bindTooltip(endTip, { direction: "top", permanent: !!options.violationLabel }).addTo(trailLayer);
    fitViolationContext(line);
  }

  function renderPlaceCards(id, keys, emptyTitle, emptyHint) {
    var target = document.getElementById(id);
    if (!target) {
      return;
    }
    target.innerHTML = "";
    var lookup = {};
    allItems().forEach(function (item) {
      lookup[itemKey(item)] = item;
    });
    var items = (keys || []).map(function (key) {
      return lookup[key];
    }).filter(Boolean);
    if (!items.length) {
      var empty = document.createElement("article");
      empty.className = "gm-hud-card is-empty";
      empty.innerHTML = "<p class=\"gm-hud-kicker\">" + emptyTitle + "</p><p class=\"gm-hud-hint\" style=\"margin:0\">" + emptyHint + "</p>";
      target.appendChild(empty);
      return;
    }
    items.forEach(function (item, i) {
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "gm-hud-card gm-hud-place";
      btn.style.animationDelay = (0.1 + i * 0.06) + "s";
      btn.innerHTML =
        "<span class=\"gm-pin " + item.kind + "\">" + pinSvg() + "</span>" +
        "<span class=\"copy\"><b>" + esc(item.title) + "</b><span class=\"meta\">" + esc(item.meta || item.badge || "") + "</span></span>";
      btn.addEventListener("click", function () {
        openPlace(item);
        flyToItem(item);
      });
      target.appendChild(btn);
    });
  }

  function jumpToLayer(code) {
    var match = iupkLayers.find(function (entry) {
      var layer = String((entry.feature.properties || {}).Layer || "");
      return layer === code || layer.indexOf(code) === 0;
    });
    if (match) {
      openPlace(itemFromIupk(match.feature, match.layer));
    }
  }

  function setBasemap(kind) {
    Object.keys(basemaps).forEach(function (key) {
      if (key === kind) {
        if (!map.hasLayer(basemaps[key])) {
          basemaps[key].addTo(map);
        }
      } else if (map.hasLayer(basemaps[key])) {
        map.removeLayer(basemaps[key]);
      }
    });
    if (sgiOverlay) {
      if (kind === "sgi") {
        if (!map.hasLayer(sgiOverlay)) {
          sgiOverlay.addTo(map);
        }
      } else if (map.hasLayer(sgiOverlay)) {
        map.removeLayer(sgiOverlay);
      }
    }
    document.querySelectorAll("[data-basemap]").forEach(function (el) {
      el.classList.toggle("is-on", el.getAttribute("data-basemap") === kind);
    });
    if (layersThumb) {
      layersThumb.setAttribute("data-kind", kind);
    }
  }

  function setTab(name) {
    document.querySelectorAll("[data-tab]").forEach(function (el) {
      el.classList.toggle("is-on", el.getAttribute("data-tab") === name);
    });
    if (placeFacts) {
      placeFacts.hidden = name !== "overview";
    }
    if (placeData) {
      placeData.hidden = name !== "about";
    }
  }

  function loadBesigma() {
    if (!boundariesUrl) {
      hideLoading();
      return;
    }
    fetch(boundariesUrl, { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        besigmaGeo = payload && payload.features ? payload : { type: "FeatureCollection", features: [] };
        besigmaRecords = payload && payload.records ? payload.records : [];
        besigmaLayer.clearLayers();
        if (besigmaGeo.features && besigmaGeo.features.length) {
          besigmaLayer.addData(besigmaGeo);
        }
        if (liveStatus) {
          if (payload && payload.error) {
            liveStatus.textContent = "Besigma: " + payload.error;
          } else if (besigmaRecords.length) {
            liveStatus.textContent = "Besigma " + besigmaRecords.length + " boundary";
          }
        }
        addLabels();
        applyScope();
        hideLoading();
        if (selected && selected.kind === "person") {
          focusViolatedBoundary(selected.props || {});
        }
      })
      .catch(function () {
        hideLoading();
      });

    if (!overlayUrl) {
      return;
    }
    fetch(overlayUrl, { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        overlay = (payload && payload.overlay) || overlay;
        if (liveStatus && payload && payload.connected) {
          liveStatus.textContent = "Besigma terhubung";
        }
      })
      .catch(function () {});
  }

  function setText(id, value) {
    var el = document.getElementById(id);
    if (el) {
      el.textContent = value == null ? "–" : String(value);
    }
  }

  function personIcon(markerKind) {
    var kind = markerKind === "safe" || markerKind === "unsafe" || markerKind === "employee_danger" || markerKind === "employee_competence" || markerKind === "unit_danger"
      ? markerKind
      : "stale";
    if (kind === "unsafe") {
      kind = "employee_danger";
    }
    return L.divIcon({
      className: "gm-person-wrap",
      html: '<span class="gm-person-icon ' + kind + '"></span>',
      iconSize: [16, 16],
      iconAnchor: [8, 8]
    });
  }

  function filteredPeople() {
    return pobPeople.filter(matchesHudSite);
  }

  function countsAsPob(person) {
    return person && person.entity !== "unit" && !person.roster_only;
  }

  function filteredSummary() {
    var people = filteredPeople();
    var inCount = 0;
    var outCount = 0;
    var unknownCount = 0;
    var tracedCount = 0;
    var safe = 0;
    var unsafe = 0;
    var kinds = { employee_danger: 0, employee_competence: 0, unit_danger: 0 };
    people.forEach(function (person) {
      var kind = person.hazard_kind || "";
      if (kinds[kind] != null) {
        if (pobSource === "live") {
          if (person.from_violation) {
            kinds[kind] += 1;
          }
        } else if (person.presence === "in" && person.safety === "unsafe") {
          kinds[kind] += 1;
        }
      }
      if (!countsAsPob(person)) {
        return;
      }
      if (Number(person.lat) && Number(person.lng)) {
        tracedCount += 1;
      }
      if (person.presence === "in") {
        inCount += 1;
        if (person.safety === "unsafe") {
          unsafe += 1;
        } else {
          safe += 1;
        }
      } else if (person.presence === "out") {
        outCount += 1;
      } else {
        unknownCount += 1;
      }
    });
    var checkins = pobCheckins.filter(matchesHudSite);
    return {
      in: inCount,
      out: outCount,
      unknown: unknownCount,
      traced: tracedCount,
      safe: safe,
      unsafe: unsafe,
      unsafe_by_kind: kinds,
      checkin_total: checkins.length
    };
  }

  function violationKindCounts() {
    if (!hudSite && pobSummary && pobSummary.unsafe_by_kind) {
      var fromApi = pobSummary.unsafe_by_kind;
      return {
        employee_danger: Number(fromApi.employee_danger || 0),
        employee_competence: Number(fromApi.employee_competence || 0),
        unit_danger: Number(fromApi.unit_danger || 0)
      };
    }
    return filteredSummary().unsafe_by_kind;
  }

  function paintHud(payload) {
    pobSummary = (payload && payload.summary) || {};
    pobCheckins = (payload && payload.checkins) || [];
    pobReconcile = (payload && payload.reconcile) || {};
    pobSource = (payload && payload.source) || "demo";
    var recon = pobReconcile;
    var rows = pobSummary.checkin_by_site || [];
    rows.forEach(function (row) {
      setText("hud-site-" + row.code, row.count);
    });
    paintHudCounts();
    setText("hud-ever", recon.ever_count);
    setText("hud-current", recon.current_count);
    setText("hud-rfid", recon.rfid_count);
    setText("hud-install-ratio", formatInstallRatio(recon.both_count, recon.installed_total));
    setText("hud-gap-rb", recon.gap_rfid_minus_besigma_count);
    setText("hud-both", recon.both_count);
    setText("hud-both-metric", recon.both_count);
  }

  // "Aktif dari Install": orang yang sudah pakai Besigma DAN check-in RFID
  // hari itu (recon.both_count, sudah diperbaiki di backend supaya irisan
  // asli, bukan selalu = total check-in), dibagi total user yang sudah
  // install Besigma (recon.installed_total, dari besigma_db, bisa null kalau
  // besigma_db sedang tidak terjangkau).
  function formatInstallRatio(both, installedTotal) {
    var num = both == null ? "–" : String(both);
    var den = installedTotal == null ? "–" : String(installedTotal);

    return num + " / " + den;
  }

  function paintHudCounts() {
    var summary = filteredSummary();
    setText("hud-checkin-total", summary.checkin_total);
    setText("hud-pob-in", summary.in);
    setText("hud-pob-in-metric", summary.in);
    setText("hud-traced", summary.traced);
    setText("hud-pob-out", summary.out);
    setText("hud-pob-out-metric", summary.out);
    setText("hud-pob-unknown", summary.unknown);
    setText("hud-safe", summary.safe);
    setText("hud-unsafe", summary.unsafe);
    var kinds = violationKindCounts();
    setText("hud-kind-employee_danger", kinds.employee_danger);
    setText("hud-kind-unit_danger", kinds.unit_danger);
    // "Pelanggaran aktif" = total Bahaya karyawan saja (card Kompetensi
    // sudah dihapus dari HUD Beranda per permintaan user).
    setText("hud-violation-total", kinds.employee_danger);
    document.querySelectorAll(".gm-hud-violation[data-kind]").forEach(function (el) {
      var kind = el.getAttribute("data-kind") || "";
      el.classList.toggle("is-hot", Number(kinds[kind] || 0) > 0);
    });
  }

  function itemFromReconcile(row, badge, statusLabel) {
    var p = row || {};
    var sid = String(p.sid || "").toUpperCase();
    return {
      kind: "person",
      title: p.name || p.sid || "Personel",
      meta: [p.sid, p.company, statusLabel].filter(Boolean).join(" · "),
      badge: badge,
      props: Object.assign({ presence: badge === "RFID" ? "in" : "", safety: null }, p),
      layer: peopleByKey[p.key] || peopleByKey["sid:" + sid] || null
    };
  }

  function rosterFromReconcile(list, badge, statusLabel) {
    return (list || []).filter(function (row) {
      return matchesHudSite(row) || !siteCodeOf(row);
    }).map(function (row) {
      return itemFromReconcile(row, badge, statusLabel);
    });
  }

  function rosterItems() {
    if (rosterFilter.type === "checkin") {
      return pobCheckins.filter(matchesHudSite).map(itemFromCheckin);
    }
    if (rosterFilter.type === "both") {
      return rosterFromReconcile(pobReconcile.both, "OK", "RFID + Besigma");
    }
    if (rosterFilter.type === "gap_br") {
      return rosterFromReconcile(pobReconcile.gap_besigma_minus_rfid, "BELUM", "Besigma, belum RFID");
    }
    if (rosterFilter.type === "gap_rb") {
      return rosterFromReconcile(pobReconcile.gap_rfid_minus_besigma, "RFID", "RFID tanpa Besigma");
    }
    if (rosterFilter.type === "current") {
      return rosterFromReconcile(pobReconcile.current_list, "GPS", "GPS aktif hari ini");
    }
    return filteredPeople().filter(function (person) {
      if (rosterFilter.kind) {
        return person.hazard_kind === rosterFilter.kind && (person.safety === "unsafe" || person.from_violation);
      }
      if (rosterFilter.safety === "safe") {
        return countsAsPob(person) && person.presence === "in" && person.safety === "safe";
      }
      if (rosterFilter.safety === "unsafe") {
        return countsAsPob(person) && person.presence === "in" && person.safety === "unsafe";
      }
      if (rosterFilter.type === "out") {
        return countsAsPob(person) && person.presence === "out";
      }
      if (rosterFilter.type === "unknown") {
        return countsAsPob(person) && person.presence !== "in" && person.presence !== "out";
      }
      if (rosterFilter.type === "in") {
        return countsAsPob(person) && person.presence === "in";
      }
      return countsAsPob(person) && person.presence === "in";
    }).map(function (person) {
      return itemFromPerson(person, peopleByKey[person.key]);
    });
  }

  function rosterTitle() {
    if (rosterFilter.type === "checkin") {
      return hudSite ? ("Check-in RFID " + hudSite) : "Check-in RFID";
    }
    if (rosterFilter.type === "both") {
      return "Sudah RFID dan Besigma";
    }
    if (rosterFilter.type === "gap_br") {
      return "Besigma, belum check-in RFID";
    }
    if (rosterFilter.type === "gap_rb") {
      return "Sudah RFID, tidak di Besigma";
    }
    if (rosterFilter.type === "current") {
      return "GPS aktif hari ini";
    }
    if (rosterFilter.type === "out") {
      return "Di luar konsesi IUPK";
    }
    if (rosterFilter.type === "unknown") {
      return "GPS tidak diketahui";
    }
    if (rosterFilter.kind === "employee_danger") {
      return "Pelanggaran Batas Bahaya Karyawan";
    }
    if (rosterFilter.kind === "employee_competence") {
      return "Pelanggaran Batas Kompetensi Karyawan";
    }
    if (rosterFilter.kind === "unit_danger") {
      return "Pelanggaran Batas Bahaya Unit";
    }
    if (rosterFilter.safety === "safe") {
      return "Personel Safe";
    }
    if (rosterFilter.safety === "unsafe") {
      return "Personel Unsafe";
    }
    return "Dalam konsesi IUPK";
  }

  function openRoster(filter) {
    rosterFilter = filter || { type: "in", site: hudSite, safety: "", kind: "" };
    listMode = "roster";
    scope = "people";
    document.querySelectorAll("[data-scope]").forEach(function (el) {
      el.classList.toggle("is-on", el.getAttribute("data-scope") === "people");
    });
    openPanel();
    closePlace();
    if (liveStatus) {
      liveStatus.textContent = rosterTitle() + (hudSite ? " · " + hudSite : "");
    }
    var kicker = document.querySelector(".gm-results-head .gm-kicker");
    if (kicker) {
      kicker.textContent = rosterTitle();
    }
    var exportBtn = document.getElementById("gm-roster-export");
    if (exportBtn) {
      exportBtn.hidden = false;
    }
    document.querySelectorAll("[data-roster]").forEach(function (el) {
      var type = el.getAttribute("data-roster") || "";
      var kind = el.getAttribute("data-kind") || "";
      var on = false;
      if (type === "kind") {
        on = rosterFilter.kind === kind;
      } else if (type === "safe" || type === "unsafe") {
        on = rosterFilter.safety === type;
      } else {
        on = rosterFilter.type === type && !rosterFilter.safety && !rosterFilter.kind;
      }
      el.classList.toggle("is-on", on);
    });
    applyScope();
  }

  function jumpToSite(code) {
    if (!code) {
      fitOps();
      return;
    }
    var match = iupkLayers.find(function (entry) {
      var props = entry.feature.properties || {};
      var layer = String(props.Layer || "");
      var site = String(props.Site || "");
      return layer.indexOf(code) === 0 || site.toUpperCase().indexOf(code) !== -1 || (code === "BMO" && site.indexOf("Binungan") !== -1);
    });
    if (match && match.layer.getBounds) {
      map.fitBounds(match.layer.getBounds(), { padding: [56, 56], maxZoom: 12 });
    }
  }

  function setHudSite(code) {
    hudSite = code || "";
    document.querySelectorAll("[data-hud-site]").forEach(function (el) {
      el.classList.toggle("is-on", (el.getAttribute("data-hud-site") || "") === hudSite);
    });
    paintHudCounts();
    renderPeople(pobPeople);
    if (railView === "cctv") {
      renderCctv();
      renderCctvCards();
    }
    if (listMode === "roster") {
      openRoster(rosterFilter);
    } else {
      applyScope();
    }
    jumpToSite(hudSite);
  }

  function renderPeople(people) {
    pobPeople = people || [];
    var keep = {};
    pobPeople.forEach(function (person) {
      if (person.lat == null || person.lng == null || Number(person.lat) === 0 || Number(person.lng) === 0) {
        return;
      }
      if (!matchesHudSite(person)) {
        return;
      }
      var latlng = [Number(person.lat), Number(person.lng)];
      var existing = peopleByKey[person.key];
      if (existing) {
        existing._iscPerson = person;
        existing.setLatLng(latlng);
        existing.setIcon(personIcon(person.marker || person.safety || "stale"));
        if (existing.getPopup && existing.getPopup()) {
          existing.setPopupContent(personPopupHtml(person));
        } else {
          existing.bindPopup(personPopupHtml(person), { closeButton: true, maxWidth: 280, className: "gm-person-popup" });
        }
        keep[person.key] = existing;
        return;
      }
      var marker = L.marker(latlng, {
        pane: "people",
        icon: personIcon(person.marker || person.safety || "stale"),
        title: person.name || person.sid || "Personel"
      });
      marker._iscPerson = person;
      marker.bindPopup(personPopupHtml(person), { closeButton: true, maxWidth: 280, className: "gm-person-popup" });
      marker.on("click", function () {
        openPlace(itemFromPerson(marker._iscPerson, marker));
        marker.openPopup();
      });
      marker.addTo(peopleLayer);
      keep[person.key] = marker;
    });
    Object.keys(peopleByKey).forEach(function (key) {
      if (!keep[key]) {
        peopleLayer.removeLayer(peopleByKey[key]);
      }
    });
    peopleByKey = keep;
    if (showPeople && !map.hasLayer(peopleLayer)) {
      peopleLayer.addTo(map);
    }
  }

  function renderHazards(features) {
    hazardLayer.clearLayers();
    if (features && features.length) {
      hazardLayer.addData({ type: "FeatureCollection", features: features });
    }
    if (showHazard && !map.hasLayer(hazardLayer)) {
      hazardLayer.addTo(map);
    }
  }

  function cctvPopupHtml(camera) {
    var p = camera || {};
    var meta = [p.no_cctv, p.site || p.site_code, p.company].filter(Boolean).join(" · ");
    var status = p.ok ? "Baik" : (p.kondisi || "Tidak diketahui");
    var link = p.has_link && p.link
      ? "<a href=\"" + esc(p.link) + "\" target=\"_blank\" rel=\"noopener noreferrer\">Buka live</a>"
      : "<span class=\"meta\">Tidak ada tautan live</span>";
    return (
      "<div class=\"gm-cctv-pop\">" +
        "<b>" + esc(p.name || p.no_cctv || "CCTV") + "</b>" +
        (meta ? "<span class=\"meta\">" + esc(meta) + "</span>" : "") +
        (p.location ? "<span class=\"meta\">" + esc(p.location) + "</span>" : "") +
        "<span class=\"st" + (p.ok ? "" : " is-off") + "\">" + esc(status) + "</span>" +
        link +
      "</div>"
    );
  }

  function matchesCctvFilter(camera) {
    if (cctvSite && String(camera.site_code || "") !== cctvSite) {
      return false;
    }
    if (cctvStatus === "on" && !camera.ok) {
      return false;
    }
    if (cctvStatus === "off" && camera.ok) {
      return false;
    }
    var needle = (cctvQuery || "").trim().toLowerCase();
    if (!needle) {
      return true;
    }
    var hay = [camera.name, camera.no_cctv, camera.location, camera.company, camera.site].join(" ").toLowerCase();
    return hay.indexOf(needle) !== -1;
  }

  function visibleCctvCameras() {
    return (cctvCameras || []).filter(matchesCctvFilter);
  }

  function focusCctv(camera) {
    if (!camera || !camera.has_point) {
      toast("CCTV ini belum punya koordinat di peta.");
      return;
    }
    if (railView !== "cctv") {
      setRailView("cctv");
    }
    var marker = cctvById[camera.id];
    if (!marker) {
      renderCctv();
      marker = cctvById[camera.id];
    }
    if (!marker) {
      toast("CCTV tidak punya titik di peta.");
      return;
    }
    map.setView(marker.getLatLng(), Math.max(map.getZoom(), 15));
    marker.openPopup();
  }

  function paintCctvHud() {
    var summary = cctvSummary || {};
    setText("hud-cctv-total", summary.total != null ? summary.total : cctvCameras.length);
    setText("hud-cctv-on", summary.on != null ? summary.on : 0);
    setText("hud-cctv-off", summary.off != null ? summary.off : 0);
    setText("hud-cctv-all", summary.total != null ? summary.total : cctvCameras.length);
    (summary.sites || []).forEach(function (row) {
      setText("hud-cctv-" + row.code, row.total || 0);
    });
    document.querySelectorAll("[data-cctv-site]").forEach(function (el) {
      el.classList.toggle("is-on", (el.getAttribute("data-cctv-site") || "") === cctvSite);
    });
    document.querySelectorAll("[data-cctv-status]").forEach(function (el) {
      el.classList.toggle("is-on", (el.getAttribute("data-cctv-status") || "") === cctvStatus && cctvStatus !== "");
    });
  }

  function renderCctvCards() {
    var target = document.getElementById("gm-cctv-cards");
    if (!target) {
      return;
    }
    var rows = visibleCctvCameras();
    target.innerHTML = "";
    if (!rows.length) {
      var empty = document.createElement("article");
      empty.className = "gm-hud-card is-empty";
      empty.innerHTML = "<p class=\"gm-hud-kicker\">Tidak ada CCTV</p><p class=\"gm-hud-hint\" style=\"margin:0\">Tidak ada kamera untuk filter ini.</p>";
      target.appendChild(empty);
      replayViewAnim();
      return;
    }
    var limit = 120;
    rows.slice(0, limit).forEach(function (row, i) {
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "gm-hud-card gm-hud-place";
      btn.style.animationDelay = (0.06 + i * 0.03) + "s";
      var tagClass = row.ok ? "tag" : "tag is-in";
      var tagText = row.ok ? "On" : "Off";
      var meta = [row.no_cctv, row.site || row.site_code, row.company, row.has_point ? "di peta" : "tanpa koordinat"]
        .filter(Boolean)
        .join(" · ");
      btn.innerHTML =
        "<span class=\"gm-pin cctv\">" + pinSvg() + "</span>" +
        "<span class=\"copy\"><b>" + esc(row.name || row.no_cctv || "CCTV") + "</b><span class=\"meta\">" + esc(meta) + "</span></span>" +
        "<span class=\"" + tagClass + "\">" + tagText + "</span>";
      btn.addEventListener("click", function () {
        target.querySelectorAll(".gm-hud-place").forEach(function (el) {
          el.classList.toggle("is-on", el === btn);
        });
        focusCctv(row);
      });
      target.appendChild(btn);
    });
    if (rows.length > limit) {
      var more = document.createElement("article");
      more.className = "gm-hud-card is-empty";
      more.innerHTML = "<p class=\"gm-hud-hint\" style=\"margin:0\">Menampilkan " + limit + " dari " + rows.length + " kamera. Perhalus pencarian atau filter site.</p>";
      target.appendChild(more);
    }
    replayViewAnim();
  }

  function renderCctv() {
    var keep = {};
    if (railView !== "cctv" || !showCctv) {
      Object.keys(cctvById).forEach(function (id) {
        cctvLayer.removeLayer(cctvById[id]);
      });
      cctvById = {};
      if (map.hasLayer(cctvLayer)) {
        map.removeLayer(cctvLayer);
      }
      return;
    }
    visibleCctvCameras().forEach(function (camera) {
      if (!camera.has_point || camera.lat == null || camera.lng == null) {
        return;
      }
      var latlng = [Number(camera.lat), Number(camera.lng)];
      var existing = cctvById[camera.id];
      if (existing) {
        existing._iscCctv = camera;
        existing.setLatLng(latlng);
        existing.setStyle({
          color: "#fff",
          weight: 1,
          fillColor: camera.ok ? "#137333" : "#c5221f",
          fillOpacity: 0.92,
          radius: 5
        });
        existing.setPopupContent(cctvPopupHtml(camera));
        keep[camera.id] = existing;
        return;
      }
      var marker = L.circleMarker(latlng, {
        renderer: cctvRenderer,
        pane: "cctv",
        radius: 5,
        color: "#fff",
        weight: 1,
        fillColor: camera.ok ? "#137333" : "#c5221f",
        fillOpacity: 0.92
      });
      marker._iscCctv = camera;
      marker.bindTooltip(camera.name || camera.no_cctv || "CCTV", { direction: "top", offset: [0, -6], className: "iupk-tip" });
      marker.bindPopup(cctvPopupHtml(camera), { closeButton: true, maxWidth: 260 });
      marker.addTo(cctvLayer);
      keep[camera.id] = marker;
    });
    Object.keys(cctvById).forEach(function (id) {
      if (!keep[id]) {
        cctvLayer.removeLayer(cctvById[id]);
      }
    });
    cctvById = keep;
    if (showCctv && !map.hasLayer(cctvLayer)) {
      cctvLayer.addTo(map);
    }
  }

  function loadCctv(paint) {
    if (!cctvUrl) {
      return;
    }
    if (paint) {
      setText("hud-cctv-total", "…");
      var stack = document.getElementById("gm-cctv-cards");
      if (stack && !cctvCameras.length) {
        stack.innerHTML = "<article class=\"gm-hud-card is-empty\"><p class=\"gm-hud-kicker\">Memuat CCTV</p><p class=\"gm-hud-hint\" style=\"margin:0\">Mengambil kamera dan statistik site…</p></article>";
      }
    }
    fetch(cctvUrl, { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        cctvCameras = (payload && payload.cameras) || [];
        cctvSummary = (payload && payload.summary) || null;
        if (paint || railView === "cctv") {
          paintCctvHud();
          renderCctvCards();
          renderCctv();
          applyScope();
        }
      })
      .catch(function () {
        if (paint || railView === "cctv") {
          cctvCameras = [];
          cctvSummary = { total: 0, on: 0, off: 0, sites: [] };
          paintCctvHud();
          renderCctvCards();
        }
      });
  }

  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute("content") || "" : "";
  }

  function ivTypeOptions() {
    var types = ivTypes.length ? ivTypes : ["himbauan", "evakuasi", "penghentian_aktivitas", "dampingan", "lainnya"];
    var labels = Object.keys(ivTypeLabels).length ? ivTypeLabels : {
      himbauan: "Himbauan",
      evakuasi: "Evakuasi",
      penghentian_aktivitas: "Penghentian aktivitas",
      dampingan: "Dampingan",
      lainnya: "Lainnya"
    };
    return types.map(function (type) {
      return "<option value=\"" + esc(type) + "\">" + esc(labels[type] || type) + "</option>";
    }).join("");
  }

  function visibleInterventionTasks() {
    var needle = (ivQuery || "").trim().toLowerCase();
    return ivTasks.filter(function (row) {
      if (ivEntity && (row.entity || "person") !== ivEntity) {
        return false;
      }
      if (ivStatus && (row.status || "") !== ivStatus) {
        return false;
      }
      if (ivKind && (row.hazard_kind || "") !== ivKind) {
        return false;
      }
      if (ivSite && (row.site_code || "") !== ivSite) {
        return false;
      }
      if (!needle) {
        return true;
      }
      var hay = [row.name, row.sid, row.company, row.hazard_name, row.hazard_kind_label, row.site]
        .join(" ")
        .toLowerCase();
      return hay.indexOf(needle) !== -1;
    });
  }

  function paintInterventionHud() {
    var summary = ivSummary || {};
    var kinds = summary.kinds || {};
    var people = 0;
    var units = 0;
    ivTasks.forEach(function (row) {
      if ((row.entity || "person") === "unit") {
        units++;
      } else {
        people++;
      }
    });
    setText("hud-iv-total", summary.total != null ? summary.total : ivTasks.length);
    setText("hud-iv-open", summary.open != null ? summary.open : 0);
    setText("hud-iv-progress", summary.in_progress != null ? summary.in_progress : 0);
    setText("hud-iv-all", summary.total != null ? summary.total : ivTasks.length);
    setText("hud-iv-people", people);
    setText("hud-iv-units", units);
    setText("hud-iv-kind-employee_danger", kinds.employee_danger || 0);
    setText("hud-iv-kind-employee_competence", kinds.employee_competence || 0);
    setText("hud-iv-kind-unit_danger", kinds.unit_danger || 0);
    (summary.sites || []).forEach(function (row) {
      setText("hud-iv-" + row.code, row.total || 0);
    });
    document.querySelectorAll("[data-iv-entity]").forEach(function (el) {
      el.classList.toggle("is-on", (el.getAttribute("data-iv-entity") || "") === ivEntity);
    });
    document.querySelectorAll("[data-iv-status]").forEach(function (el) {
      el.classList.toggle("is-on", (el.getAttribute("data-iv-status") || "") === ivStatus && ivStatus !== "");
    });
    document.querySelectorAll("[data-iv-kind]").forEach(function (el) {
      el.classList.toggle("is-on", (el.getAttribute("data-iv-kind") || "") === ivKind && ivKind !== "");
    });
    document.querySelectorAll("[data-iv-site]").forEach(function (el) {
      el.classList.toggle("is-on", (el.getAttribute("data-iv-site") || "") === ivSite);
    });
  }

  function focusInterventionTask(row) {
    if (row && row.has_point && row.lat != null && row.lng != null) {
      map.setView([Number(row.lat), Number(row.lng)], Math.max(map.getZoom(), 15));
    } else if (row && !row.has_point) {
      toast("Task ini tidak punya koordinat GPS.");
    }
  }

  function openInterventionForm(card, row) {
    document.querySelectorAll(".gm-task").forEach(function (el) {
      el.classList.toggle("is-open", el === card);
      el.classList.toggle("is-on", el === card);
    });
    ivFocusId = row && row.id ? Number(row.id) : 0;
    focusInterventionTask(row);
  }

  var hazardPickerTarget = "pelapor";
  var hazardActiveRow = null;
  var hazardAutoFotoBlob = null;
  var hazardAutoFotoName = "";
  var hazardTrailFotoSeq = 0;

  function hazardModal() {
    return document.getElementById("gm-hazard-modal");
  }

  function hazardPicker() {
    return document.getElementById("gm-hazard-picker");
  }

  function setHazardMsg(text, isError) {
    var msg = document.getElementById("gm-hazard-msg");
    if (!msg) {
      return;
    }
    if (!text) {
      msg.hidden = true;
      msg.textContent = "";
      return;
    }
    msg.hidden = false;
    msg.textContent = text;
    msg.classList.toggle("is-error", !!isError);
  }

  function fillPersonFields(prefix, row) {
    var sid = document.getElementById("gm-hazard-" + prefix + "-sid");
    var npk = document.getElementById("gm-hazard-" + prefix + "-npk");
    var nama = document.getElementById("gm-hazard-" + prefix + "-nama");
    var jabatan = document.getElementById("gm-hazard-" + prefix + "-jabatan");
    if (sid) {
      sid.value = row.sid || "";
    }
    if (npk) {
      npk.value = row.npk || "";
    }
    if (nama) {
      nama.value = row.nama || "";
    }
    if (jabatan) {
      jabatan.value = row.jabatan || "";
    }
    if (prefix === "pelapor") {
      fillAccessCredentials(row);
    }
    if (prefix === "pic") {
      setPerusahaanFromPic(row.company || "");
    }
  }

  function setPerusahaanFromPic(company) {
    var select = document.getElementById("gm-hazard-perusahaan");
    if (!select) {
      return;
    }
    var value = String(company || "").trim();
    if (!value) {
      return;
    }
    var found = false;
    Array.prototype.forEach.call(select.options, function (opt) {
      if (String(opt.value).toLowerCase() === value.toLowerCase()) {
        opt.selected = true;
        found = true;
      }
    });
    if (!found) {
      var opt = document.createElement("option");
      opt.value = value;
      opt.textContent = value;
      opt.selected = true;
      select.appendChild(opt);
    }
  }

  function fillAccessCredentials(row) {
    var username = document.getElementById("gm-hazard-username");
    var password = document.getElementById("gm-hazard-password");
    if (username) {
      username.value = (row && row.username) || "";
    }
    if (password) {
      password.value = (row && row.password) || "";
    }
  }

  function clearAccessCredentials() {
    fillAccessCredentials({ username: "", password: "" });
  }

  function resolveHazardSiteOption(row) {
    var options = ["BMO 1", "BMO 2", "BMO 3", "SMO", "GMO", "LMO", "HO", "EXPLORASI", "MARINE"];
    if (!row) {
      return "";
    }
    var site = String(row.site || "").trim().toUpperCase();
    var code = String(row.site_code || "").trim().toUpperCase();
    var i;
    for (i = 0; i < options.length; i += 1) {
      if (site === options[i].toUpperCase() || code === options[i].toUpperCase()) {
        return options[i];
      }
    }
    if (site.indexOf("BMO 1") >= 0) return "BMO 1";
    if (site.indexOf("BMO 2") >= 0) return "BMO 2";
    if (site.indexOf("BMO 3") >= 0) return "BMO 3";
    if (site.indexOf("EKSPLORASI") >= 0 || code === "EKSPLORASI" || code === "EXPLORASI") {
      return "EXPLORASI";
    }
    if (site.indexOf("MARINE") >= 0 || code === "MARINE") return "MARINE";
    if (site === "HO" || code === "HO") return "HO";
    for (i = 0; i < options.length; i += 1) {
      if (options[i].indexOf(" ") === -1 && (code === options[i] || site === options[i])) {
        return options[i];
      }
    }
    return "";
  }

  function openHazardReport(row) {
    if (!ivCanCreate) {
      toast("Silakan login untuk mengirim laporan hazard.");
      return;
    }
    if (!mapsHazardReportsUrl) {
      toast("Endpoint laporan hazard belum tersedia.");
      return;
    }
    hazardActiveRow = row || null;
    var modal = hazardModal();
    var form = document.getElementById("gm-hazard-form");
    if (!modal || !form) {
      return;
    }
    form.reset();
    clearAccessCredentials();
    clearHazardAutoFoto();
    setHazardMsg("");
    var eventInput = document.getElementById("gm-hazard-event-id");
    if (eventInput) {
      eventInput.value = row && row.id ? String(row.id) : "";
    }
    var site = document.getElementById("gm-hazard-site");
    if (site) {
      site.value = resolveHazardSiteOption(row);
    }
    // Pelapor sengaja TIDAK diisi dari row (row.sid itu karyawan yang melanggar,
    // bukan pelapor) — user input SID manual, nama/jabatan menyusul dari lookup.
    fillAutoDeskripsiTemuan(row);
    fillAutoKetidaksesuaian();
    prepareHazardTrailFoto(row);
    modal.hidden = false;
  }

  function clearHazardAutoFoto() {
    hazardTrailFotoSeq += 1;
    hazardAutoFotoBlob = null;
    hazardAutoFotoName = "";
    var preview = document.getElementById("gm-hazard-foto-preview");
    var status = document.getElementById("gm-hazard-foto-status");
    var input = document.getElementById("gm-hazard-foto");
    if (preview) {
      if (preview.src && preview.src.indexOf("blob:") === 0) {
        try { URL.revokeObjectURL(preview.src); } catch (err) {}
      }
      preview.removeAttribute("src");
      preview.hidden = true;
      preview.setAttribute("hidden", "hidden");
    }
    if (status) {
      status.textContent = "";
    }
    if (input) {
      input.value = "";
    }
  }

  function assignHazardFotoFromBlob(blob, filename, statusText) {
    if (!blob) {
      return;
    }
    hazardAutoFotoBlob = blob;
    hazardAutoFotoName = filename || "besigma-trail-historis.png";
    var input = document.getElementById("gm-hazard-foto");
    if (input && typeof DataTransfer !== "undefined") {
      try {
        var dt = new DataTransfer();
        dt.items.add(new File([blob], hazardAutoFotoName, { type: blob.type || "image/png" }));
        input.files = dt.files;
      } catch (err) {
        // Fallback: blob tetap di-append saat submit.
      }
    }
    var preview = document.getElementById("gm-hazard-foto-preview");
    if (preview) {
      if (preview.src && preview.src.indexOf("blob:") === 0) {
        try { URL.revokeObjectURL(preview.src); } catch (e2) {}
      }
      preview.src = URL.createObjectURL(blob);
      preview.hidden = false;
      preview.removeAttribute("hidden");
    }
    var status = document.getElementById("gm-hazard-foto-status");
    if (status) {
      status.textContent = statusText || "Foto otomatis dari jejak GPS historis BeSigma (bisa diganti manual).";
    }
  }

  function clockHmFromIso(iso) {
    if (!iso) {
      return "";
    }
    try {
      var d = new Date(iso);
      if (isNaN(d.getTime())) {
        return "";
      }
      return d.toLocaleTimeString("id-ID", {
        hour: "2-digit",
        minute: "2-digit",
        hour12: false
      });
    } catch (err) {
      return "";
    }
  }

  function canvasToBlobPromise(canvas, type, quality) {
    return new Promise(function (resolve) {
      if (!canvas) {
        resolve(null);
        return;
      }
      if (typeof canvas.toBlob === "function") {
        canvas.toBlob(function (blob) {
          resolve(blob || null);
        }, type || "image/jpeg", quality == null ? 0.92 : quality);
        return;
      }
      try {
        var dataUrl = canvas.toDataURL(type || "image/jpeg", quality == null ? 0.92 : quality);
        var parts = dataUrl.split(",");
        var bin = atob(parts[1] || "");
        var arr = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i += 1) {
          arr[i] = bin.charCodeAt(i);
        }
        resolve(new Blob([arr], { type: type || "image/jpeg" }));
      } catch (err) {
        resolve(null);
      }
    });
  }

  function latLngToWorldPx(lat, lng, zoom) {
    var scale = Math.pow(2, zoom) * 256;
    var x = (Number(lng) + 180) / 360 * scale;
    var sin = Math.sin(Number(lat) * Math.PI / 180);
    sin = Math.min(Math.max(sin, -0.9999), 0.9999);
    var y = (0.5 - Math.log((1 + sin) / (1 - sin)) / (4 * Math.PI)) * scale;
    return { x: x, y: y };
  }

  function loadImageCors(url) {
    return new Promise(function (resolve) {
      var img = new Image();
      img.crossOrigin = "anonymous";
      var timer = setTimeout(function () {
        resolve(null);
      }, 4000);
      img.onload = function () {
        clearTimeout(timer);
        resolve(img);
      };
      img.onerror = function () {
        clearTimeout(timer);
        resolve(null);
      };
      img.src = url;
    });
  }

  /**
   * Snapshot satelit + jejak, diproyeksikan persis seperti view Leaflet saat ini
   * (setelah drawTrail/fitBounds), agar titik GPS sama dengan yang di maps.
   */
  function renderSatelliteTrailSnapshotBlob(row, points) {
    var pts = (points || []).map(function (p) {
      return { lat: Number(p.lat), lng: Number(p.lng), at: p.at || null };
    }).filter(function (p) {
      return !!p.lat && !!p.lng;
    });
    if (pts.length < 1) {
      return Promise.resolve(null);
    }

    map.invalidateSize(false);
    var size = map.getSize();
    if (!size || !size.x || !size.y) {
      return renderTrailSnapshotBlob(row, points);
    }

    var zoom = map.getZoom();
    var tileZoom = Math.floor(zoom);
    var scale = map.getZoomScale(zoom, tileZoom);
    var outW = Math.max(640, Math.round(size.x));
    var outH = Math.max(400, Math.round(size.y));
    // Samakan rasio dengan ukuran peta aktual.
    var maxW = 1280;
    if (outW > maxW) {
      var shrink = maxW / outW;
      outW = maxW;
      outH = Math.round(outH * shrink);
    }

    var containerScaleX = outW / size.x;
    var containerScaleY = outH / size.y;

    function toCanvasPoint(lat, lng) {
      var pt = map.latLngToContainerPoint(L.latLng(lat, lng));
      return {
        x: pt.x * containerScaleX,
        y: pt.y * containerScaleY
      };
    }

    // Pixel bounds pada tileZoom (WebMercator Leaflet).
    var nw = map.getBounds().getNorthWest();
    var se = map.getBounds().getSouthEast();
    var nwPx = map.project(nw, tileZoom);
    var sePx = map.project(se, tileZoom);
    var tileSize = 256;
    var minTileX = Math.floor(nwPx.x / tileSize) - 1;
    var maxTileX = Math.floor(sePx.x / tileSize) + 1;
    var minTileY = Math.floor(nwPx.y / tileSize) - 1;
    var maxTileY = Math.floor(sePx.y / tileSize) + 1;
    var maxIndex = Math.pow(2, tileZoom) - 1;
    minTileX = Math.max(0, minTileX);
    minTileY = Math.max(0, minTileY);
    maxTileX = Math.min(maxIndex, maxTileX);
    maxTileY = Math.min(maxIndex, maxTileY);

    var jobs = [];
    var tx;
    var ty;
    for (tx = minTileX; tx <= maxTileX; tx += 1) {
      for (ty = minTileY; ty <= maxTileY; ty += 1) {
        var tileUrl;
        if (wmtsProxyUrl && wmtsProxyUrl.indexOf("{z}") >= 0) {
          tileUrl = wmtsProxyUrl
            .replace("{z}", String(tileZoom))
            .replace("{x}", String(tx))
            .replace("{y}", String(ty));
        } else {
          tileUrl = "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/" +
            tileZoom + "/" + ty + "/" + tx;
        }
        jobs.push({ x: tx, y: ty, url: tileUrl });
      }
    }
    if (jobs.length > 64) {
      jobs = jobs.slice(0, 64);
    }

    return Promise.all(jobs.map(function (job) {
      return loadImageCors(job.url).then(function (img) {
        return { x: job.x, y: job.y, img: img };
      });
    })).then(function (tiles) {
      var loaded = tiles.filter(function (t) { return !!t.img; });
      var canvas = document.createElement("canvas");
      canvas.width = outW;
      canvas.height = outH;
      var ctx = canvas.getContext("2d");
      if (!ctx) {
        return null;
      }
      ctx.fillStyle = "#0b1220";
      ctx.fillRect(0, 0, outW, outH);

      if (loaded.length) {
        loaded.forEach(function (tile) {
          // Sudut NW tile di CRS tileZoom → container point peta saat ini.
          var tileNw = map.unproject([tile.x * tileSize, tile.y * tileSize], tileZoom);
          var tileSe = map.unproject([(tile.x + 1) * tileSize, (tile.y + 1) * tileSize], tileZoom);
          var pNw = map.latLngToContainerPoint(tileNw);
          var pSe = map.latLngToContainerPoint(tileSe);
          var dx = pNw.x * containerScaleX;
          var dy = pNw.y * containerScaleY;
          var dw = (pSe.x - pNw.x) * containerScaleX;
          var dh = (pSe.y - pNw.y) * containerScaleY;
          try {
            ctx.drawImage(tile.img, dx, dy, dw, dh);
          } catch (err) {}
        });
      }

      // Jejak — titik diproyeksi lewat Leaflet (sama dengan maps).
      ctx.strokeStyle = "#c5221f";
      ctx.lineWidth = 4;
      ctx.lineJoin = "round";
      ctx.lineCap = "round";
      ctx.beginPath();
      pts.forEach(function (p, idx) {
        var xy = toCanvasPoint(p.lat, p.lng);
        if (idx === 0) ctx.moveTo(xy.x, xy.y);
        else ctx.lineTo(xy.x, xy.y);
      });
      ctx.stroke();

      var step = Math.max(1, Math.floor(pts.length / 5));
      var i;
      for (i = step; i < pts.length - 1; i += step) {
        var mid = toCanvasPoint(pts[i].lat, pts[i].lng);
        ctx.beginPath();
        ctx.fillStyle = "#c5221f";
        ctx.arc(mid.x, mid.y, 5, 0, Math.PI * 2);
        ctx.fill();
        ctx.beginPath();
        ctx.fillStyle = "#fff";
        ctx.arc(mid.x, mid.y, 2.5, 0, Math.PI * 2);
        ctx.fill();
      }

      var start = toCanvasPoint(pts[0].lat, pts[0].lng);
      var end = toCanvasPoint(pts[pts.length - 1].lat, pts[pts.length - 1].lng);
      ctx.fillStyle = "#16a34a";
      ctx.beginPath();
      ctx.arc(start.x, start.y, 7, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = "#ea580c";
      ctx.beginPath();
      ctx.arc(end.x, end.y, 7, 0, Math.PI * 2);
      ctx.fill();

      var jam = clockHmFromIso(row && row.entered_at) || clockHmFromIso(pts[pts.length - 1].at);
      var tip = (row && (row.hazard_kind_label || row.hazard_name)) || "Pelanggaran Batas Bahaya Karyawan";
      if (jam) tip += " - " + jam;
      var tipW = Math.min(outW - 24, Math.max(220, tip.length * 7.2));
      var tipX = Math.min(outW - tipW - 12, Math.max(12, end.x - tipW / 2));
      var tipY = Math.max(58, end.y - 48);
      ctx.fillStyle = "rgba(255,255,255,0.95)";
      ctx.strokeStyle = "rgba(15,23,42,0.25)";
      ctx.lineWidth = 1;
      ctx.beginPath();
      if (typeof ctx.roundRect === "function") {
        ctx.roundRect(tipX, tipY, tipW, 34, 6);
      } else {
        ctx.rect(tipX, tipY, tipW, 34);
      }
      ctx.fill();
      ctx.stroke();
      ctx.fillStyle = "#0f172a";
      ctx.font = "bold 13px Segoe UI, Arial, sans-serif";
      ctx.fillText(tip, tipX + 10, tipY + 22);

      var when = formatHazardDateTime(row && row.entered_at);
      ctx.fillStyle = "rgba(15,23,42,0.72)";
      ctx.fillRect(0, 0, outW, 52);
      ctx.fillStyle = "#f8fafc";
      ctx.font = "bold 16px Segoe UI, Arial, sans-serif";
      ctx.fillText("[ Auto Input BeSigma ] Jejak GPS Historis", 14, 22);
      ctx.font = "12px Segoe UI, Arial, sans-serif";
      ctx.fillStyle = "#cbd5e1";
      ctx.fillText([
        (row && row.name) || "—",
        row && row.sid ? ("SID " + row.sid) : null,
        when.tanggal + " " + when.jam,
        pts.length + " titik",
        "z" + zoom.toFixed(1)
      ].filter(Boolean).join(" · "), 14, 42);

      return canvasToBlobPromise(canvas, "image/jpeg", 0.92);
    });
  }

  function waitMapReadyForCapture(ms) {
    return new Promise(function (resolve) {
      var done = false;
      function finish() {
        if (done) return;
        done = true;
        resolve();
      }
      map.once("moveend", function () {
        setTimeout(finish, 700);
      });
      setTimeout(finish, ms || 1600);
    });
  }

  function captureMapViewBlob() {
    return new Promise(function (resolve) {
      if (typeof html2canvas !== "function") {
        resolve(null);
        return;
      }
      var container = map.getContainer();
      if (!container) {
        resolve(null);
        return;
      }
      var modal = hazardModal();
      var finished = false;
      function finish(blob) {
        if (finished) {
          return;
        }
        finished = true;
        mapEl.classList.remove("is-capturing-hazard");
        if (modal) {
          modal.style.visibility = "";
        }
        resolve(blob || null);
      }
      if (modal && !modal.hidden) {
        modal.style.visibility = "hidden";
      }
      mapEl.classList.add("is-capturing-hazard");
      map.invalidateSize(false);

      var timer = setTimeout(function () {
        finish(null);
      }, 5000);

      html2canvas(container, {
        useCORS: true,
        allowTaint: false,
        backgroundColor: "#0b1220",
        logging: false,
        scale: 1,
        ignoreElements: function (el) {
          if (!el || !el.classList) {
            return false;
          }
          return el.classList.contains("leaflet-control-container")
            || el.classList.contains("gm-loading")
            || el.id === "gm-toast";
        }
      }).then(function (canvas) {
        clearTimeout(timer);
        return canvasToBlobPromise(canvas, "image/jpeg", 0.92);
      }).then(function (blob) {
        finish(blob);
      }).catch(function () {
        clearTimeout(timer);
        finish(null);
      });
    });
  }

  function renderTrailSnapshotBlob(row, points) {
    return new Promise(function (resolve) {
      var pts = (points || []).map(function (p) {
        return { lat: Number(p.lat), lng: Number(p.lng), at: p.at || null };
      }).filter(function (p) {
        return !!p.lat && !!p.lng;
      });
      if (!pts.length) {
        resolve(null);
        return;
      }

      var w = 960;
      var h = 540;
      var pad = 48;
      var minLat = pts[0].lat;
      var maxLat = pts[0].lat;
      var minLng = pts[0].lng;
      var maxLng = pts[0].lng;
      pts.forEach(function (p) {
        minLat = Math.min(minLat, p.lat);
        maxLat = Math.max(maxLat, p.lat);
        minLng = Math.min(minLng, p.lng);
        maxLng = Math.max(maxLng, p.lng);
      });
      var latSpan = Math.max(maxLat - minLat, 0.0008);
      var lngSpan = Math.max(maxLng - minLng, 0.0008);
      minLat -= latSpan * 0.08;
      maxLat += latSpan * 0.08;
      minLng -= lngSpan * 0.08;
      maxLng += lngSpan * 0.08;

      var canvas = document.createElement("canvas");
      canvas.width = w;
      canvas.height = h;
      var ctx = canvas.getContext("2d");
      if (!ctx) {
        resolve(null);
        return;
      }

      var grad = ctx.createLinearGradient(0, 0, w, h);
      grad.addColorStop(0, "#0f172a");
      grad.addColorStop(1, "#1e293b");
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, w, h);

      ctx.strokeStyle = "rgba(148,163,184,0.18)";
      ctx.lineWidth = 1;
      for (var gx = pad; gx < w - pad; gx += 40) {
        ctx.beginPath();
        ctx.moveTo(gx, pad + 36);
        ctx.lineTo(gx, h - pad);
        ctx.stroke();
      }
      for (var gy = pad + 36; gy < h - pad; gy += 40) {
        ctx.beginPath();
        ctx.moveTo(pad, gy);
        ctx.lineTo(w - pad, gy);
        ctx.stroke();
      }

      var when = formatHazardDateTime(row && row.entered_at);
      ctx.fillStyle = "#f8fafc";
      ctx.font = "bold 22px Segoe UI, Arial, sans-serif";
      ctx.fillText("[ Auto Input BeSigma ] Jejak GPS Historis", 24, 34);
      ctx.font = "14px Segoe UI, Arial, sans-serif";
      ctx.fillStyle = "#cbd5e1";
      ctx.fillText([
        (row && row.name) || "—",
        row && row.sid ? ("SID " + row.sid) : null,
        when.tanggal + " " + when.jam,
        (row && (row.hazard_name || row.hazard_kind_label)) || null
      ].filter(Boolean).join(" · "), 24, 56);

      function project(lat, lng) {
        var x = pad + ((lng - minLng) / (maxLng - minLng || 1)) * (w - pad * 2);
        var y = pad + 44 + ((maxLat - lat) / (maxLat - minLat || 1)) * (h - pad * 2 - 52);
        return [x, y];
      }

      ctx.strokeStyle = "#ef4444";
      ctx.lineWidth = 3.5;
      ctx.lineJoin = "round";
      ctx.lineCap = "round";
      ctx.beginPath();
      pts.forEach(function (p, idx) {
        var xy = project(p.lat, p.lng);
        if (idx === 0) ctx.moveTo(xy[0], xy[1]);
        else ctx.lineTo(xy[0], xy[1]);
      });
      ctx.stroke();

      var start = project(pts[0].lat, pts[0].lng);
      var end = project(pts[pts.length - 1].lat, pts[pts.length - 1].lng);
      ctx.fillStyle = "#22c55e";
      ctx.beginPath();
      ctx.arc(start[0], start[1], 7, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = "#f97316";
      ctx.beginPath();
      ctx.arc(end[0], end[1], 7, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = "#e2e8f0";
      ctx.font = "12px Segoe UI, Arial, sans-serif";
      ctx.fillText("Start", start[0] + 10, start[1] - 8);
      ctx.fillText("Akhir / pelanggaran", end[0] + 10, end[1] - 8);
      ctx.fillText(pts.length + " titik GPS", 24, h - 18);

      canvasToBlobPromise(canvas, "image/png", 0.92).then(resolve);
    });
  }

  function prepareHazardTrailFoto(row) {
    var status = document.getElementById("gm-hazard-foto-status");
    var seq = ++hazardTrailFotoSeq;
    if (!row || !postEventTrailUrl) {
      if (status) {
        status.textContent = "Jejak GPS tidak tersedia — unggah foto manual.";
      }
      return;
    }
    var entity = (row.entity || "person") === "unit" ? "unit" : "person";
    var id = entity === "unit"
      ? String(row.unit_id || "")
      : String(row.user_id || row.sid || "");
    if (!id) {
      if (status) {
        status.textContent = "ID Besigma belum ada — unggah foto manual.";
      }
      return;
    }
    if (status) {
      status.textContent = "Menyiapkan peta satelit + jejak GPS historis…";
    }
    var date = dateFromTimestamp(row.entered_at) || todayIsoDate();
    var sid = String((row && row.sid) || (row && row.id) || "trail").replace(/[^\w-]+/g, "");

    fetch(withQuery(postEventTrailUrl, {
      entity: entity,
      id: id,
      date: date
    }), { headers: { Accept: "application/json" }, credentials: "same-origin" })
      .then(function (res) {
        if (!res.ok) {
          throw new Error("HTTP " + res.status);
        }
        return res.json();
      })
      .then(function (payload) {
        if (seq !== hazardTrailFotoSeq) {
          return;
        }
        var points = (payload && payload.points) || [];
        if (!points.length) {
          if (status) {
            status.textContent = "Titik GPS belum cukup — unggah foto manual.";
          }
          return;
        }

        var jam = clockHmFromIso(row.entered_at) || clockHmFromIso(points[points.length - 1] && points[points.length - 1].at);
        var labelBase = row.hazard_kind_label || row.hazard_name || "Pelanggaran Batas Bahaya Karyawan";
        var violationLabel = jam ? (labelBase + " - " + jam) : labelBase;

        // Samakan view dengan maps: sembunyikan modal sebentar → fit trail → capture.
        var modal = hazardModal();
        if (modal && !modal.hidden) {
          modal.style.visibility = "hidden";
        }
        mapEl.classList.add("is-capturing-hazard");

        try {
          setBasemap("sgi");
          if (row.hazard_name || row.hazard_boundary_id || row.hazard_kind) {
            var feature = findViolatedBoundaryFeature(row);
            if (feature && feature.geometry) {
              clearViolatedBoundary();
              violationFocusLayer.addData(feature);
              violationFocusLayer.addTo(map);
            }
          }
          map.invalidateSize(false);
          drawTrail(row, points, { silent: true, violationLabel: violationLabel });
        } catch (err) {}

        return waitMapReadyForCapture(1800).then(function () {
          if (seq !== hazardTrailFotoSeq) {
            return null;
          }
          // Proyeksi titik = map.latLngToContainerPoint (sama dengan Leaflet di layar).
          return renderSatelliteTrailSnapshotBlob(row, points);
        }).then(function (satBlob) {
          mapEl.classList.remove("is-capturing-hazard");
          if (modal) {
            modal.style.visibility = "";
          }
          if (seq !== hazardTrailFotoSeq) {
            return;
          }
          if (satBlob) {
            assignHazardFotoFromBlob(
              satBlob,
              "besigma-trail-map-" + sid + "-" + date + ".jpg",
              "Foto otomatis disamakan dengan view maps (bisa diganti manual)."
            );
            return;
          }
          return renderTrailSnapshotBlob(row, points).then(function (schemaBlob) {
            if (seq !== hazardTrailFotoSeq) {
              return;
            }
            if (schemaBlob) {
              assignHazardFotoFromBlob(
                schemaBlob,
                "besigma-trail-" + sid + "-" + date + ".png",
                "Foto otomatis dari jejak GPS (mode skematik)."
              );
              return;
            }
            if (status) {
              status.textContent = "Gagal membuat foto otomatis — unggah foto manual.";
            }
          });
        }).catch(function () {
          mapEl.classList.remove("is-capturing-hazard");
          if (modal) {
            modal.style.visibility = "";
          }
          throw new Error("capture-failed");
        });
      })
      .catch(function () {
        if (seq !== hazardTrailFotoSeq) {
          return;
        }
        mapEl.classList.remove("is-capturing-hazard");
        var modal2 = hazardModal();
        if (modal2) {
          modal2.style.visibility = "";
        }
        if (status) {
          status.textContent = "Gagal memuat jejak GPS — unggah foto manual.";
        }
      });
  }

  function fillAutoKetidaksesuaian() {
    var utama = document.getElementById("gm-hazard-ketidaksesuaian");
    var sub = document.getElementById("gm-hazard-sub-ketidaksesuaian");
    if (utama) {
      utama.value = "Tingkah Laku Pekerja";
    }
    if (sub) {
      sub.value = "Pekerja berada di luar kabin di area tambang";
    }
  }

  function formatHazardDateTime(iso) {
    if (!iso) {
      return { tanggal: "—", jam: "—" };
    }
    try {
      var d = new Date(iso);
      if (isNaN(d.getTime())) {
        return { tanggal: String(iso), jam: "—" };
      }
      var tanggal = d.toLocaleDateString("id-ID", {
        day: "2-digit",
        month: "long",
        year: "numeric"
      });
      var jam = d.toLocaleTimeString("id-ID", {
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
        hour12: false
      });
      return { tanggal: tanggal, jam: jam };
    } catch (err) {
      return { tanggal: String(iso), jam: "—" };
    }
  }

  function buildAutoDeskripsiTemuan(row) {
    if (!row) {
      return "";
    }
    var nama = String(row.name || "—").trim() || "—";
    var sid = String(row.sid || "—").trim() || "—";
    var when = formatHazardDateTime(row.entered_at);
    var pelanggaran = String(
      row.hazard_name ||
      row.hazard_kind_label ||
      row.hazard_kind ||
      "pelanggaran boundary BeSigma"
    ).trim();
    var site = String(row.site || row.site_code || "").trim();
    var sitePart = site ? (" di site " + site) : "";
    return (
      "[ Auto Input BeSigma ] Terdapat karyawan atas nama " + nama +
      " dengan SID " + sid +
      " pada tanggal " + when.tanggal +
      " jam " + when.jam +
      sitePart +
      " melakukan pelanggaran: " + pelanggaran + "."
    );
  }

  function fillAutoDeskripsiTemuan(row) {
    var el = document.getElementById("gm-hazard-deskripsi");
    if (!el) {
      return;
    }
    el.value = buildAutoDeskripsiTemuan(row);
  }

  function hazardComboUrl(attrName) {
    if (attrName === "data-maps-hazard-lokasi-url") return mapsHazardLokasiUrl;
    if (attrName === "data-maps-hazard-detail-lokasi-url") return mapsHazardDetailLokasiUrl;
    if (attrName === "data-maps-hazard-pja-bc-url") return mapsHazardPjaBcUrl;
    if (attrName === "data-maps-hazard-pja-mitra-url") return mapsHazardPjaMitraUrl;
    return mapEl.getAttribute(attrName) || "";
  }

  function suggestPjaFromLokasi() {
    var lokasiEl = document.getElementById("gm-hazard-lokasi");
    var siteEl = document.getElementById("gm-hazard-site");
    var lokasi = lokasiEl ? String(lokasiEl.value || "").trim() : "";
    if (!lokasi || !mapsHazardPjaBcUrl) {
      return;
    }
    var url = mapsHazardPjaBcUrl + (mapsHazardPjaBcUrl.indexOf("?") >= 0 ? "&" : "?") +
      "lokasi=" + encodeURIComponent(lokasi) +
      "&site=" + encodeURIComponent(siteEl ? String(siteEl.value || "") : "");
    fetch(url, {
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
      credentials: "same-origin"
    })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        var suggest = payload && payload.suggest ? payload.suggest : null;
        if (!suggest) {
          return;
        }
        var bc = document.getElementById("gm-hazard-pja-bc");
        var mk = document.getElementById("gm-hazard-pja-mitra");
        if (bc && suggest.area_pja_bc && !String(bc.value || "").trim()) {
          bc.value = suggest.area_pja_bc;
          bc.dataset.gmComboConfirmed = "1";
        }
        if (mk && suggest.area_pja_mitra && !String(mk.value || "").trim()) {
          mk.value = suggest.area_pja_mitra;
          mk.dataset.gmComboConfirmed = "1";
        }
      })
      .catch(function () {});
  }

  function initHazardComboboxes() {
    var form = document.getElementById("gm-hazard-form");
    if (!form) {
      return;
    }

    function debounce(fn, wait) {
      var t = 0;
      return function () {
        var args = arguments;
        var self = this;
        clearTimeout(t);
        t = setTimeout(function () { fn.apply(self, args); }, wait);
      };
    }

    form.querySelectorAll("[data-gm-hazard-combo]").forEach(function (wrap) {
      var input = wrap.querySelector("input");
      var list = wrap.querySelector(".gm-hazard-combo-list");
      var urlAttr = wrap.getAttribute("data-url-attr") || "";
      var useSite = wrap.getAttribute("data-site-param") === "1";
      var useLokasi = wrap.getAttribute("data-lokasi-param") === "1";
      var clearTargets = String(wrap.getAttribute("data-clear-targets") || "")
        .split(",")
        .map(function (s) { return s.trim(); })
        .filter(Boolean);
      var lastItems = [];
      if (!input || !list || !urlAttr) {
        return;
      }

      function hideList() {
        list.hidden = true;
      }

      function renderItems(items) {
        lastItems = items || [];
        if (!lastItems.length) {
          list.innerHTML = "<li class=\"gm-hazard-combo-empty\">Tidak ada data</li>";
          list.hidden = false;
          return;
        }
        list.innerHTML = lastItems.map(function (item, idx) {
          var label = esc(item.label || item.value || "");
          return "<li><button type=\"button\" data-gm-combo-idx=\"" + idx + "\">" + label + "</button></li>";
        }).join("");
        list.hidden = false;
      }

      var fetchOptions = debounce(function () {
        var base = hazardComboUrl(urlAttr);
        if (!base) {
          renderItems([]);
          return;
        }
        var url = new URL(base, window.location.origin);
        var q = String(input.value || "").trim();
        if (q) {
          url.searchParams.set("q", q);
        }
        if (useSite) {
          var siteEl = document.getElementById("gm-hazard-site");
          if (siteEl && siteEl.value) {
            url.searchParams.set("site", siteEl.value);
          }
        }
        if (useLokasi) {
          var lokasiEl = document.getElementById("gm-hazard-lokasi");
          if (lokasiEl && lokasiEl.value) {
            url.searchParams.set("lokasi", lokasiEl.value);
          }
        }
        fetch(url.toString(), {
          headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
          credentials: "same-origin"
        })
          .then(function (res) { return res.json(); })
          .then(function (payload) { renderItems((payload && payload.data) || []); })
          .catch(function () { renderItems([]); });
      }, 250);

      input.addEventListener("focus", fetchOptions);
      input.addEventListener("input", function () {
        // Ketikan manual membatalkan status "sudah dipilih dari dropdown" —
        // lihat validateHazardCombos(), yang menolak submit kalau field ini
        // terisi tapi tidak dipilih dari daftar saran.
        delete input.dataset.gmComboConfirmed;
        clearTargets.forEach(function (sel) {
          var target = form.querySelector(sel);
          if (target) {
            target.value = "";
            delete target.dataset.gmComboConfirmed;
          }
        });
        fetchOptions();
      });
      input.addEventListener("blur", function () {
        setTimeout(hideList, 160);
      });
      list.addEventListener("mousedown", function (event) {
        event.preventDefault();
        var btn = event.target.closest("[data-gm-combo-idx]");
        if (!btn) {
          return;
        }
        var item = lastItems[parseInt(btn.getAttribute("data-gm-combo-idx"), 10)];
        if (!item) {
          return;
        }
        input.value = item.label || item.value || "";
        input.dataset.gmComboConfirmed = "1";
        hideList();
        if (input.id === "gm-hazard-lokasi") {
          clearTargets.forEach(function (sel) {
            var target = form.querySelector(sel);
            if (target) {
              target.value = "";
              delete target.dataset.gmComboConfirmed;
            }
          });
          suggestPjaFromLokasi();
        }
      });
    });

    var siteSelect = document.getElementById("gm-hazard-site");
    if (siteSelect) {
      siteSelect.addEventListener("change", function () {
        ["gm-hazard-lokasi", "gm-hazard-detail-lokasi", "gm-hazard-pja-bc", "gm-hazard-pja-mitra"].forEach(function (id) {
          var el = document.getElementById(id);
          if (el) {
            el.value = "";
          }
        });
      });
    }
  }

  function closeHazardReport() {
    var modal = hazardModal();
    if (modal) {
      modal.hidden = true;
    }
    hazardActiveRow = null;
    clearHazardAutoFoto();
  }

  function openHazardPicker(target) {
    hazardPickerTarget = target === "pic" ? "pic" : "pelapor";
    var picker = hazardPicker();
    var rows = document.getElementById("gm-hazard-picker-rows");
    var q = document.getElementById("gm-hazard-picker-q");
    if (rows) {
      rows.innerHTML = "<tr><td colspan=\"4\">Ketik minimal 2 karakter lalu Cari.</td></tr>";
    }
    if (q) {
      q.value = "";
      q.focus();
    }
    if (picker) {
      picker.hidden = false;
    }
  }

  function closeHazardPicker() {
    var picker = hazardPicker();
    if (picker) {
      picker.hidden = true;
    }
  }

  function lookupSysUserBySid(sid) {
    if (!mapsHazardSysUserUrl || !sid || String(sid).trim().length < 2) {
      return;
    }
    fetch(mapsHazardSysUserUrl + (mapsHazardSysUserUrl.indexOf("?") >= 0 ? "&" : "?") + "q=" + encodeURIComponent(String(sid).trim()), {
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" }
    })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        var user = payload && payload.user ? payload.user : null;
        if (!user) {
          clearAccessCredentials();
          setHazardMsg("SID tidak ditemukan di bcbeats.bep_vw_karyawan_sysuser_user_role.", true);
          return;
        }
        fillPersonFields("pelapor", user);
        setHazardMsg("Akses terisi dari SID " + (user.sid || sid) + ".", false);
      })
      .catch(function () {
        clearAccessCredentials();
        setHazardMsg("Gagal lookup SID ke hse_automation.", true);
      });
  }

  function lookupSidFill(prefix, sid) {
    if (prefix === "pelapor") {
      lookupSysUserBySid(sid);
      return;
    }
    if (!mapsHazardEmployeesUrl || !sid || String(sid).trim().length < 2) {
      return;
    }
    fetch(mapsHazardEmployeesUrl + (mapsHazardEmployeesUrl.indexOf("?") >= 0 ? "&" : "?") + "q=" + encodeURIComponent(String(sid).trim()), {
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" }
    })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        var list = (payload && payload.results) || [];
        var hit = list.find(function (r) {
          return String(r.sid || "").toUpperCase() === String(sid).toUpperCase();
        }) || list[0];
        if (hit) {
          fillPersonFields(prefix, hit);
        }
      })
      .catch(function () {});
  }

  function runHazardEmployeeSearch() {
    var qEl = document.getElementById("gm-hazard-picker-q");
    var rows = document.getElementById("gm-hazard-picker-rows");
    var q = qEl ? String(qEl.value || "").trim() : "";
    if (!rows) {
      return;
    }
    if (q.length < 2) {
      rows.innerHTML = "<tr><td colspan=\"4\">Minimal 2 karakter.</td></tr>";
      return;
    }
    if (!mapsHazardEmployeesUrl) {
      rows.innerHTML = "<tr><td colspan=\"4\">Lookup karyawan tidak tersedia.</td></tr>";
      return;
    }
    rows.innerHTML = "<tr><td colspan=\"4\">Mencari…</td></tr>";
    var controller = typeof AbortController !== "undefined" ? new AbortController() : null;
    var timer = setTimeout(function () {
      if (controller) {
        controller.abort();
      }
    }, 12000);
    fetch(mapsHazardEmployeesUrl + (mapsHazardEmployeesUrl.indexOf("?") >= 0 ? "&" : "?") + "q=" + encodeURIComponent(q), {
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
      signal: controller ? controller.signal : undefined,
      credentials: "same-origin"
    })
      .then(function (res) {
        return res.text().then(function (text) {
          var payload = null;
          try {
            payload = text ? JSON.parse(text) : null;
          } catch (err) {
            payload = null;
          }
          return { ok: res.ok, status: res.status, payload: payload };
        });
      })
      .then(function (pack) {
        clearTimeout(timer);
        if (!pack.payload) {
          rows.innerHTML = "<tr><td colspan=\"4\">Respons tidak valid (login/session?). Refresh halaman.</td></tr>";
          return;
        }
        var list = pack.payload.results || [];
        if (!pack.ok || !list.length) {
          rows.innerHTML = "<tr><td colspan=\"4\">" + esc(pack.payload.message || "Tidak ada hasil.") + "</td></tr>";
          return;
        }
        rows.innerHTML = "";
        list.forEach(function (row) {
          var tr = document.createElement("tr");
          tr.innerHTML =
            "<td>" + esc(row.sid || "—") + "</td>" +
            "<td>" + esc(row.npk || "—") + "</td>" +
            "<td>" + esc(row.nama || "—") + "</td>" +
            "<td><button type=\"button\" class=\"gm-hazard-pick\">Pilih</button></td>";
          tr.querySelector(".gm-hazard-pick").addEventListener("click", function () {
            fillPersonFields(hazardPickerTarget, row);
            closeHazardPicker();
          });
          rows.appendChild(tr);
        });
      })
      .catch(function (err) {
        clearTimeout(timer);
        var msg = err && err.name === "AbortError"
          ? "Timeout mencari karyawan. Coba SID exact (contoh S69PK)."
          : "Gagal mencari karyawan.";
        rows.innerHTML = "<tr><td colspan=\"4\">" + msg + "</td></tr>";
      });
  }

  function validateHazardCombos(form) {
    var invalid = [];
    form.querySelectorAll("[data-gm-hazard-combo]").forEach(function (wrap) {
      var input = wrap.querySelector("input");
      if (!input) {
        return;
      }
      var value = String(input.value || "").trim();
      if (value === "" || input.dataset.gmComboConfirmed === "1") {
        return;
      }
      var labelEl = wrap.closest("label");
      var labelText = labelEl && labelEl.firstChild
        ? String(labelEl.firstChild.textContent || "").trim()
        : (input.name || "field");
      invalid.push(labelText || (input.name || "field"));
    });
    return invalid;
  }

  function submitHazardReport(form) {
    if (!mapsHazardReportsUrl) {
      setHazardMsg("Endpoint laporan hazard belum tersedia.", true);
      return;
    }
    // Lokasi/Detail Lokasi/Area PJA harus dipilih dari dropdown saran, bukan
    // ketikan bebas — kalau isinya belum pernah dipilih dari daftar, tolak
    // submit di sini (client-side), sebelum sempat kirim ke server.
    var invalidCombos = validateHazardCombos(form);
    if (invalidCombos.length) {
      var message = "Pilih dari daftar saran dulu untuk: " + invalidCombos.join(", ") + ".";
      setHazardMsg(message, true);
      toast(message);
      return;
    }
    var data = new FormData(form);
    data.set("is_observasi_area_kritis", data.get("is_observasi_area_kritis") ? "1" : "0");
    // Selalu simpan ke DB — jangan kirim flag demo.
    data.delete("demo");
    var fotoField = data.get("foto");
    var hasFoto = fotoField && typeof fotoField === "object" && Number(fotoField.size || 0) > 0;
    if (!hasFoto && hazardAutoFotoBlob) {
      data.set("foto", hazardAutoFotoBlob, hazardAutoFotoName || "besigma-trail-historis.png");
    }
    setHazardMsg("Mengirim…", false);
    fetch(mapsHazardReportsUrl, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "X-CSRF-TOKEN": csrfToken(),
        "X-Requested-With": "XMLHttpRequest"
      },
      body: data
    })
      .then(function (res) {
        return res.json().then(function (payload) {
          return { ok: res.ok, status: res.status, payload: payload };
        });
      })
      .then(function (pack) {
        if (!pack.ok) {
          var err = (pack.status === 401 || pack.status === 403 || pack.status === 419)
            ? "Sesi login berakhir — muat ulang halaman lalu login kembali untuk menyimpan laporan."
            : (pack.payload && pack.payload.message
              ? pack.payload.message
              : (pack.payload && pack.payload.errors
                ? Object.values(pack.payload.errors).flat().join(" ")
                : "Gagal mengirim laporan hazard."));
          setHazardMsg(err, true);
          toast(err);
          return;
        }
        var persisted = !!(pack.payload && pack.payload.persisted);
        var rid = pack.payload && pack.payload.report_id ? String(pack.payload.report_id) : "";
        if (persisted) {
          setHazardMsg("Tersimpan ke database" + (rid ? (" (ID " + rid + ")") : "") + ".", false);
          toast(pack.payload.message || ("Laporan hazard tersimpan" + (rid ? (" #" + rid) : "") + "."));
        } else {
          setHazardMsg("Gagal menyimpan ke database. Coba lagi atau hubungi admin.", true);
          toast("Gagal menyimpan laporan hazard ke database.");
        }
        clearHazardAutoFoto();
        closeHazardReport();
        loadInterventions(true);
        loadHazardReports(railView === "interventions");
        if (railView === "historical") {
          loadHistorical(true);
        }
      })
      .catch(function () {
        setHazardMsg("Gagal mengirim laporan hazard.", true);
      });
  }

  function submitIntervention(row, form) {
    openHazardReport(row);
  }

  function renderInterventionCards() {
    var target = document.getElementById("gm-iv-cards");
    if (!target) {
      return;
    }
    var rows = visibleInterventionTasks();
    target.innerHTML = "";
    if (!rows.length) {
      var empty = document.createElement("article");
      empty.className = "gm-hud-card is-empty";
      empty.innerHTML = "<p class=\"gm-hud-kicker\">Tidak ada task</p><p class=\"gm-hud-hint\" style=\"margin:0\">Tidak ada pelanggaran aktif untuk filter ini.</p>";
      target.appendChild(empty);
      replayViewAnim();
      return;
    }
    rows.slice(0, 80).forEach(function (row, i) {
      var card = document.createElement("article");
      card.className = "gm-hud-card gm-task" + (Number(row.id) === ivFocusId ? " is-on is-open" : "");
      card.style.animationDelay = (0.06 + i * 0.03) + "s";
      var isInProgress = row.status === "in_progress";
      var tagClass = isInProgress ? "tag" : "tag is-in";
      var tagText = isInProgress ? "Sudah terlaporkan" : "Open";
      if ((row.entity || "person") === "unit") {
        tagClass += " is-unit";
      }
      var meta = [row.sid, row.hazard_kind_label || row.hazard_name, row.site || row.site_code, formatDuration(row.duration_seconds)]
        .filter(Boolean)
        .join(" · ");
      var formHtml = ivCanCreate && !isInProgress
        ? "<div class=\"gm-task-form\">" +
          "<div class=\"gm-task-actions\">" +
          "<button type=\"button\" class=\"gm-task-hazard\">Laporan Hazard</button>" +
          "</div></div>"
        : "";
      card.innerHTML =
        "<button type=\"button\" class=\"gm-task-head\">" +
        "<span class=\"gm-pin " + ((row.entity || "person") === "unit" ? "unit" : "people") + "\">" + pinSvg() + "</span>" +
        "<span class=\"copy\"><b>" + esc(row.name || row.sid || "Task") + "</b><span class=\"meta\">" + esc(meta) + "</span></span>" +
        "<span class=\"" + tagClass + "\">" + tagText + "</span>" +
        "</button>" + formHtml;
      card.querySelector(".gm-task-head").addEventListener("click", function () {
        openInterventionForm(card, row);
        loadInterventionTrail(row);
      });
      var hazardBtn = card.querySelector(".gm-task-hazard");
      if (hazardBtn) {
        hazardBtn.addEventListener("click", function (event) {
          event.preventDefault();
          openInterventionForm(card, row);
          openHazardReport(row);
        });
      }
      target.appendChild(card);
    });
    replayViewAnim();
  }

  function loadInterventionTrail(row) {
    if (!postEventTrailUrl || !row) {
      toast("Jejak GPS tidak tersedia.");
      return;
    }
    var entity = (row.entity || "person") === "unit" ? "unit" : "person";
    var id = entity === "unit"
      ? String(row.unit_id || "")
      : String(row.user_id || row.sid || "");
    if (!id) {
      toast("ID Besigma belum ada pada task ini — sync pelanggaran dulu.");
      if (row.has_point && row.lat != null && row.lng != null) {
        map.setView([Number(row.lat), Number(row.lng)], Math.max(map.getZoom(), 15));
      }
      return;
    }
    var date = dateFromTimestamp(row.entered_at) || todayIsoDate();
    toast("Memuat jalur GPS…");
    fetch(withQuery(postEventTrailUrl, {
      entity: entity,
      id: id,
      date: date
    }), { headers: { Accept: "application/json" } })
      .then(function (res) {
        if (!res.ok) {
          throw new Error("HTTP " + res.status);
        }
        return res.json();
      })
      .then(function (payload) {
        drawTrail(row, (payload && payload.points) || [], {
          violationLabel: row.hazard_kind_label || row.hazard_name || ""
        });
        var count = (payload && payload.point_count) || ((payload && payload.points) || []).length;
        if (count) {
          toast((row.name || row.sid || "Task") + ": " + count + " titik GPS (" + date + ")");
        }
      })
      .catch(function () {
        toast("Gagal memuat jejak GPS. Coba lagi.");
        if (row.has_point && row.lat != null && row.lng != null) {
          map.setView([Number(row.lat), Number(row.lng)], Math.max(map.getZoom(), 15));
        }
      });
  }

  // Alarm suara "beep beep" untuk pelanggaran baru di menu Intervensi.
  // Dibangkitkan lewat Web Audio API (osilator) supaya tidak perlu file
  // audio tambahan. AudioContext baru boleh dibuat/di-resume setelah ada
  // interaksi user (kebijakan autoplay browser) — lihat unlockIvAudioOnce().
  var ivAudioCtx = null;

  function ivEnsureAudioCtx() {
    if (ivAudioCtx) {
      return ivAudioCtx;
    }
    try {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      ivAudioCtx = Ctx ? new Ctx() : null;
    } catch (err) {
      ivAudioCtx = null;
    }
    return ivAudioCtx;
  }

  function unlockIvAudioOnce() {
    ivEnsureAudioCtx();
    if (ivAudioCtx && ivAudioCtx.state === "suspended") {
      ivAudioCtx.resume().catch(function () {});
    }
  }

  function playIvViolationBeep() {
    if (ivSoundMuted) {
      return;
    }
    var ctx = ivEnsureAudioCtx();
    if (!ctx) {
      return;
    }
    if (ctx.state === "suspended") {
      ctx.resume().catch(function () {});
    }
    var beepDuration = 0.15;
    var gap = 0.12;
    for (var i = 0; i < 2; i++) {
      var start = ctx.currentTime + i * (beepDuration + gap);
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.type = "square";
      osc.frequency.value = 880;
      gain.gain.setValueAtTime(0.0001, start);
      gain.gain.exponentialRampToValueAtTime(0.35, start + 0.01);
      gain.gain.exponentialRampToValueAtTime(0.0001, start + beepDuration);
      osc.connect(gain).connect(ctx.destination);
      osc.start(start);
      osc.stop(start + beepDuration);
    }
  }

  // Bandingkan task terbuka sekarang dengan snapshot sebelumnya; task ID yang
  // baru muncul = pelanggaran baru. ivKnownTaskIds null berarti belum ada
  // baseline (load pertama) — sengaja TIDAK bunyi supaya task yang sudah
  // ada sebelum halaman dibuka tidak dianggap "baru".
  function detectNewIvViolations(tasks) {
    var currentIds = {};
    var isFirstLoad = ivKnownTaskIds === null;
    var newOnes = [];
    tasks.forEach(function (row) {
      var id = Number(row.id);
      if (!id) {
        return;
      }
      currentIds[id] = true;
      if (!isFirstLoad && !ivKnownTaskIds[id]) {
        newOnes.push(row);
      }
    });
    ivKnownTaskIds = currentIds;
    if (isFirstLoad || !newOnes.length) {
      return;
    }
    playIvViolationBeep();
    var label = newOnes.length === 1
      ? "Pelanggaran baru: " + (newOnes[0].name || newOnes[0].sid || "seseorang") + " — " + (newOnes[0].hazard_kind_label || newOnes[0].hazard_name || "masuk zona bahaya")
      : newOnes.length + " pelanggaran baru terdeteksi.";
    toast(label);
  }

  // Unit di-hide dulu dari menu Intervensi (permintaan user) — task dengan
  // entity "unit" difilter di sini dan summary dihitung ulang dari task yang
  // tersisa, supaya angka HUD (total/open/on progress/site) tetap konsisten
  // dengan kartu yang benar-benar tampil. Tinggal hapus filter ini untuk
  // menampilkan unit lagi.
  function ivSummaryFromTasks(tasks) {
    var open = 0;
    var inProgress = 0;
    var kinds = { employee_danger: 0, employee_competence: 0, unit_danger: 0 };
    var siteCounts = { BMO: 0, LMO: 0, GMO: 0, SMO: 0, PUNAN: 0 };
    tasks.forEach(function (row) {
      if ((row.status || "") === "in_progress") {
        inProgress++;
      } else {
        open++;
      }
      var kind = row.hazard_kind || "";
      if (Object.prototype.hasOwnProperty.call(kinds, kind)) {
        kinds[kind]++;
      }
      var code = row.site_code || "";
      if (code && Object.prototype.hasOwnProperty.call(siteCounts, code)) {
        siteCounts[code]++;
      }
    });
    var sites = Object.keys(siteCounts).map(function (code) {
      return { code: code, total: siteCounts[code] };
    });
    return { total: tasks.length, open: open, in_progress: inProgress, kinds: kinds, sites: sites };
  }

  function loadInterventions(paint) {
    if (!mapsInterventionsUrl) {
      return;
    }
    if (paint) {
      setText("hud-iv-total", "…");
      var stack = document.getElementById("gm-iv-cards");
      if (stack && !ivTasks.length) {
        stack.innerHTML = "<article class=\"gm-hud-card is-empty\"><p class=\"gm-hud-kicker\">Memuat task</p><p class=\"gm-hud-hint\" style=\"margin:0\">Mengambil pelanggaran aktif dari database lokal…</p></article>";
      }
    }
    fetch(mapsInterventionsUrl, { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        var rawTasks = (payload && payload.tasks) || [];
        ivTasks = rawTasks.filter(function (row) { return (row.entity || "person") !== "unit"; });
        ivSummary = ivSummaryFromTasks(ivTasks);
        ivTypes = (payload && payload.types) || [];
        ivTypeLabels = (payload && payload.type_labels) || {};
        ivCanCreate = !!(payload && payload.can_create);
        detectNewIvViolations(ivTasks);
        if (paint || railView === "interventions") {
          paintInterventionHud();
          renderInterventionCards();
        }
      })
      .catch(function () {
        if (paint || railView === "interventions") {
          ivTasks = [];
          ivSummary = { total: 0, open: 0, in_progress: 0, kinds: {}, sites: [] };
          paintInterventionHud();
          renderInterventionCards();
        }
      });
  }

  function hazardReportStatusTag(row) {
    var status = (row && row.status) || "submitted";
    var label = (row && row.status_label) || status;
    var tagClass = "tag";
    if (status === "verified" || status === "closed") {
      tagClass = "tag is-in";
    } else if (status === "rejected") {
      tagClass = "tag is-unit";
    }
    return "<span class=\"" + tagClass + "\">" + esc(label) + "</span>";
  }

  function hazardReportDetailHtml(row) {
    var rows = [];
    if (row.nama_pelapor || row.sid_pelapor) {
      rows.push(["Pelapor", [row.nama_pelapor, row.sid_pelapor, row.jabatan_pelapor].filter(Boolean).join(" · ")]);
    }
    if (row.perusahaan) {
      rows.push(["Perusahaan", row.perusahaan]);
    }
    if (row.pic_nama) {
      rows.push(["PIC", row.pic_nama + (row.pic_jabatan ? " · " + row.pic_jabatan : "")]);
    }
    if (row.detail_lokasi) {
      rows.push(["Detail lokasi", row.detail_lokasi]);
    }
    if (row.sub_ketidaksesuaian) {
      rows.push(["Sub ketidaksesuaian", row.sub_ketidaksesuaian]);
    }
    if (row.quick_action) {
      rows.push(["Quick action", row.quick_action]);
    }
    if (row.deskripsi_temuan) {
      rows.push(["Deskripsi temuan", row.deskripsi_temuan]);
    }
    if (row.event_status) {
      rows.push(["Status event", row.event_status]);
    }
    if (row.intervention_status) {
      rows.push(["Status intervensi", row.intervention_status]);
    }
    var body = rows.map(function (pair) {
      return "<p class=\"gm-hud-hint\" style=\"margin:4px 0\"><b>" + esc(pair[0]) + ":</b> " + esc(pair[1]) + "</p>";
    }).join("");
    var actions = "";
    if (row.has_point || row.show_url) {
      actions = "<div class=\"gm-task-actions\">" +
        (row.has_point ? "<button type=\"button\" class=\"gm-hr-map\">Lihat di peta</button>" : "") +
        (row.show_url ? "<a href=\"" + esc(row.show_url) + "\">Form bukti</a>" : "") +
        "</div>";
    }
    return "<div class=\"gm-task-form\">" + body + actions + "</div>";
  }

  function hazardReportCardHtml(row, i) {
    // Nama di kartu = orang yang MELANGGAR (row.violator_name, dari event
    // Besigma terkait), BUKAN nama pelapor — sengaja tidak fallback ke
    // nama/SID pelapor supaya tidak tertukar.
    var meta = [row.violator_sid, row.site, row.lokasi, row.ketidaksesuaian]
      .filter(Boolean)
      .join(" · ");
    var when = formatWhen(row.created_at) || "";
    return (
      "<article class=\"gm-hud-card gm-task\" data-hr-id=\"" + row.id + "\" style=\"animation-delay:" + (0.06 + i * 0.03) + "s\">" +
      "<button type=\"button\" class=\"gm-task-head\">" +
      "<span class=\"gm-pin people\">" + pinSvg() + "</span>" +
      "<span class=\"copy\"><b>" + esc(row.violator_name || "Laporan #" + row.id) + "</b>" +
      "<span class=\"meta\">" + esc(meta) + (when ? " · " + esc(when) : "") + "</span></span>" +
      hazardReportStatusTag(row) +
      "</button>" +
      hazardReportDetailHtml(row) +
      "</article>"
    );
  }

  function bindHazardReportCardEvents(containerId, rowsGetter) {
    var el = document.getElementById(containerId);
    if (!el || el.getAttribute("data-hr-bound") === "1") {
      return;
    }
    el.setAttribute("data-hr-bound", "1");
    el.addEventListener("click", function (event) {
      var card = event.target.closest("[data-hr-id]");
      if (!card) {
        return;
      }
      var id = Number(card.getAttribute("data-hr-id"));
      var row = rowsGetter().find(function (r) { return Number(r.id) === id; });
      if (event.target.closest(".gm-hr-map")) {
        event.preventDefault();
        if (row && row.has_point && row.lat != null && row.lng != null) {
          map.setView([Number(row.lat), Number(row.lng)], Math.max(map.getZoom(), 15));
        } else {
          toast("Laporan ini tidak punya koordinat GPS.");
        }
        return;
      }
      if (event.target.closest(".gm-task-head")) {
        el.querySelectorAll(".gm-task").forEach(function (c) {
          c.classList.toggle("is-open", c === card && !c.classList.contains("is-open"));
        });
      }
    });
  }

  function renderHazardReportCards() {
    var target = document.getElementById("gm-hr-cards");
    if (!target) {
      return;
    }
    target.innerHTML = "";
    if (!hrReports.length) {
      target.innerHTML = "<article class=\"gm-hud-card is-empty\"><p class=\"gm-hud-kicker\">Belum ada laporan</p><p class=\"gm-hud-hint\" style=\"margin:0\">Belum ada laporan hazard yang ter-intervensi.</p></article>";
      return;
    }
    target.innerHTML = hrReports.slice(0, 80).map(hazardReportCardHtml).join("");
  }

  function paintHazardReportsHud() {
    var summary = hrSummary || {};
    setText("hud-hr-total", summary.total != null ? summary.total : hrReports.length);
  }

  function loadHazardReports(paint) {
    if (!mapsHazardReportsListUrl) {
      return;
    }
    fetch(mapsHazardReportsListUrl, { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        hrReports = (payload && payload.reports) || [];
        hrSummary = (payload && payload.summary) || null;
        if (paint || railView === "interventions") {
          paintHazardReportsHud();
          renderHazardReportCards();
        }
      })
      .catch(function () {
        if (paint || railView === "interventions") {
          hrReports = [];
          hrSummary = { total: 0, by_status: {} };
          paintHazardReportsHud();
          renderHazardReportCards();
        }
      });
  }

  function visibleHistoricalReports() {
    var needle = (histQuery || "").trim().toLowerCase();
    return histReports.filter(function (row) {
      if (histStatus && (row.status || "") !== histStatus) {
        return false;
      }
      if (!needle) {
        return true;
      }
      var hay = [row.nama_pelapor, row.sid_pelapor, row.site, row.lokasi, row.perusahaan, row.ketidaksesuaian, row.deskripsi_temuan]
        .join(" ")
        .toLowerCase();
      return hay.indexOf(needle) !== -1;
    });
  }

  function paintHistoricalHud() {
    var summary = histSummary || {};
    var byStatus = summary.by_status || {};
    setText("hud-hist-total", summary.total != null ? summary.total : histReports.length);
    setText("hud-hist-all", summary.total != null ? summary.total : histReports.length);
    setText("hud-hist-submitted", byStatus.submitted || 0);
    setText("hud-hist-open", byStatus.open || 0);
    setText("hud-hist-in_progress", byStatus.in_progress || 0);
    setText("hud-hist-closed", byStatus.closed || 0);
    setText("hud-hist-verified", byStatus.verified || 0);
    document.querySelectorAll("[data-hist-status]").forEach(function (el) {
      var value = el.getAttribute("data-hist-status") || "";
      el.classList.toggle("is-on", value === "" ? histStatus === "" : value === histStatus);
    });
  }

  function renderHistoricalCards() {
    var target = document.getElementById("gm-hist-cards");
    if (!target) {
      return;
    }
    var rows = visibleHistoricalReports();
    if (!rows.length) {
      target.innerHTML = "<article class=\"gm-hud-card is-empty\"><p class=\"gm-hud-kicker\">Tidak ada laporan</p><p class=\"gm-hud-hint\" style=\"margin:0\">Tidak ada laporan hazard untuk filter ini.</p></article>";
      return;
    }
    target.innerHTML = rows.slice(0, 150).map(hazardReportCardHtml).join("");
  }

  function loadHistorical(paint) {
    if (!mapsHazardReportsHistoricalUrl) {
      return;
    }
    if (paint) {
      setText("hud-hist-total", "…");
      var stack = document.getElementById("gm-hist-cards");
      if (stack && !histReports.length) {
        stack.innerHTML = "<article class=\"gm-hud-card is-empty\"><p class=\"gm-hud-kicker\">Memuat riwayat</p><p class=\"gm-hud-hint\" style=\"margin:0\">Mengambil riwayat laporan hazard…</p></article>";
      }
    }
    fetch(mapsHazardReportsHistoricalUrl, { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        histReports = (payload && payload.reports) || [];
        histSummary = (payload && payload.summary) || null;
        histStatusLabels = (payload && payload.status_labels) || {};
        if (paint || railView === "historical") {
          paintHistoricalHud();
          renderHistoricalCards();
        }
      })
      .catch(function () {
        if (paint || railView === "historical") {
          histReports = [];
          histSummary = { total: 0, by_status: {} };
          paintHistoricalHud();
          renderHistoricalCards();
        }
      });
  }

  function pobFetchUrl(fresh) {
    if (!fresh) {
      return pobUrl;
    }
    return pobUrl + (pobUrl.indexOf("?") >= 0 ? "&" : "?") + "fresh=1";
  }

  function loadPob(fresh) {
    if (!pobUrl) {
      return;
    }
    fetch(pobFetchUrl(!!fresh), { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json(); })
      .then(function (payload) {
        paintHud(payload || {});
        renderPeople((payload && payload.people) || []);
        renderHazards((payload && payload.hazard_features) || []);
        applyScope();
        // Warm sync Intervensi dari data live yang sama dengan Beranda.
        if (payload && payload.source === "live" && mapsInterventionsUrl) {
          loadInterventions(railView === "interventions");
        }
      })
      .catch(function () {});
  }

  addLabels();
  fitOps();
  renderList();
  loadBesigma();
  loadPob(true);
  window.setInterval(function () {
    loadPob(false);
  }, 10000);

  document.querySelectorAll("[data-hud-site]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      setHudSite(btn.getAttribute("data-hud-site") || "");
    });
  });
  document.querySelectorAll("[data-roster]").forEach(function (btn) {
    btn.addEventListener("click", function (event) {
      event.preventDefault();
      event.stopPropagation();
      var type = btn.getAttribute("data-roster") || "";
      if (type === "checkin") {
        openRoster({ type: "checkin", safety: "", kind: "" });
        return;
      }
      if (type === "in") {
        openRoster({ type: "in", safety: "", kind: "" });
        return;
      }
      if (type === "out") {
        openRoster({ type: "out", safety: "", kind: "" });
        return;
      }
      if (type === "unknown") {
        openRoster({ type: "unknown", safety: "", kind: "" });
        return;
      }
      if (type === "both" || type === "gap_br" || type === "gap_rb" || type === "current") {
        openRoster({ type: type, safety: "", kind: "" });
        return;
      }
      if (type === "safe") {
        openRoster({ type: "in", safety: "safe", kind: "" });
        return;
      }
      if (type === "unsafe") {
        openRoster({ type: "in", safety: "unsafe", kind: "" });
        return;
      }
      if (type === "kind") {
        openRoster({ type: "kind", safety: "", kind: btn.getAttribute("data-kind") || "" });
      }
    });
  });
  var safetyCard = document.getElementById("gm-safety-card");
  if (safetyCard) {
    safetyCard.addEventListener("click", function (event) {
      if (event.target.closest("[data-roster], [data-hud-site], a, button")) {
        return;
      }
      openRoster({ type: "in", safety: "", kind: "" });
    });
    safetyCard.addEventListener("keydown", function (event) {
      if (event.key !== "Enter" && event.key !== " ") {
        return;
      }
      event.preventDefault();
      openRoster({ type: "in", safety: "", kind: "" });
    });
  }
  var rfidCard = document.getElementById("gm-rfid-card");
  if (rfidCard) {
    rfidCard.addEventListener("click", function (event) {
      if (event.target.closest("[data-roster], a, button")) {
        return;
      }
      openRoster({ type: "both", safety: "", kind: "" });
    });
    rfidCard.addEventListener("keydown", function (event) {
      if (event.key !== "Enter" && event.key !== " ") {
        return;
      }
      event.preventDefault();
      openRoster({ type: "both", safety: "", kind: "" });
    });
  }
  setTimeout(hideLoading, 1200);

  document.getElementById("gm-search-form").addEventListener("submit", function (event) {
    event.preventDefault();
    query = searchInput.value || "";
    if (railView === "postevent") {
      postEventQuery = query;
      loadPostEventRoster();
      return;
    }
    if (railView === "cctv") {
      cctvQuery = query;
      renderCctvCards();
      renderCctv();
      return;
    }
    if (railView === "interventions") {
      ivQuery = query;
      renderInterventionCards();
      return;
    }
    if (railView === "historical") {
      histQuery = query;
      renderHistoricalCards();
      return;
    }
    listMode = "all";
    openPanel();
    closePlace();
    renderList();
    var first = visibleItems()[0];
    if (first) {
      openPlace(first);
    }
  });

  searchInput.addEventListener("focus", function () {
    if (railView === "postevent" || railView === "cctv" || railView === "interventions" || railView === "historical") {
      return;
    }
    if (!selected) {
      openPanel();
    }
  });

  searchInput.addEventListener("input", function () {
    query = searchInput.value || "";
    if (searchClear) {
      searchClear.hidden = query === "";
    }
    if (railView === "postevent") {
      postEventQuery = query;
      window.clearTimeout(postEventTimer);
      postEventTimer = window.setTimeout(loadPostEventRoster, 280);
      return;
    }
    if (railView === "cctv") {
      cctvQuery = query;
      window.clearTimeout(cctvTimer);
      cctvTimer = window.setTimeout(function () {
        renderCctvCards();
        renderCctv();
      }, 200);
      return;
    }
    if (railView === "interventions") {
      ivQuery = query;
      window.clearTimeout(ivTimer);
      ivTimer = window.setTimeout(renderInterventionCards, 200);
      return;
    }
    if (railView === "historical") {
      histQuery = query;
      window.clearTimeout(histTimer);
      histTimer = window.setTimeout(renderHistoricalCards, 200);
      return;
    }
    listMode = "all";
    openPanel();
    if (placeEl && !placeEl.hidden && query === "") {
      closePlace();
    }
    renderList();
  });

  if (searchClear) {
    searchClear.addEventListener("click", function () {
      searchInput.value = "";
      query = "";
      searchClear.hidden = true;
      if (railView === "postevent") {
        postEventQuery = "";
        loadPostEventRoster();
        return;
      }
      if (railView === "cctv") {
        cctvQuery = "";
        renderCctvCards();
        renderCctv();
        return;
      }
      if (railView === "interventions") {
        ivQuery = "";
        renderInterventionCards();
        return;
      }
      if (railView === "historical") {
        histQuery = "";
        renderHistoricalCards();
        return;
      }
      closePlace();
      renderList();
    });
  }

  document.querySelectorAll("[data-scope]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      document.querySelectorAll("[data-scope]").forEach(function (el) { el.classList.remove("is-on"); });
      btn.classList.add("is-on");
      scope = btn.getAttribute("data-scope") || "semua";
      listMode = "all";
      if (scope === "besigma" || scope === "people") {
        openPanel();
      }
      applyScope();
    });
  });

  document.querySelectorAll("[data-jump]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      jumpToLayer(btn.getAttribute("data-jump") || "");
    });
  });

  document.querySelectorAll("[data-basemap]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      setBasemap(btn.getAttribute("data-basemap") || "sgi");
    });
  });

  document.querySelectorAll("[data-layer]").forEach(function (input) {
    input.addEventListener("change", function () {
      var layer = input.getAttribute("data-layer");
      if (layer === "ops") {
        showOps = input.checked;
      }
      if (layer === "besigma") {
        showBesigma = input.checked;
      }
      if (layer === "people") {
        showPeople = input.checked;
      }
      if (layer === "hazard") {
        showHazard = input.checked;
      }
      if (layer === "cctv") {
        showCctv = input.checked;
        if (showCctv && railView !== "cctv") {
          setRailView("cctv");
          return;
        }
        renderCctv();
      }
      applyScope();
    });
  });

  var labelsToggle = document.getElementById("gm-toggle-labels");
  if (labelsToggle) {
    labelsToggle.addEventListener("change", function () {
      showLabels = labelsToggle.checked;
      applyScope();
    });
  }

  document.querySelectorAll("[data-tab]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      setTab(btn.getAttribute("data-tab") || "overview");
    });
  });

  document.getElementById("gm-home-btn").addEventListener("click", function () {
    setRailView("home");
  });
  document.getElementById("gm-menu-btn").addEventListener("click", function () {
    setRailView("menu");
  });
  document.getElementById("gm-place-back").addEventListener("click", function () {
    if (searchInput) {
      searchInput.value = query;
    }
    closePlace();
  });
  var panelBack = document.getElementById("gm-panel-back");
  if (panelBack) {
    panelBack.addEventListener("click", function () {
      if (searchInput) {
        searchInput.value = query;
      }
      exitPanelToHome();
    });
  }
  var rosterExport = document.getElementById("gm-roster-export");
  if (rosterExport) {
    rosterExport.addEventListener("click", function () {
      if (!pobExportUrl || listMode !== "roster") {
        return;
      }
      var url = new URL(pobExportUrl, window.location.origin);
      var type = rosterFilter.kind ? "kind" : (rosterFilter.safety || rosterFilter.type || "in");
      url.searchParams.set("type", type);
      if (rosterFilter.safety) {
        url.searchParams.set("safety", rosterFilter.safety);
      } else {
        url.searchParams.delete("safety");
      }
      if (rosterFilter.kind) {
        url.searchParams.set("kind", rosterFilter.kind);
      } else {
        url.searchParams.delete("kind");
      }
      if (hudSite) {
        url.searchParams.set("site", hudSite);
      } else {
        url.searchParams.delete("site");
      }
      window.location.href = url.toString();
    });
  }

  var postEventExport = document.getElementById("gm-postevent-export");
  if (postEventExport) {
    postEventExport.addEventListener("click", function () {
      if (!postEventExportUrl) {
        return;
      }
      var url = new URL(postEventExportUrl, window.location.origin);
      url.searchParams.set("date", postEventDate || todayIsoDate());
      if (postEventQuery) {
        url.searchParams.set("q", postEventQuery);
      } else {
        url.searchParams.delete("q");
      }
      window.location.href = url.toString();
    });
  }

  var cctvExport = document.getElementById("gm-cctv-export");
  if (cctvExport) {
    cctvExport.addEventListener("click", function () {
      if (!cctvExportUrl) {
        return;
      }
      var url = new URL(cctvExportUrl, window.location.origin);
      if (cctvSite) {
        url.searchParams.set("site", cctvSite);
      } else {
        url.searchParams.delete("site");
      }
      window.location.href = url.toString();
    });
  }

  var ivExport = document.getElementById("gm-iv-export");
  if (ivExport) {
    ivExport.addEventListener("click", function () {
      if (!mapsInterventionsExportUrl) {
        return;
      }
      window.location.href = mapsInterventionsExportUrl;
    });
  }

  var hrExport = document.getElementById("gm-hr-export");
  if (hrExport) {
    hrExport.addEventListener("click", function () {
      if (!mapsHazardReportsListExportUrl) {
        return;
      }
      window.location.href = mapsHazardReportsListExportUrl;
    });
  }

  var histExport = document.getElementById("gm-hist-export");
  if (histExport) {
    histExport.addEventListener("click", function () {
      if (!mapsHazardReportsHistoricalExportUrl) {
        return;
      }
      window.location.href = mapsHazardReportsHistoricalExportUrl;
    });
  }

  var postEventBtn = document.getElementById("gm-postevent-btn");
  if (postEventBtn) {
    postEventBtn.addEventListener("click", function () {
      setRailView("postevent");
    });
  }
  var postEventDateInput = document.getElementById("hud-postevent-date");
  if (postEventDateInput) {
    postEventDateInput.value = todayIsoDate();
    postEventDateInput.addEventListener("change", function () {
      postEventDate = postEventDateInput.value || todayIsoDate();
      clearTrail();
      loadPostEventRoster();
    });
  }
  document.querySelectorAll("[data-postevent-kind]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      postEventKind = btn.getAttribute("data-postevent-kind") || "";
      document.querySelectorAll("[data-postevent-kind]").forEach(function (el) {
        el.classList.toggle("is-on", el === btn);
      });
      renderPostEventCards();
    });
  });
  var cctvBtn = document.getElementById("gm-cctv-btn");
  if (cctvBtn) {
    cctvBtn.addEventListener("click", function () {
      setRailView("cctv");
    });
  }
  document.querySelectorAll("[data-cctv-site]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      cctvSite = btn.getAttribute("data-cctv-site") || "";
      paintCctvHud();
      renderCctvCards();
      renderCctv();
      if (cctvSite) {
        jumpToSite(cctvSite);
      }
    });
  });
  document.querySelectorAll("[data-cctv-status]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var next = btn.getAttribute("data-cctv-status") || "";
      cctvStatus = cctvStatus === next ? "" : next;
      paintCctvHud();
      renderCctvCards();
      renderCctv();
    });
  });
  var ivBtn = document.getElementById("gm-interventions-btn");
  if (ivBtn) {
    ivBtn.addEventListener("click", function () {
      setRailView("interventions");
    });
  }
  var histBtn = document.getElementById("gm-historical-btn");
  if (histBtn) {
    histBtn.addEventListener("click", function () {
      setRailView("historical");
    });
  }
  document.querySelectorAll("[data-hist-status]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      histStatus = btn.getAttribute("data-hist-status") || "";
      paintHistoricalHud();
      renderHistoricalCards();
    });
  });
  bindHazardReportCardEvents("gm-hr-cards", function () { return hrReports; });
  bindHazardReportCardEvents("gm-hist-cards", function () { return histReports; });

  document.addEventListener("click", unlockIvAudioOnce, { once: true });
  document.addEventListener("keydown", unlockIvAudioOnce, { once: true });

  var ivSoundToggle = document.getElementById("gm-iv-sound-toggle");
  function syncIvSoundToggle() {
    if (!ivSoundToggle) {
      return;
    }
    ivSoundToggle.classList.toggle("is-muted", ivSoundMuted);
    ivSoundToggle.setAttribute("aria-pressed", ivSoundMuted ? "false" : "true");
    ivSoundToggle.title = ivSoundMuted
      ? "Bunyi alarm pelanggaran baru: mati (klik untuk aktifkan)"
      : "Bunyi alarm pelanggaran baru: aktif (klik untuk matikan)";
  }
  if (ivSoundToggle) {
    syncIvSoundToggle();
    ivSoundToggle.addEventListener("click", function () {
      ivSoundMuted = !ivSoundMuted;
      try {
        window.localStorage.setItem("isc_maps_iv_sound_muted", ivSoundMuted ? "1" : "0");
      } catch (err) {}
      syncIvSoundToggle();
      if (!ivSoundMuted) {
        unlockIvAudioOnce();
        toast("Alarm pelanggaran baru diaktifkan.");
      } else {
        toast("Alarm pelanggaran baru dimatikan.");
      }
    });
  }

  document.querySelectorAll("[data-hazard-close]").forEach(function (el) {
    el.addEventListener("click", closeHazardReport);
  });
  document.querySelectorAll("[data-picker-close]").forEach(function (el) {
    el.addEventListener("click", closeHazardPicker);
  });
  document.querySelectorAll("[data-hazard-lookup]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      openHazardPicker(btn.getAttribute("data-hazard-lookup") || "pelapor");
    });
  });
  var hazardForm = document.getElementById("gm-hazard-form");
  if (hazardForm) {
    initHazardComboboxes();
    var fotoInput = document.getElementById("gm-hazard-foto");
    if (fotoInput) {
      fotoInput.addEventListener("change", function () {
        if (fotoInput.files && fotoInput.files.length) {
          hazardAutoFotoBlob = null;
          hazardAutoFotoName = "";
          var preview = document.getElementById("gm-hazard-foto-preview");
          var status = document.getElementById("gm-hazard-foto-status");
          if (preview) {
            if (preview.src && preview.src.indexOf("blob:") === 0) {
              try { URL.revokeObjectURL(preview.src); } catch (err) {}
            }
            preview.src = URL.createObjectURL(fotoInput.files[0]);
            preview.hidden = false;
          }
          if (status) {
            status.textContent = "Foto diganti manual.";
          }
        }
      });
    }
    hazardForm.addEventListener("submit", function (event) {
      event.preventDefault();
      submitHazardReport(hazardForm);
    });
  }
  var pelaporSid = document.getElementById("gm-hazard-pelapor-sid");
  var pelaporSidTimer = 0;
  if (pelaporSid) {
    pelaporSid.addEventListener("blur", function () {
      lookupSidFill("pelapor", pelaporSid.value);
    });
    pelaporSid.addEventListener("input", function () {
      clearTimeout(pelaporSidTimer);
      // SID berubah → buang nama/jabatan SID sebelumnya sampai lookup baru selesai.
      ["npk", "nama", "jabatan"].forEach(function (field) {
        var el = document.getElementById("gm-hazard-pelapor-" + field);
        if (el) {
          el.value = "";
        }
      });
      clearAccessCredentials();
      pelaporSidTimer = setTimeout(function () {
        lookupSidFill("pelapor", pelaporSid.value);
      }, 450);
    });
  }
  var picSid = document.getElementById("gm-hazard-pic-sid");
  if (picSid) {
    picSid.addEventListener("blur", function () {
      lookupSidFill("pic", picSid.value);
    });
  }
  var pickerGo = document.getElementById("gm-hazard-picker-go");
  if (pickerGo) {
    pickerGo.addEventListener("click", runHazardEmployeeSearch);
  }
  var pickerQ = document.getElementById("gm-hazard-picker-q");
  if (pickerQ) {
    pickerQ.addEventListener("keydown", function (event) {
      if (event.key === "Enter") {
        event.preventDefault();
        runHazardEmployeeSearch();
      }
    });
  }
  document.querySelectorAll("[data-iv-entity]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      ivEntity = btn.getAttribute("data-iv-entity") || "";
      paintInterventionHud();
      renderInterventionCards();
    });
  });
  document.querySelectorAll("[data-iv-status]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var next = btn.getAttribute("data-iv-status") || "";
      ivStatus = ivStatus === next ? "" : next;
      paintInterventionHud();
      renderInterventionCards();
    });
  });
  document.querySelectorAll("[data-iv-kind]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var next = btn.getAttribute("data-iv-kind") || "";
      ivKind = ivKind === next ? "" : next;
      paintInterventionHud();
      renderInterventionCards();
    });
  });
  document.querySelectorAll("[data-iv-site]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      ivSite = btn.getAttribute("data-iv-site") || "";
      paintInterventionHud();
      renderInterventionCards();
      if (ivSite) {
        jumpToSite(ivSite);
      }
    });
  });

  var menuOpenList = document.getElementById("gm-menu-open-list");
  if (menuOpenList) {
    menuOpenList.addEventListener("click", function () {
      listMode = "all";
      openPanel();
      closePlace();
      renderList();
    });
  }

  document.getElementById("gm-act-zoom").addEventListener("click", function () {
    flyToItem(selected);
  });

  document.getElementById("gm-act-nearby").addEventListener("click", fitOps);

  document.getElementById("gm-act-save").addEventListener("click", function () {
    if (!selected) {
      return;
    }
    var key = itemKey(selected);
    if (saved.indexOf(key) === -1) {
      saved.unshift(key);
      toast("Disimpan ke daftar.");
    } else {
      saved = saved.filter(function (item) { return item !== key; });
      toast("Dihapus dari daftar.");
    }
    persistSaved();
    syncSaveButton();
  });

  document.getElementById("gm-act-share").addEventListener("click", function () {
    if (!selected) {
      return;
    }
    var text = selected.title + " — " + selected.meta;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text);
      toast("Nama zona disalin.");
    }
  });

  var interveneBtn = document.getElementById("gm-act-intervene");
  if (interveneBtn) {
    interveneBtn.addEventListener("click", function () {
      var eventId = selected && selected.props && selected.props.open_event_id;
      ivFocusId = eventId ? Number(eventId) : 0;
      setRailView("interventions");
      if (!eventId) {
        toast("Belum ada task lokal. Tunggu sinkronisasi pelanggaran aktif.");
      }
    });
  }

  if (layersBtn && layersPop) {
    layersBtn.addEventListener("click", function () {
      layersPop.hidden = !layersPop.hidden;
      layersBtn.setAttribute("aria-expanded", layersPop.hidden ? "false" : "true");
    });
    document.addEventListener("click", function (event) {
      if (!layersPop.hidden && !event.target.closest(".gm-layers")) {
        layersPop.hidden = true;
        layersBtn.setAttribute("aria-expanded", "false");
      }
    });
  }

  var zoomIn = document.getElementById("zoom-in");
  var zoomOut = document.getElementById("zoom-out");
  var zoomFit = document.getElementById("zoom-fit");
  var zoomHome = document.getElementById("zoom-home");
  if (zoomIn) {
    zoomIn.addEventListener("click", function () { map.zoomIn(); });
  }
  if (zoomOut) {
    zoomOut.addEventListener("click", function () { map.zoomOut(); });
  }
  if (zoomFit) {
    zoomFit.addEventListener("click", fitOps);
  }
  if (zoomHome) {
    zoomHome.addEventListener("click", fitOps);
  }

  var refreshBtn = document.getElementById("btn-refresh");
  if (refreshBtn) {
    refreshBtn.addEventListener("click", function () {
      if (loadingEl) {
        loadingEl.hidden = false;
      }
      loadBesigma();
      loadPob(true);
      toast("Memuat Besigma dan POB…");
    });
  }

  window.addEventListener("resize", function () {
    map.invalidateSize();
  });
})();
