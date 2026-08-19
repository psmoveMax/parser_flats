(function () {
  const dataEl = document.getElementById("district-data");
  if (!dataEl || typeof L === "undefined") {
    return;
  }

  const data = JSON.parse(dataEl.textContent);
  const catalog = Array.isArray(data.catalog) ? data.catalog : [];
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
  const url = data.toggle_url || "/districts";
  const byParent = {};
  const byId = {};
  const PARENT_COLOR = {
    5: "#234336",
    2: "#c45c26",
    3: "#3b6a8c",
    4: "#b5811a",
  };

  catalog.forEach(function (item) {
    const id = String(item.child_id);
    item.child_id = id;
    item.parent_id = String(item.parent_id);
    byId[id] = { item: item };
    if (!byParent[item.parent_id]) {
      byParent[item.parent_id] = { name: item.parent_name, color: PARENT_COLOR[item.parent_id] || "#5c6758", ids: [] };
    }
    byParent[item.parent_id].ids.push(id);
  });

  const enabled = new Set((data.enabled_ids || []).map(String));
  const qInput = document.getElementById("district-q");
  const cellsOn = document.getElementById("toggle-cells");
  const labelsOn = document.getElementById("toggle-labels");
  let query = (qInput && qInput.value ? qInput.value : data.q || "").trim().toLowerCase();
  let hoverId = null;

  document.documentElement.classList.add("is-map");

  const map = L.map("district-map", {
    center: [42.874, 74.59],
    zoom: 12,
    minZoom: 11,
    maxZoom: 17,
    scrollWheelZoom: true,
  });
  L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: "&copy; OpenStreetMap",
    maxZoom: 19,
  }).addTo(map);

  map.createPane("district-points");
  map.getPane("district-points").style.zIndex = 650;
  map.createPane("district-labels");
  map.getPane("district-labels").style.zIndex = 660;

  const cells = data.cells && Array.isArray(data.cells.features) ? data.cells : { type: "FeatureCollection", features: [] };
  const polyLayer = L.geoJSON(cells, {
    style: polyStyle,
    onEachFeature: function (feature, layer) {
      const id = String(feature.properties.child_id);
      if (!byId[id]) {
        byId[id] = { item: feature.properties };
      }
      byId[id].poly = layer;
      layer.on("click", function (e) {
        L.DomEvent.stop(e);
        toggle(id);
      });
      layer.on("mouseover", function () {
        setHover(id, true);
      });
      layer.on("mouseout", function () {
        setHover(id, false);
      });
    },
  }).addTo(map);

  catalog.forEach(function (item) {
    if (item.lat == null || item.lng == null) {
      return;
    }
    const marker = L.circleMarker([item.lat, item.lng], {
      pane: "district-points",
      radius: 6,
      weight: 1.5,
      color: "#fff",
      fillColor: parentColor(item.parent_id),
      fillOpacity: 0.9,
    });
    marker.bindTooltip(item.name, {
      direction: "top",
      offset: [0, -8],
      className: "district-tip",
    });
    marker.on("click", function (e) {
      L.DomEvent.stop(e);
      toggle(item.child_id);
    });
    marker.on("mouseover", function () {
      setHover(item.child_id, true);
    });
    marker.on("mouseout", function () {
      setHover(item.child_id, false);
    });
    marker.addTo(map);
    byId[item.child_id].marker = marker;
  });

  const labelLayer = L.layerGroup().addTo(map);

  function parentColor(pid) {
    return PARENT_COLOR[String(pid)] || "#5c6758";
  }

  function matches(item) {
    if (!query) {
      return true;
    }
    return String(item.name || "").toLowerCase().indexOf(query) !== -1
      || String(item.parent_name || "").toLowerCase().indexOf(query) !== -1
      || String(item.child_id) === query;
  }

  function polyStyle(feature) {
    const id = String(feature.properties.child_id);
    const item = (byId[id] && byId[id].item) || feature.properties;
    const on = enabled.has(id);
    const show = matches(item);
    const color = parentColor(item.parent_id);
    const hover = hoverId === id;
    const visible = show || on;
    return {
      color: on || hover ? "#1c241c" : color,
      weight: on || hover ? 2.2 : 1,
      fillColor: color,
      fillOpacity: visible ? (on ? (show ? 0.5 : 0.22) : hover ? 0.32 : 0.16) : 0,
      opacity: visible ? 1 : 0,
      fill: visible,
      stroke: visible,
      className: on ? "district-on" : "",
    };
  }

  function paint() {
    const showCells = !cellsOn || cellsOn.checked;
    polyLayer.eachLayer(function (layer) {
      const id = String(layer.feature.properties.child_id);
      const item = (byId[id] && byId[id].item) || layer.feature.properties;
      const style = polyStyle(layer.feature);
      if (!showCells) {
        style.fillOpacity = 0;
        style.opacity = 0;
        style.interactive = false;
      } else {
        style.interactive = matches(item);
      }
      layer.setStyle(style);
      if (enabled.has(id) && showCells && matches(item)) {
        layer.bringToFront();
      }
    });

    Object.keys(byId).forEach(function (id) {
      const rec = byId[id];
      if (!rec.marker) {
        return;
      }
      const on = enabled.has(id);
      const show = matches(rec.item);
      rec.marker.setStyle({
        radius: on ? 8 : 5.5,
        weight: on ? 2 : 1.5,
        color: on ? "#1c241c" : "#fff",
        fillColor: parentColor(rec.item.parent_id),
        fillOpacity: show ? 1 : 0.12,
        opacity: show ? 1 : 0.15,
      });
      rec.marker.setTooltipContent(rec.item.name);
    });

    paintLabels();
    paintList();
    paintLegend();
    const pill = document.getElementById("district-count");
    if (pill) {
      const total = pill.getAttribute("data-total") || String(catalog.length);
      pill.textContent = "включено " + enabled.size + " из " + total;
    }
  }

  function paintLabels() {
    labelLayer.clearLayers();
    const force = labelsOn && labelsOn.checked;
    const zoom = map.getZoom();
    if (!force && zoom < 14) {
      return;
    }
    const bounds = map.getBounds();
    Object.keys(byId).forEach(function (id) {
      const rec = byId[id];
      const item = rec.item;
      if (!item || item.lat == null) {
        return;
      }
      const on = enabled.has(id);
      const show = matches(item);
      if (!show && !on) {
        return;
      }
      if (!force && zoom < 16 && !on) {
        return;
      }
      if (!bounds.contains([item.lat, item.lng])) {
        return;
      }
      const icon = L.divIcon({
        className: "district-label" + (on ? " on" : ""),
        html: "<span>" + escapeHtml(item.name) + "</span>",
        iconSize: null,
      });
      L.marker([item.lat, item.lng], {
        icon: icon,
        pane: "district-labels",
        interactive: false,
        keyboard: false,
      }).addTo(labelLayer);
    });
  }

  function paintList() {
    document.querySelectorAll("#district-catalog .chip[data-child-id]").forEach(function (chip) {
      const id = chip.getAttribute("data-child-id");
      const rec = byId[id];
      const show = rec ? matches(rec.item) : true;
      chip.classList.toggle("on", enabled.has(id));
      chip.classList.toggle("is-hidden", !show);
      const btn = chip.querySelector("button");
      if (btn) {
        const form = chip.querySelector("form");
        const action = form && form.querySelector('input[name="action"]');
        if (action) {
          action.value = enabled.has(id) ? "remove" : "add";
        }
        btn.textContent = enabled.has(id) ? "убрать" : "добавить";
        btn.classList.toggle("danger", enabled.has(id));
      }
    });

    document.querySelectorAll("#district-catalog .group").forEach(function (group) {
      const visible = group.querySelectorAll(".chip[data-child-id]:not(.is-hidden)").length;
      group.classList.toggle("is-hidden", visible === 0);
      const counter = group.querySelector("[data-parent-count]");
      const pid = group.getAttribute("data-parent-id");
      const ids = (byParent[pid] && byParent[pid].ids) || [];
      const onN = ids.filter(function (id) {
        return enabled.has(id);
      }).length;
      if (counter) {
        counter.textContent = onN ? onN + "/" + ids.length : "";
      }
    });

    const box = document.getElementById("enabled-chips");
    if (!box) {
      return;
    }
    const selected = catalog.filter(function (item) {
      return enabled.has(item.child_id);
    });
    box.innerHTML = "";
    if (selected.length === 0) {
      const p = document.createElement("p");
      p.className = "muted";
      p.textContent = "Список пуст — парсер возьмёт районы по умолчанию";
      box.appendChild(p);
      return;
    }
    selected.forEach(function (item) {
      const chip = document.createElement("div");
      chip.className = "chip on";
      chip.setAttribute("data-child-id", item.child_id);
      chip.appendChild(document.createTextNode(item.name + " "));
      const muted = document.createElement("span");
      muted.className = "muted";
      muted.textContent = item.parent_name;
      chip.appendChild(muted);
      const btn = document.createElement("button");
      btn.className = "btn danger small";
      btn.type = "button";
      btn.textContent = "убрать";
      chip.appendChild(btn);
      box.appendChild(chip);
    });
  }

  function paintLegend() {
    const el = document.getElementById("map-legend");
    if (!el) {
      return;
    }
    el.innerHTML = "";
    const seen = {};
    catalog.forEach(function (item) {
      if (seen[item.parent_id]) {
        return;
      }
      seen[item.parent_id] = true;
      const g = byParent[item.parent_id];
      const onN = g.ids.filter(function (id) {
        return enabled.has(id);
      }).length;
      const row = document.createElement("span");
      row.className = "legend-item";
      row.innerHTML = '<i style="background:' + g.color + '"></i> ' + escapeHtml(g.name) +
        ' <span class="muted">' + onN + "/" + g.ids.length + "</span>";
      el.appendChild(row);
    });
  }

  function setHover(id, on) {
    hoverId = on ? id : null;
    const rec = byId[id];
    if (rec && rec.poly) {
      rec.poly.setStyle(polyStyle(rec.poly.feature));
      if (on) {
        rec.poly.bringToFront();
      }
    }
  }

  function applyEnabled(ids) {
    enabled.clear();
    (ids || []).forEach(function (id) {
      enabled.add(String(id));
    });
    paint();
  }

  let busy = false;

  function post(body) {
    const fd = new FormData();
    fd.append("_token", csrf);
    Object.keys(body).forEach(function (key) {
      const val = body[key];
      if (Array.isArray(val)) {
        val.forEach(function (v) {
          fd.append(key + "[]", v);
        });
      } else if (val != null) {
        fd.append(key, val);
      }
    });
    return fetch(url, {
      method: "POST",
      headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
      body: fd,
    }).then(function (res) {
      return res.json().then(function (payload) {
        if (!res.ok || payload.ok === false) {
          throw new Error(payload.error || "не удалось сохранить");
        }
        return payload;
      });
    });
  }

  function toast(msg, kind) {
    if (!msg) {
      return;
    }
    const main = document.querySelector("main");
    if (!main) {
      return;
    }
    let el = main.querySelector(".flash.js-flash");
    if (!el) {
      el = document.createElement("div");
      el.className = "flash js-flash";
      main.insertBefore(el, main.firstChild);
    }
    el.className = "flash js-flash " + (kind || "ok");
    el.textContent = msg;
  }

  function toggle(id) {
    if (busy || !byId[id]) {
      return;
    }
    const next = !enabled.has(id);
    if (next) {
      enabled.add(id);
    } else {
      enabled.delete(id);
    }
    paint();
    busy = true;
    post({ action: next ? "add" : "remove", child_id: id })
      .then(function (payload) {
        applyEnabled(payload.enabled_ids);
        toast(payload.flash, "ok");
      })
      .catch(function (err) {
        if (next) {
          enabled.delete(id);
        } else {
          enabled.add(id);
        }
        paint();
        toast(err.message || "ошибка", "error");
      })
      .finally(function () {
        busy = false;
      });
  }

  function visibleIds() {
    const b = map.getBounds();
    return catalog.filter(function (item) {
      if (!matches(item) || item.lat == null) {
        return false;
      }
      return b.contains([item.lat, item.lng]);
    }).map(function (item) {
      return item.child_id;
    });
  }

  function fitPoints(items, maxZoom) {
    const pts = items.filter(function (item) {
      return item.lat != null;
    }).map(function (item) {
      return [item.lat, item.lng];
    });
    if (pts.length === 0) {
      return false;
    }
    if (pts.length === 1) {
      map.setView(pts[0], Math.min(maxZoom || 15, 16));
      return true;
    }
    map.fitBounds(pts, { padding: [36, 36], maxZoom: maxZoom || 15 });
    return true;
  }

  function fitEnabled() {
    const pts = catalog.filter(function (item) {
      return enabled.has(item.child_id);
    });
    if (!fitPoints(pts, 15)) {
      map.setView([42.874, 74.59], 12);
    }
  }

  function fitMatches() {
    const pts = catalog.filter(function (item) {
      return matches(item);
    });
    fitPoints(pts, query ? 15 : 13);
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  if (cellsOn) {
    cellsOn.addEventListener("change", paint);
  }
  if (labelsOn) {
    labelsOn.addEventListener("change", paint);
  }
  map.on("zoomend moveend", paintLabels);
  window.addEventListener("resize", function () {
    map.invalidateSize();
  });

  const fitBtn = document.getElementById("fit-enabled");
  if (fitBtn) {
    fitBtn.addEventListener("click", fitEnabled);
  }
  const visBtn = document.getElementById("add-visible");
  if (visBtn) {
    visBtn.addEventListener("click", function () {
      const ids = visibleIds();
      if (ids.length === 0 || busy) {
        return;
      }
      busy = true;
      post({ action: "add_many", child_ids: ids })
        .then(function (payload) {
          applyEnabled(payload.enabled_ids);
          toast(payload.flash, "ok");
        })
        .catch(function (err) {
          toast(err.message || "ошибка", "error");
        })
        .finally(function () {
          busy = false;
        });
    });
  }

  let fitTimer = 0;
  function applyFilter(doFit) {
    query = (qInput && qInput.value ? qInput.value : "").trim().toLowerCase();
    paint();
    if (!doFit) {
      return;
    }
    window.clearTimeout(fitTimer);
    fitTimer = window.setTimeout(function () {
      if (query) {
        fitMatches();
      }
    }, 240);
  }

  const searchForm = document.getElementById("district-search-form");
  if (searchForm) {
    searchForm.addEventListener("submit", function (e) {
      e.preventDefault();
      applyFilter(true);
    });
  }
  if (qInput) {
    qInput.addEventListener("input", function () {
      applyFilter(true);
    });
  }

  document.addEventListener("click", function (e) {
    const parentBtn = e.target.closest("[data-parent-action]");
    if (parentBtn) {
      e.preventDefault();
      if (busy) {
        return;
      }
      busy = true;
      post({ action: parentBtn.getAttribute("data-parent-action"), parent_id: parentBtn.getAttribute("data-parent-id") })
        .then(function (payload) {
          applyEnabled(payload.enabled_ids);
          toast(payload.flash, "ok");
        })
        .catch(function (err) {
          toast(err.message || "ошибка", "error");
        })
        .finally(function () {
          busy = false;
        });
      return;
    }
    const chip = e.target.closest(".district-side [data-child-id], #enabled-chips [data-child-id]");
    if (!chip) {
      return;
    }
    e.preventDefault();
    toggle(chip.getAttribute("data-child-id"));
  });

  paint();
  if (query) {
    fitMatches();
  } else if (enabled.size) {
    fitEnabled();
  }
  setTimeout(function () {
    map.invalidateSize();
  }, 80);
})();
