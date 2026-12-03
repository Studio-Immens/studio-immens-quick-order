(function () {
    'use strict';

    var D = { minW: 80, minH: 60, maxSeats: 20, step: 10, maxDim: 4000 };

    var state = {
        view: 'grid',
        editing: false,
        zoom: 1,
        floor: 0,
        canvas: { w: 1200, h: 800 },
        cards: [],
        floors: [],
        zones: [],
        zoneEls: {},
        selected: null,
        selectedZone: null,
        drag: null,
        pan: null,
        suppressClick: false,
        drawZone: false
    };

    var refs = {};

    function qs(sel, root) {
        return (root || document).querySelector(sel);
    }

    function qsa(sel, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(sel));
    }

    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }

    function int(value, fallback) {
        var n = parseInt(value, 10);
        return isNaN(n) ? fallback : n;
    }

    function esc(text) {
        return String(text).replace(/[&<>"]/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[ch];
        });
    }

    function setStatus(text, isError) {
        if (!refs.status) {
            return;
        }
        window.clearTimeout(refs.statusTimer);
        refs.status.textContent = text || '';
        refs.status.classList.toggle('is-error', !!isError);
        if (text) {
            refs.statusTimer = window.setTimeout(function () {
                refs.status.textContent = '';
                refs.status.classList.remove('is-error');
            }, 3200);
        }
    }

    function readConfig() {
        var el = document.getElementById('siqo-plan-data');
        if (!el) {
            return null;
        }
        try {
            return JSON.parse(el.textContent || '{}');
        } catch (e) {
            return null;
        }
    }

    function cardFloor(card) {
        return int(card.dataset.planFloor, 0);
    }

    function cardData(card) {
        return {
            id: int(card.dataset.planId, 0),
            x: int(card.dataset.planX, 0),
            y: int(card.dataset.planY, 0),
            w: int(card.dataset.planW, 180),
            h: int(card.dataset.planH, 120),
            shape: card.dataset.planShape || 'rect',
            seats: int(card.dataset.planSeats, 0),
            zone: int(card.dataset.planZone, 0)
        };
    }

    function cardSet(card, data) {
        card.dataset.planX = String(data.x);
        card.dataset.planY = String(data.y);
        card.dataset.planW = String(data.w);
        card.dataset.planH = String(data.h);
        card.dataset.planShape = data.shape;
        card.dataset.planSeats = String(data.seats);
        card.dataset.planZone = String(data.zone);
    }

    function renderSeats(el, seats, shape) {
        var layer = el.querySelector('.siqo-plan-chairs');
        if (!seats) {
            if (layer) {
                layer.parentNode.removeChild(layer);
            }
            var stale = el.querySelector('.siqo-plan-seats');
            if (stale) {
                stale.parentNode.removeChild(stale);
            }
            return;
        }
        if (!layer) {
            layer = document.createElement('div');
            layer.className = 'siqo-plan-chairs';
            layer.setAttribute('aria-hidden', 'true');
            el.appendChild(layer);
        }
        var points = chairPoints(shape || 'rect', seats);
        var html = '';
        for (var i = 0; i < points.length; i++) {
            html += '<i class="siqo-plan-chair" style="left:' + points[i].x.toFixed(2) + '%;top:' + points[i].y.toFixed(2) + '%;transform:translate(-50%,-50%) rotate(' + points[i].r.toFixed(1) + 'deg)"></i>';
        }
        layer.innerHTML = html;
    }

    /*
     * Posizione delle sedie sul perimetro del tavolo, in percentuale (0-100)
     * rispetto al box del tavolo. Ogni sedia riceve anche una rotazione, così
     * lo schienale resta perpendicolare al bordo.
     *
     * - forme curve (tondo, ovale): distribuzione uniforme sull'ellisse
     * - forme poligonali: distribuzione per lunghezza d'arco del perimetro,
     *   così le sedie restano equidistanti anche sui lati di lunghezza diversa.
     */
    function chairPoints(shape, count) {
        var n = clamp(count, 0, D.maxSeats);
        var pts = [];
        if (!n) {
            return pts;
        }
        var i;

        if (shape === 'round' || shape === 'oval') {
            // fuori dal bordo: 50% del box è il bordo, le sedie stanno appena oltre
            var rx = shape === 'round' ? 50 : 46;
            var ry = shape === 'round' ? 50 : 36;
            var push = shape === 'round' ? 13 : 11;
            for (i = 0; i < n; i++) {
                var a = (i / n) * Math.PI * 2 - Math.PI / 2;
                pts.push({
                    x: 50 + Math.cos(a) * (rx + push),
                    y: 50 + Math.sin(a) * (ry + push * 0.8),
                    r: (a * 180) / Math.PI + 90
                });
            }
            return pts;
        }

        // poligoni: vertici in percentuale
        var verts;
        if (shape === 'triangle') {
            verts = polygonVerts(3, 50, 46);
        } else if (shape === 'hexagon') {
            verts = polygonVerts(6, 47, 44);
        } else {
            verts = [
                { x: 3, y: 3 },
                { x: 97, y: 3 },
                { x: 97, y: 97 },
                { x: 3, y: 97 }
            ];
        }

        // lunghezze dei lati e perimetro
        var segs = [];
        var perim = 0;
        for (i = 0; i < verts.length; i++) {
            var a1 = verts[i];
            var b1 = verts[(i + 1) % verts.length];
            var len = Math.sqrt(Math.pow(b1.x - a1.x, 2) + Math.pow(b1.y - a1.y, 2));
            segs.push({ a: a1, b: b1, len: len, start: perim });
            perim += len;
        }

        // distanza dal bordo: metà sedia + un filo di stacco
        var inset = 8;

        for (i = 0; i < n; i++) {
            var t = ((i + 0.5) / n) * perim;
            var seg = segs[0];
            for (var s = 0; s < segs.length; s++) {
                if (t >= segs[s].start && t <= segs[s].start + segs[s].len) {
                    seg = segs[s];
                    break;
                }
            }
            var ratio = seg.len ? (t - seg.start) / seg.len : 0;
            var px = seg.a.x + (seg.b.x - seg.a.x) * ratio;
            var py = seg.a.y + (seg.b.y - seg.a.y) * ratio;

            // normale uscente dal poligono (senso orario)
            var dx = seg.b.x - seg.a.x;
            var dy = seg.b.y - seg.a.y;
            var len2 = Math.sqrt(dx * dx + dy * dy) || 1;
            var nx = dy / len2;
            var ny = -dx / len2;

            // per i rettangoli allarghiamo solo in orizzontale/verticale, così
            // le sedie sui lati corti non invadono il tavolo accanto
            var ox = nx * inset;
            var oy = ny * inset;

            pts.push({
                x: clamp(px + ox, -10, 110),
                y: clamp(py + oy, -10, 110),
                r: (Math.atan2(ny, nx) * 180) / Math.PI + 90
            });
        }
        return pts;
    }

    function polygonVerts(sides, rx, ry) {
        var verts = [];
        var offset = sides === 3 ? -Math.PI / 2 : -Math.PI / 2;
        for (var i = 0; i < sides; i++) {
            var a = (i / sides) * Math.PI * 2 + offset;
            verts.push({
                x: 50 + Math.cos(a) * rx,
                y: 50 + Math.sin(a) * ry
            });
        }
        return verts;
    }

    function writeCard(card, data) {
        var c = data || cardData(card);
        card.style.setProperty('left', c.x + 'px', 'important');
        card.style.setProperty('top', c.y + 'px', 'important');
        card.style.setProperty('width', c.w + 'px', 'important');
        card.style.setProperty('height', c.h + 'px', 'important');
        card.style.borderRadius = c.shape === 'round' ? '50%' : (c.shape === 'square' ? '10px' : '');
        card.dataset.planShape = c.shape;
        renderSeats(card, c.seats, c.shape);
    }

    function clearPosition(card) {
        card.style.removeProperty('left');
        card.style.removeProperty('top');
        card.style.removeProperty('width');
        card.style.removeProperty('height');
        card.style.borderRadius = '';
    }

    function visibleCards() {
        return state.cards.filter(function (card) {
            return cardFloor(card) === state.floor;
        });
    }

    function forEachFloorCard(fn) {
        state.cards.forEach(function (card) {
            fn(card, cardFloor(card) === state.floor);
        });
    }

    /*
     * Ricalcola l'area minima che contiene davvero tutti i tavoli.
     * Il canvas di default è 1200x800/960 e lasciava centinaia di pixel vuoti
     * sotto e a destra: la mappa sembrava una stanza enorme con i tavoli
     * ammassati in un angolo. Questa funzione stringe il canvas sul contenuto,
     * con un margine per le sedie che sporgono.
     */
    function fitCanvasToContent() {
        var margine = 70;
        var maxX = 0;
        var maxY = 0;
        var trovati = 0;

        forEachFloorCard(function (card, isVisible) {
            if (!isVisible) {
                return;
            }
            var c = cardData(card);
            if (!c) {
                return;
            }
            trovati++;
            maxX = Math.max(maxX, c.x + c.w);
            maxY = Math.max(maxY, c.y + c.h);
        });

        if (!trovati) {
            return;
        }

        var nuovoW = Math.max(320, Math.ceil((maxX + margine) / 10) * 10);
        var nuovoH = Math.max(240, Math.ceil((maxY + margine) / 10) * 10);

        if (nuovoW !== state.canvas.w || nuovoH !== state.canvas.h) {
            state.canvas.w = nuovoW;
            state.canvas.h = nuovoH;
        }
    }

    function applyCanvas() {
        if (!refs.canvas || !refs.stage) {
            return;
        }

        /*
         * Zoom = scala del CANVAS, non del contenitore.
         *
         * `transform: scale()` non occupa spazio nel layout: senza un
         * contenitore che riservi l'ingombro scalato, lo stage restava largo
         * quanto il canvas non scalato (864px) e sembrava che lo zoom
         * rimpicciolisse la finestra invece di ingrandire i tavoli.
         * Qui il canvas viene avvolto in un guscio (creato una volta sola)
         * che dichiara la dimensione scalata: lo zoom ora ingrandisce
         * davvero il contenuto e lo stage scorre di conseguenza.
         */
        refs.canvas.style.width = state.canvas.w + 'px';
        refs.canvas.style.height = state.canvas.h + 'px';
        refs.canvas.style.transform = 'scale(' + state.zoom + ')';
        refs.canvas.style.transformOrigin = '0 0';
        refs.canvas.style.position = 'absolute';
        refs.canvas.style.top = '0';
        refs.canvas.style.left = '0';

        var shell = refs.shell;
        if (!shell) {
            shell = document.getElementById('siqo-plan-shell');
            if (!shell) {
                shell = document.createElement('div');
                shell.id = 'siqo-plan-shell';
                shell.className = 'siqo-plan-shell';
                if (refs.canvas.parentNode) {
                    refs.canvas.parentNode.insertBefore(shell, refs.canvas);
                }
                shell.appendChild(refs.canvas);
            }
            refs.shell = shell;
        }

        shell.style.width = Math.round(state.canvas.w * state.zoom) + 'px';
        shell.style.height = Math.round(state.canvas.h * state.zoom) + 'px';

        refs.stage.style.removeProperty('width');
        refs.stage.style.removeProperty('height');

        if (refs.zoomValue) {
            refs.zoomValue.textContent = Math.round(state.zoom * 100) + '%';
        }
    }

    function renderTabs() {
        if (!refs.tabs) {
            return;
        }
        refs.tabs.innerHTML = '';

        /*
         * Con un solo piano i tab non servono a niente e rubavano spazio alla
         * barra: si mostrano solo quando i piani sono più di uno.
         */
        var multipleFloors = state.floors.length > 1;
        refs.tabs.hidden = !multipleFloors;
        if (!multipleFloors) {
            return;
        }

        state.floors.forEach(function (floor) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.setAttribute('role', 'tab');
            btn.setAttribute('data-floor', String(floor.id));
            btn.setAttribute('aria-selected', String(floor.id === state.floor));
            btn.setAttribute('tabindex', floor.id === state.floor ? '0' : '-1');
            btn.setAttribute('aria-controls', 'siqo-plan-canvas');
            btn.className = floor.id === state.floor ? 'is-active' : '';
            btn.textContent = floor.name;
            var badge = document.createElement('span');
            badge.className = 'siqo-plan-tab-counts';
            badge.textContent = int(floor.free, 0) + ' liberi / ' + int(floor.busy, 0) + ' occupati';
            btn.appendChild(badge);
            btn.addEventListener('click', function () {
                setFloor(floor.id);
            });
            refs.tabs.appendChild(btn);
        });
    }

    function onTabsKeyDown(event) {
        var keys = { ArrowRight: 1, ArrowLeft: -1, Home: 0, End: 0 };
        if (!(event.key in keys)) {
            return;
        }
        var index = 0;
        for (var i = 0; i < state.floors.length; i++) {
            if (state.floors[i].id === state.floor) {
                index = i;
            }
        }
        var next = index;
        if (event.key === 'Home') {
            next = 0;
        } else if (event.key === 'End') {
            next = state.floors.length - 1;
        } else {
            next = (index + keys[event.key] + state.floors.length) % state.floors.length;
        }
        if (!state.floors[next]) {
            return;
        }
        event.preventDefault();
        setFloor(state.floors[next].id);
        var focused = qs('[data-floor="' + state.floors[next].id + '"]', refs.tabs);
        if (focused) {
            focused.focus();
        }
    }

    function setFloor(floorId) {
        state.floor = floorId;
        state.floors.forEach(function (floor) {
            if (floor.id === floorId && floor.layout) {
                state.canvas = { w: int(floor.layout.w, 1200), h: int(floor.layout.h, 800) };
            }
        });
        renderTabs();
        renderZones();
        if (state.view === 'plan') {
            mountCards();
        }
        applyCanvas();
        setStatus('', false);
    }

    function mountCards() {
        forEachFloorCard(function (card, isVisible) {
            card.classList.toggle('is-offfloor', !isVisible);
            card.hidden = !isVisible;
            if (isVisible && card.parentNode !== refs.canvas) {
                refs.canvas.appendChild(card);
                writeCard(card);
            }
            card.setAttribute('tabindex', isVisible ? '0' : '-1');
            card.setAttribute('role', 'button');
            card.setAttribute('aria-label', (card.getAttribute('data-table-name') || 'Tavolo') + ' — ' + (card.getAttribute('data-table-status-label') || ''));
            if (!isVisible && card.parentNode === refs.canvas) {
                refs.grid.appendChild(card);
                clearPosition(card);
            }
        });
    }

    function unmountCards() {
        state.cards.forEach(function (card) {
            card.hidden = false;
            card.classList.remove('is-offfloor', 'is-selected');
            clearPosition(card);
            if (card.parentNode === refs.canvas) {
                refs.grid.appendChild(card);
            }
        });
    }

    function setView(view) {
        state.view = view;
        var isPlan = view === 'plan';
        refs.area.hidden = !isPlan;
        refs.grid.hidden = isPlan;
        qsa('[data-plan-view]', refs.toolbar).forEach(function (btn) {
            var active = btn.dataset.planView === view;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', String(active));
        });

        /*
         * In griglia restano solo "Griglia | Disposizione": modifica, gestisci,
         * zoom e ricarica riguardano la mappa e non devono occupare la barra.
         */
        var mapControls = qs('[data-plan-map-controls]', refs.toolbar);
        if (mapControls) {
            mapControls.hidden = !isPlan;
        }

        if (isPlan) {
            mountCards();
            applyCanvas();
        } else {
            selectCard(null);
            setEditing(false);
            unmountCards();
        }
    }

    function setEditing(enabled) {
        if (enabled && window.matchMedia && window.matchMedia('(max-width: 767px)').matches) {
            if (refs.hint) {
                refs.hint.hidden = false;
            }
            return;
        }
        state.editing = enabled;
        refs.area.classList.toggle('is-editing', enabled);
        refs.edit.classList.toggle('is-active', enabled);
        refs.edit.setAttribute('aria-pressed', String(enabled));
        refs.edit.textContent = enabled ? 'Fine modifica' : 'Modifica disposizione';
        if (refs.hint) {
            refs.hint.hidden = true;
        }
        if (!enabled) {
            selectCard(null);
        } else {
            setStatus('Trascina i tavoli per sistemare la sala', false);
        }
    }

    function removeHandles(el) {
        qsa('.siqo-plan-handle', el).forEach(function (h) {
            h.parentNode.removeChild(h);
        });
    }

    /*
     * Quali maniglie ha senso mostrare, data la forma del tavolo.
     *
     * `beginResize` mantiene quadrate le forme regolari (quadrato, tondo,
     * esagono, triangolo): trascinando il bordo laterale la larghezza cresce
     * e viene subito riallineata al lato minore, quindi il tavolo non cambia
     * di una riga e la maniglia sembra rotta. Su quelle forme restano solo
     * le maniglie d'angolo, che funzionano; rettangolo e ovale, che possono
     * essere piu' larghi che alti, tengono tutte e tre.
     */
    function handlesForShape(shape) {
        return (shape === 'rect' || shape === 'oval') ? ['se', 'e', 's'] : ['se'];
    }

    function addHandles(el) {
        removeHandles(el);
        var name = el.getAttribute('data-table-name') || 'tavolo';
        var shape = el.dataset.planShape || 'rect';
        handlesForShape(shape).forEach(function (dir) {
            var handle = document.createElement('span');
            handle.className = 'siqo-plan-handle siqo-plan-handle-' + dir;
            handle.setAttribute('data-plan-handle', dir);
            handle.setAttribute('aria-label', 'Ridimensiona ' + name);
            handle.setAttribute('role', 'button');
            handle.setAttribute('tabindex', '-1');
            el.appendChild(handle);
        });
    }

    function selectCard(el) {
        if (el && state.selectedZone) {
            state.selectedZone.classList.remove('is-selected');
            state.selectedZone = null;
        }
        if (state.selected === el) {
            if (el) {
                buildTableInspector(el);
            }
            return;
        }
        if (state.selected) {
            state.selected.classList.remove('is-selected');
            removeHandles(state.selected);
        }
        state.selected = el || null;
        if (state.selected) {
            state.selected.classList.add('is-selected');
            if (state.editing) {
                addHandles(state.selected);
                buildTableInspector(state.selected);
            }
        } else {
            hideInspector();
        }
    }

    function hideInspector() {
        if (refs.inspector) {
            refs.inspector.hidden = true;
            refs.inspector.innerHTML = '';
        }
    }

    function renderZones() {
        if (!refs.zones) {
            return;
        }
        refs.zones.innerHTML = '';
        state.zoneEls = {};
        state.zones.forEach(function (zone) {
            if (Number(zone.floor) !== state.floor) {
                return;
            }
            var el = document.createElement('div');
            el.className = 'siqo-plan-zone';
            el.setAttribute('role', 'group');
            el.setAttribute('aria-label', zone.name);
            el.setAttribute('data-zone-id', String(zone.id));
            el.style.left = zone.x + 'px';
            el.style.top = zone.y + 'px';
            el.style.width = zone.w + 'px';
            el.style.height = zone.h + 'px';
            if (zone.bgUrl) {
                el.style.backgroundImage = 'url("' + zone.bgUrl.replace(/"/g, '%22') + '")';
                el.style.backgroundSize = 'cover';
                el.style.backgroundPosition = 'center';
            }
            var tint = document.createElement('span');
            tint.className = 'siqo-plan-zone-tint';
            tint.style.background = zone.color || 'transparent';
            var label = document.createElement('span');
            label.className = 'siqo-plan-zone-label';
            label.textContent = zone.name;
            el.appendChild(tint);
            el.appendChild(label);
            ['se', 'e', 's'].forEach(function (dir) {
                var handle = document.createElement('span');
                handle.className = 'siqo-plan-handle siqo-plan-handle-' + dir;
                handle.setAttribute('data-zone-handle', dir);
                handle.setAttribute('aria-hidden', 'true');
                el.appendChild(handle);
            });
            refs.zones.appendChild(el);
            state.zoneEls[zone.id] = el;
        });
    }

    function zoneById(id) {
        for (var i = 0; i < state.zones.length; i++) {
            if (Number(state.zones[i].id) === Number(id)) {
                return state.zones[i];
            }
        }
        return null;
    }

    function zoneGeometry(el) {
        return {
            id: int(el.getAttribute('data-zone-id'), 0),
            x: Math.round(parseFloat(el.style.left) || 0),
            y: Math.round(parseFloat(el.style.top) || 0),
            w: Math.round(parseFloat(el.style.width) || 240),
            h: Math.round(parseFloat(el.style.height) || 160)
        };
    }

    function selectZone(el) {
        if (state.selectedZone) {
            state.selectedZone.classList.remove('is-selected');
        }
        state.selectedZone = el || null;
        if (state.selectedZone) {
            state.selectedZone.classList.add('is-selected');
            buildZoneInspector(state.selectedZone);
        } else if (state.editing && !state.selected) {
            hideInspector();
        }
    }

    function applyZonePatch(zone, patch) {
        Object.keys(patch).forEach(function (key) {
            zone[key] = patch[key];
        });
        var data = { id: zone.id };
        Object.keys(patch).forEach(function (key) {
            data[key] = patch[key];
        });
        post('siqo_zone_update', data).then(function (result) {
            if (result && result.success) {
                state.zones = result.data.zones || state.zones;
                renderZones();
                setStatus('Zona aggiornata', false);
            } else {
                setStatus('Aggiornamento zona non riuscito', true);
            }
        });
    }

    function saveZoneGeometry(zone) {
        post('siqo_zone_update', { id: zone.id, x: zone.x, y: zone.y, w: zone.w, h: zone.h });
    }

    function post(action, data) {
        if (!refs.nonce) {
            return Promise.resolve(null);
        }
        var body = new URLSearchParams();
        body.set('action', action);
        body.set('nonce', refs.nonce.value);
        Object.keys(data || {}).forEach(function (key) {
            body.set(key, String(data[key]));
        });
        return fetch(refs.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: body
        }).then(function (response) {
            return response.json();
        }).catch(function () {
            return null;
        });
    }

    function buildZoneInspector(el) {
        if (!refs.inspector) {
            return;
        }
        var zone = zoneById(el.getAttribute('data-zone-id'));
        if (!zone) {
            return;
        }
        refs.inspector.innerHTML =
            '<div class="siqo-plan-inspector-head"><strong></strong>' +
            '<button type="button" data-plan-close aria-label="Chiudi">&times;</button></div>' +
            '<label class="siqo-plan-field">Nome<input type="text" maxlength="60" data-zone-name></label>' +
            '<label class="siqo-plan-field">Colore<input type="color" data-zone-color></label>' +
            '<div class="siqo-plan-field"><button type="button" data-zone-bg>Sfondo</button>' +
            '<button type="button" data-zone-bg-clear>Rimuovi sfondo</button></div>' +
            '<button type="button" class="siqo-plan-danger" data-zone-delete>Elimina zona</button>';
        refs.inspector.hidden = false;
        refs.inspector.setAttribute('aria-label', zone.name);
        qs('.siqo-plan-inspector-head strong', refs.inspector).textContent = zone.name;
        qs('[data-zone-name]', refs.inspector).value = zone.name;
        qs('[data-zone-color]', refs.inspector).value = zone.color || '#a6462f';

        qs('[data-plan-close]', refs.inspector).addEventListener('click', function () {
            selectZone(null);
        });
        qs('[data-zone-name]', refs.inspector).addEventListener('change', function (event) {
            applyZonePatch(zone, { name: event.target.value });
        });
        qs('[data-zone-color]', refs.inspector).addEventListener('change', function (event) {
            applyZonePatch(zone, { color: event.target.value });
        });
        qs('[data-zone-bg]', refs.inspector).addEventListener('click', function () {
            if (window.wp && window.wp.media) {
                var frame = window.wp.media({
                    title: 'Sfondo zona',
                    multiple: false,
                    library: { type: 'image' }
                });
                frame.on('select', function () {
                    var att = frame.state().get('selection').first().toJSON();
                    applyZonePatch(zone, { bg: att.id });
                });
                frame.open();
            } else if (refs.file) {
                refs.file.click();
            }
        });
        qs('[data-zone-bg-clear]', refs.inspector).addEventListener('click', function () {
            applyZonePatch(zone, { bg: 0 });
        });
        qs('[data-zone-delete]', refs.inspector).addEventListener('click', function () {
            if (!window.confirm('Eliminare la zona?')) {
                return;
            }
            post('siqo_zone_delete', { id: zone.id }).then(function (result) {
                if (result && result.success) {
                    state.zones = result.data.zones || [];
                    selectZone(null);
                    renderZones();
                    setStatus('Zona eliminata', false);
                } else {
                    setStatus('Eliminazione non riuscita', true);
                }
            });
        });
    }

    function zoneOptions(selected) {
        var html = '<option value="0">Nessuna</option>';
        state.zones.forEach(function (z) {
            if (Number(z.floor) !== state.floor) {
                return;
            }
            html += '<option value="' + z.id + '"' + (Number(selected) === Number(z.id) ? ' selected' : '') + '>' + esc(z.name) + '</option>';
        });
        return html;
    }

    function applyCardPatch(card, patch) {
        var current = cardData(card);
        Object.keys(patch).forEach(function (key) {
            current[key] = patch[key];
        });
        cardSet(card, current);
        writeCard(card, current);
        /*
         * Cambiando forma cambiano anche le maniglie disponibili:
         * passando da rettangolo a tondo le laterali sparivano solo
         * dopo un nuovo click. Qui si riallineano subito.
         */
        if (state.editing && state.selected === card) {
            addHandles(card);
        }
        saveLayout();
        return current;
    }

    function positionInspector(card) {
        if (!refs.inspector || !card) {
            return;
        }
        /*
         * L'inspector era `position: absolute` senza top/left: finiva in fondo
         * alla pagina (top ~715px, fuori dallo schermo) e sembrava che la
         * modifica del tavolo non esistesse. Ora si ancora al tavolo
         * selezionato, restando dentro la viewport.
         */
        var cr = card.getBoundingClientRect();
        var ir = refs.inspector.getBoundingClientRect();
        var gap = 14;
        var vw = window.innerWidth || document.documentElement.clientWidth;
        var vh = window.innerHeight || document.documentElement.clientHeight;

        var left = cr.right + gap;
        if (left + ir.width > vw - 12) {
            left = cr.left - ir.width - gap;
        }
        if (left < 12) {
            left = Math.max(12, vw - ir.width - 12);
        }

        var top = cr.top + (cr.height - ir.height) / 2;
        top = Math.max(12, Math.min(top, vh - ir.height - 12));

        refs.inspector.style.position = 'fixed';
        refs.inspector.style.left = Math.round(left) + 'px';
        refs.inspector.style.top = Math.round(top) + 'px';
    }

    function buildTableInspector(card) {
        if (!refs.inspector) {
            return;
        }
        var c = cardData(card);
        refs.inspector.innerHTML =
            '<div class="siqo-plan-inspector-head"><strong></strong>' +
            '<button type="button" data-plan-close aria-label="Chiudi">&times;</button></div>' +
            '<label class="siqo-plan-field">Forma<select data-plan-shape><option value="rect">Rettangolo</option><option value="square">Quadrato</option><option value="round">Tondo</option><option value="oval">Ovale</option><option value="hexagon">Esagono</option><option value="triangle">Triangolo</option></select></label>' +
            '<label class="siqo-plan-field">Sedie<span class="siqo-plan-stepper"><button type="button" data-seats="-" aria-label="Meno sedie">&minus;</button><output data-seats-value></output><button type="button" data-seats="+" aria-label="Più sedie">+</button></span></label>' +
            '<label class="siqo-plan-field">Zona<select data-plan-zone-list>' + zoneOptions(c.zone) + '</select></label>' +
            '<p class="siqo-plan-inspector-meta"></p>';
        refs.inspector.hidden = false;
        refs.inspector.setAttribute('aria-label', card.getAttribute('data-table-name') || 'Tavolo ' + c.id);
        qs('.siqo-plan-inspector-head strong', refs.inspector).textContent = card.getAttribute('data-table-name') || 'Tavolo ' + c.id;
        qs('.siqo-plan-inspector-meta', refs.inspector).textContent = card.getAttribute('data-table-status-label') || '';
        qs('[data-plan-shape]', refs.inspector).value = c.shape;
        qs('[data-seats-value]', refs.inspector).textContent = c.seats;

        qs('[data-plan-close]', refs.inspector).addEventListener('click', function () {
            selectCard(null);
        });
        qs('[data-plan-shape]', refs.inspector).addEventListener('change', function (event) {
            applyCardPatch(card, { shape: event.target.value });
        });
        qs('[data-plan-zone-list]', refs.inspector).addEventListener('change', function (event) {
            applyCardPatch(card, { zone: int(event.target.value, 0) });
        });
        qsa('[data-seats]', refs.inspector).forEach(function (button) {
            button.addEventListener('click', function () {
                var value = clamp(cardData(card).seats + (button.getAttribute('data-seats') === '+' ? 1 : -1), 0, D.maxSeats);
                qs('[data-seats-value]', refs.inspector).textContent = value;
                applyCardPatch(card, { seats: value });
            });
        });

        positionInspector(card);
    }

    function setZoom(next) {
        state.zoom = clamp(Math.round(next * 10) / 10, 0.3, 2);
        applyCanvas();
    }

    function fitZoom() {
        if (!refs.area) {
            return;
        }
        /*
         * Prima si misurava refs.area: in fullscreen l'area conserva l'altezza
         * ridotta della pagina e il calcolo scendeva al 40%, lasciando la mappa
         * minuscola in alto a sinistra. Si misura lo stage realmente visibile e
         * si toglie lo spazio della toolbar, che ora vive dentro lo stage.
         */
        var stage = refs.stage || refs.area;
        var rect = stage.getBoundingClientRect();
        var toolbar = refs.toolbar ? refs.toolbar.getBoundingClientRect().height : 0;
        var disponibileH = Math.max(120, rect.height - toolbar - 24);
        var disponibileW = Math.max(120, rect.width - 24);

        var zx = disponibileW / state.canvas.w;
        var zy = disponibileH / state.canvas.h;
        var z = Math.min(zx, zy, 1);

        /*
         * Soglia di leggibilità.
         * Con il canvas 1200x800 e uno stage da 490px l'adattamento scendeva al
         * 40-60%: i tavoli diventavano miniature illeggibili. Sotto una certa
         * soglia conviene lo scorrimento invece di rimpicciolire all'infinito.
         */
        z = Math.max(z, 0.85);

        setZoom(z);
        if (stage) {
            stage.scrollTop = 0;
            stage.scrollLeft = 0;
        }
    }

    function pointToCanvas(event) {
        var rect = refs.canvas.getBoundingClientRect();
        return {
            x: (event.clientX - rect.left) / state.zoom,
            y: (event.clientY - rect.top) / state.zoom
        };
    }

    function growFor(c) {
        if (c.x + c.w + 40 > state.canvas.w) {
            state.canvas.w = Math.min(D.maxDim, c.x + c.w + 40);
        }
        if (c.y + c.h + 40 > state.canvas.h) {
            state.canvas.h = Math.min(D.maxDim, c.y + c.h + 40);
        }
    }

    function finishDrag() {
        if (!state.drag) {
            return;
        }
        var card = state.drag.card;
        var moved = state.drag.moved;
        if (state.drag.pointerId !== null && card.hasPointerCapture && card.hasPointerCapture(state.drag.pointerId)) {
            card.releasePointerCapture(state.drag.pointerId);
        }
        state.drag = null;
        if (moved) {
            state.suppressClick = true;
            window.setTimeout(function () {
                state.suppressClick = false;
            }, 350);
            saveLayout();
        }
    }

    function beginResize(event, handle, owner) {
        selectCard(owner);
        var dir = handle.getAttribute('data-plan-handle');
        var origin = cardData(owner);
        var start = pointToCanvas(event);
        function onMove(ev) {
            var p = pointToCanvas(ev);
            var c = cardData(owner);
            var dw = p.x - start.x;
            var dh = p.y - start.y;
            var regular = (c.shape !== 'rect' && c.shape !== 'oval');
            if (dir === 'se' || dir === 'e') {
                c.w = origin.w + dw;
            }
            if (dir === 'se' || dir === 's') {
                c.h = origin.h + dh;
            }
            c.w = Math.max(D.minW, Math.round(c.w / D.step) * D.step);
            c.h = Math.max(D.minH, Math.round(c.h / D.step) * D.step);
            // Le forme regolari restano proporzionate; l'ovale e il rettangolo
            // devono poter essere più larghi che alti.
            if (regular) {
                /*
                 * Con una sola maniglia d'angolo il lato deve seguire il
                 * trascinamento piu' deciso, non il minore: chi allarga verso
                 * destra senza scendere abbastanza vedeva il tavolo fermo.
                 */
                var side = Math.max(D.minW, Math.round(Math.max(c.w, c.h) / D.step) * D.step);
                c.w = side;
                c.h = side;
            }
            cardSet(owner, c);
            writeCard(owner, c);
            growFor(c);
            applyCanvas();
        }
        function onUp() {
            owner.removeEventListener('pointermove', onMove);
            owner.removeEventListener('pointerup', onUp);
            owner.removeEventListener('pointercancel', onUp);
            saveLayout();
        }
        if (owner.setPointerCapture) {
            owner.setPointerCapture(event.pointerId);
        }
        owner.addEventListener('pointermove', onMove);
        owner.addEventListener('pointerup', onUp);
        owner.addEventListener('pointercancel', onUp);
        event.preventDefault();
        event.stopPropagation();
    }

    function onCanvasPointerDown(event) {
        var handle = event.target.closest ? event.target.closest('[data-plan-handle]') : null;
        if (handle && state.editing) {
            var owner = handle.closest('.fo_table_cell');
            if (owner) {
                beginResize(event, handle, owner);
                return;
            }
        }
        var card = event.target.closest ? event.target.closest('.fo_table_cell') : null;
        if (!card || !refs.canvas.contains(card)) {
            if (refs.stage && refs.stage.contains(event.target) && state.view === 'plan') {
                state.pan = {
                    startX: event.clientX + refs.stage.scrollLeft,
                    startY: event.clientY + refs.stage.scrollTop
                };
                refs.stage.style.cursor = 'grabbing';
            }
            return;
        }
        if (!state.editing) {
            return;
        }
        selectCard(card);
        var point = pointToCanvas(event);
        var rect = card.getBoundingClientRect();
        state.drag = {
            card: card,
            pointerId: event.pointerId,
            offsetX: (event.clientX - rect.left) / state.zoom,
            offsetY: (event.clientY - rect.top) / state.zoom,
            startX: point.x,
            startY: point.y,
            moved: false
        };
        if (card.setPointerCapture) {
            card.setPointerCapture(event.pointerId);
        }
        event.preventDefault();
    }

    function onPointerMove(event) {
        if (state.pan && refs.stage) {
            refs.stage.scrollLeft = state.pan.startX - event.clientX;
            refs.stage.scrollTop = state.pan.startY - event.clientY;
            return;
        }
        if (!state.drag || event.pointerId !== state.drag.pointerId) {
            return;
        }
        var point = pointToCanvas(event);
        if (Math.abs(point.x - state.drag.startX) > 3 || Math.abs(point.y - state.drag.startY) > 3) {
            state.drag.moved = true;
        }
        var x = Math.max(0, Math.round((point.x - state.drag.offsetX) / D.step) * D.step);
        var y = Math.max(0, Math.round((point.y - state.drag.offsetY) / D.step) * D.step);
        var card = state.drag.card;
        card.dataset.planX = String(x);
        card.dataset.planY = String(y);
        card.style.setProperty('left', x + 'px', 'important');
        card.style.setProperty('top', y + 'px', 'important');
        growFor(cardData(card));
        applyCanvas();
    }

    function onPointerUp(event) {
        if (state.pan) {
            state.pan = null;
            if (refs.stage) {
                refs.stage.style.cursor = '';
            }
            return;
        }
        if (state.drag && event.pointerId === state.drag.pointerId) {
            finishDrag();
        }
    }

    function onCanvasClick(event) {
        var card = event.target.closest ? event.target.closest('.fo_table_cell') : null;
        if (!card || !refs.canvas.contains(card)) {
            if (state.editing) {
                selectCard(null);
            }
            return;
        }
        if (state.editing || state.suppressClick) {
            event.preventDefault();
            event.stopPropagation();
            if (state.editing && !state.suppressClick) {
                selectCard(card);
            }
            return;
        }
        if (typeof window.SIQO_tab_Card_show === 'function') {
            event.preventDefault();
            event.stopPropagation();
            /*
             * Non cambiare vista qui.
             *
             * Prima si chiamava setView('grid') prima di aprire il pannello del
             * tavolo: la mappa veniva smontata e, alla chiusura del pannello,
             * restava visibile la griglia. Da fuori sembrava un "mash up" tra le
             * due viste. Il pannello ordine è una modale: si apre sopra la mappa
             * e, chiudendola, si torna esattamente dove si era.
             */
            window.SIQO_tab_Card_show(card);
        }
    }

    function onKeyDown(event) {
        if (event.altKey && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            var index = -1;
            for (var i = 0; i < state.floors.length; i++) {
                if (Number(state.floors[i].id) === state.floor) {
                    index = i;
                }
            }
            if (index >= 0 && state.floors.length > 1) {
                event.preventDefault();
                var next = (index + (event.key === 'ArrowRight' ? 1 : -1) + state.floors.length) % state.floors.length;
                setFloor(state.floors[next].id);
                var tab = qs('[data-floor="' + state.floors[next].id + '"]', refs.tabs);
                if (tab) {
                    tab.focus();
                }
            }
            return;
        }
        if (event.key === 'Escape') {
            closeManager();
            state.drawZone = false;
            selectCard(null);
            return;
        }
        if (!state.editing) {
            if (event.key === 'Enter' && state.selected) {
                state.selected.click();
            }
            return;
        }
        if (event.key === 'Tab' && state.view === 'plan') {
            var order = visibleCards();
            if (!order.length) {
                return;
            }
            var current = order.indexOf(state.selected);
            var step = event.shiftKey ? -1 : 1;
            var target = order[(current + step + order.length) % order.length];
            if (current === -1) {
                target = order[0];
            }
            event.preventDefault();
            selectCard(target);
            return;
        }
        if (!state.selected || ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].indexOf(event.key) === -1) {
            return;
        }
        event.preventDefault();
        var delta = event.shiftKey ? 50 : D.step;
        var c = cardData(state.selected);
        if (event.key === 'ArrowLeft') {
            c.x = Math.max(0, c.x - delta);
        }
        if (event.key === 'ArrowRight') {
            c.x = c.x + delta;
        }
        if (event.key === 'ArrowUp') {
            c.y = Math.max(0, c.y - delta);
        }
        if (event.key === 'ArrowDown') {
            c.y = c.y + delta;
        }
        cardSet(state.selected, c);
        writeCard(state.selected, c);
        growFor(c);
        applyCanvas();
        saveLayout();
    }

    function onZonesPointerDown(event) {
        if (!state.editing || event.button !== 0) {
            return;
        }
        var el = event.target.closest ? event.target.closest('.siqo-plan-zone') : null;
        if (!el) {
            return;
        }
        var zone = zoneById(el.getAttribute('data-zone-id'));
        if (!zone) {
            return;
        }
        var handle = event.target.closest('[data-zone-handle]');
        selectCard(null);
        selectZone(el);
        var dir = handle ? handle.getAttribute('data-zone-handle') : '';
        var origin = zoneGeometry(el);
        var start = pointToCanvas(event);
        function onMove(ev) {
            var p = pointToCanvas(ev);
            var dx = Math.round((p.x - start.x) / D.step) * D.step;
            var dy = Math.round((p.y - start.y) / D.step) * D.step;
            if (dir) {
                var w = origin.w;
                var h = origin.h;
                if (dir === 'se' || dir === 'e') {
                    w = Math.max(D.minW, origin.w + (p.x - start.x));
                }
                if (dir === 'se' || dir === 's') {
                    h = Math.max(D.minH, origin.h + (p.y - start.y));
                }
                zone.w = Math.round(w / D.step) * D.step;
                zone.h = Math.round(h / D.step) * D.step;
            } else {
                zone.x = Math.max(0, origin.x + dx);
                zone.y = Math.max(0, origin.y + dy);
            }
            el.style.left = zone.x + 'px';
            el.style.top = zone.y + 'px';
            el.style.width = zone.w + 'px';
            el.style.height = zone.h + 'px';
            growFor({ x: zone.x, y: zone.y, w: zone.w, h: zone.h });
            applyCanvas();
        }
        function onUp() {
            el.removeEventListener('pointermove', onMove);
            el.removeEventListener('pointerup', onUp);
            el.removeEventListener('pointercancel', onUp);
            saveZoneGeometry(zone);
        }
        if (el.setPointerCapture) {
            el.setPointerCapture(event.pointerId);
        }
        el.addEventListener('pointermove', onMove);
        el.addEventListener('pointerup', onUp);
        el.addEventListener('pointercancel', onUp);
        event.preventDefault();
        event.stopPropagation();
    }

    function refreshConfig() {
        return post('siqo_floors', {}).then(function (result) {
            if (result && result.success) {
                state.floors = result.data.floors || state.floors;
                state.zones = result.data.zones || state.zones;
                renderTabs();
                renderZones();
                renderManager();
            }
        });
    }

    function renderManager() {
        if (!refs.manager) {
            return;
        }
        var floorsHtml = state.floors.map(function (floor) {
            return '<li><span>' + esc(floor.name) + ' <small>' + int(floor.free, 0) + '/' + int(floor.busy, 0) + '</small></span>' +
                '<span class="siqo-plan-manager-actions">' +
                (floor.virtual ? '' : '<button type="button" data-floor-rename="' + floor.id + '">Rinomina</button>' +
                    '<button type="button" data-floor-delete="' + floor.id + '">Elimina</button>') +
                '</span></li>';
        }).join('');
        var zonesHtml = state.zones.filter(function (zone) {
            return Number(zone.floor) === state.floor;
        }).map(function (zone) {
            return '<li><span>' + esc(zone.name) + '</span><span class="siqo-plan-manager-actions">' +
                '<button type="button" data-zone-rename="' + zone.id + '">Rinomina</button>' +
                '<button type="button" data-zone-remove="' + zone.id + '">Elimina</button></span></li>';
        }).join('');

        /*
         * Tavoli del piano corrente: da qui si creano e si eliminano i tavoli
         * senza uscire dalla vista disposizione.
         */
        var tablesHtml = visibleCards().map(function (card) {
            var tid = int(card.dataset.planId, 0);
            if (!tid) { return ''; }
            var tname = card.getAttribute('data-table-name') || ('Tavolo ' + tid);
            var busy = card.getAttribute('fotable_status') === '1';
            return '<li><span>' + esc(tname) + ' <small>' + (busy ? 'occupato' : 'libero') + '</small></span>' +
                '<span class="siqo-plan-manager-actions">' +
                '<button type="button" data-table-delete="' + tid + '">Elimina</button></span></li>';
        }).join('');

        refs.manager.innerHTML =
            '<div class="siqo-plan-manager-head"><strong id="siqo-plan-manager-title">Gestisci disposizione</strong>' +
            '<button type="button" data-manager-close aria-label="Chiudi">&times;</button></div>' +
            '<div class="siqo-plan-manager-cols">' +
            '<section><h3>Piani</h3><ul>' + (floorsHtml || '<li>Nessun piano</li>') + '</ul>' +
            '<button type="button" data-floor-add>Nuovo piano</button></section>' +
            '<section><h3>Zone del piano</h3><ul>' + (zonesHtml || '<li>Nessuna zona</li>') + '</ul>' +
            '<button type="button" data-zone-add>Nuova zona</button> ' +
            '<button type="button" data-zone-draw>Disegna zona</button></section>' +
            '<section><h3>Tavoli del piano</h3><ul>' + (tablesHtml || '<li>Nessun tavolo</li>') + '</ul>' +
            '<button type="button" data-table-add>Nuovo tavolo</button></section>' +
            '</div>';

        qs('[data-manager-close]', refs.manager).addEventListener('click', closeManager);
        qsa('[data-floor-add]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', addFloor);
        });
        qsa('[data-floor-rename]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', function () {
                renameFloor(int(btn.getAttribute('data-floor-rename'), 0));
            });
        });
        qsa('[data-floor-delete]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', function () {
                removeFloor(int(btn.getAttribute('data-floor-delete'), 0));
            });
        });
        qsa('[data-zone-add]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', addZone);
        });
        qsa('[data-zone-draw]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.drawZone = true;
                if (state.view !== 'plan') {
                    setView('plan');
                }
                setEditing(true);
                closeManager();
                setStatus('Trascina sulla mappa per disegnare la zona', false);
            });
        });
        qsa('[data-zone-rename]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', function () {
                renameZone(int(btn.getAttribute('data-zone-rename'), 0));
            });
        });
        qsa('[data-zone-remove]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', function () {
                removeZone(int(btn.getAttribute('data-zone-remove'), 0));
            });
        });
        qsa('[data-table-add]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', addPlanTable);
        });
        qsa('[data-table-delete]', refs.manager).forEach(function (btn) {
            btn.addEventListener('click', function () {
                deletePlanTable(int(btn.getAttribute('data-table-delete'), 0));
            });
        });
    }

    /*
     * Creazione / eliminazione tavoli dalla mappa.
     * Riusa gli endpoint già presenti (SIQO_insert_post_ajax /
     * SIQO_delete_post_ajax) con lo stesso nonce del pannello impostazioni.
     */
    function planTableNonce() {
        var el = document.querySelector('input[name="_siqononce_insert_post_ajax_nonce"]');
        return el ? el.value : '';
    }

    function addPlanTable() {
        var name = window.prompt('Nome del nuovo tavolo');
        if (!name) {
            return;
        }
        var nonce = planTableNonce();
        if (!nonce) {
            setStatus('Nonce mancante: ricarica la pagina', true);
            return;
        }
        var body = new URLSearchParams();
        body.set('action', 'SIQO_insert_post_ajax');
        body.set('nonce', nonce);
        body.set('_siqononce_insert_post_ajax_nonce', nonce);
        body.set('cpt', 'tavoli');
        body.set('title', name);
        body.set('content', '');
        setStatus('Creo il tavolo…', false);
        fetch(refs.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.success === false) {
                    setStatus((res.data && res.data.message) || 'Creazione non riuscita', true);
                    return;
                }
                setStatus('Tavolo creato, ricarico…', false);
                window.location.reload();
            })
            .catch(function () {
                setStatus('Errore di rete durante la creazione', true);
            });
    }

    function deletePlanTable(id) {
        if (!id) {
            return;
        }
        if (!window.confirm('Eliminare questo tavolo? L\'operazione non si può annullare.')) {
            return;
        }
        var nonce = planTableNonce();
        if (!nonce) {
            setStatus('Nonce mancante: ricarica la pagina', true);
            return;
        }
        var body = new URLSearchParams();
        body.set('action', 'SIQO_delete_post_ajax');
        body.set('nonce', nonce);
        body.set('_siqononce_insert_post_ajax_nonce', nonce);
        body.set('delete_id', String(id));
        setStatus('Elimino il tavolo…', false);
        fetch(refs.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.success === false) {
                    setStatus((res.data && res.data.message) || 'Eliminazione non riuscita', true);
                    return;
                }
                setStatus('Tavolo eliminato, ricarico…', false);
                window.location.reload();
            })
            .catch(function () {
                setStatus('Errore di rete durante l\'eliminazione', true);
            });
    }

    function openManager() {
        renderManager();
        refs.manager.hidden = false;
        refs.manager.setAttribute('tabindex', '-1');
        refs.manage.setAttribute('aria-expanded', 'true');
        /*
         * Il pannello era `position: static`: si apriva in fondo alla pagina,
         * sotto la mappa, e non si capiva che fosse collegato al pulsante.
         * Ora compare come popover subito sotto "Gestisci".
         */
        if (refs.manage) {
            var br = refs.manage.getBoundingClientRect();
            var mw = refs.manager.offsetWidth || 360;
            var mh = refs.manager.offsetHeight || 320;
            var vw = window.innerWidth || document.documentElement.clientWidth;
            var vh = window.innerHeight || document.documentElement.clientHeight;
            var left = Math.min(br.left, vw - mw - 12);
            var top = br.bottom + 8;
            /* se non c'è spazio sotto il pulsante, il pannello sale */
            if (top + mh > vh - 12) {
                top = Math.max(12, vh - mh - 12);
            }
            refs.manager.style.position = 'fixed';
            refs.manager.style.left = Math.max(12, Math.round(left)) + 'px';
            refs.manager.style.top = Math.round(top) + 'px';
        }
        try {
            refs.manager.focus({ preventScroll: true });
        } catch (err) {
            refs.manager.focus();
        }
    }

    function closeManager() {
        var hadFocus = refs.manager && refs.manager.contains(document.activeElement);
        if (refs.manager) {
            refs.manager.hidden = true;
        }
        if (refs.manage) {
            refs.manage.setAttribute('aria-expanded', 'false');
            if (hadFocus) {
                refs.manage.focus();
            }
        }
    }

    function addFloor() {
        var name = window.prompt('Nome del nuovo piano');
        if (!name) {
            return;
        }
        var copy = window.confirm('Copiare la disposizione dal piano corrente?') ? state.floor : '';
        post('siqo_floor_create', { name: name, copy_from: copy }).then(function (result) {
            if (result && result.success) {
                state.floors = result.data.floors || state.floors;
                state.zones = result.data.zones || state.zones;
                renderTabs();
                renderManager();
                setStatus('Piano creato', false);
            } else {
                setStatus(result && result.data && result.data.message ? result.data.message : 'Creazione non riuscita', true);
            }
        });
    }

    function renameFloor(id) {
        var floor = null;
        state.floors.forEach(function (item) {
            if (Number(item.id) === id) {
                floor = item;
            }
        });
        if (!floor) {
            return;
        }
        var name = window.prompt('Nuovo nome del piano', floor.name);
        if (!name) {
            return;
        }
        post('siqo_floor_update', { id: id, name: name }).then(function (result) {
            if (result && result.success) {
                state.floors = result.data.floors || state.floors;
                renderTabs();
                renderManager();
            } else {
                setStatus('Rinomina non riuscita', true);
            }
        });
    }

    function removeFloor(id) {
        if (!window.confirm('Eliminare il piano? Le zone del piano verranno rimosse.')) {
            return;
        }
        post('siqo_floor_delete', { id: id }).then(function (result) {
            if (result && result.success) {
                state.floors = result.data.floors || state.floors;
                state.zones = result.data.zones || state.zones;
                if (state.floor === id) {
                    setFloor(0);
                }
                renderManager();
                setStatus('Piano eliminato', false);
            } else if (result && result.data && result.data.tables) {
                if (!window.confirm('Il piano contiene tavoli. Spostarli sul piano terra?')) {
                    return;
                }
                post('siqo_floor_delete', { id: id, move_to: 0 }).then(function (moved) {
                    if (moved && moved.success) {
                        state.floors = moved.data.floors || state.floors;
                        state.zones = moved.data.zones || state.zones;
                        if (state.floor === id) {
                            setFloor(0);
                        }
                        renderManager();
                        setStatus('Piano eliminato', false);
                    }
                });
            } else {
                setStatus(result && result.data && result.data.message ? result.data.message : 'Eliminazione non riuscita', true);
            }
        });
    }

    function addZone() {
        var name = window.prompt('Nome della nuova zona');
        if (!name) {
            return;
        }
        post('siqo_zone_create', { name: name, floor_id: state.floor }).then(function (result) {
            if (result && result.success) {
                state.zones = result.data.zones || state.zones;
                renderZones();
                renderManager();
                setStatus('Zona creata', false);
            } else {
                setStatus(result && result.data && result.data.message ? result.data.message : 'Creazione non riuscita', true);
            }
        });
    }

    function renameZone(id) {
        var zone = zoneById(id);
        if (!zone) {
            return;
        }
        var name = window.prompt('Nuovo nome della zona', zone.name);
        if (!name) {
            return;
        }
        applyZonePatch(zone, { name: name });
        renderManager();
    }

    function removeZone(id) {
        if (!window.confirm('Eliminare la zona?')) {
            return;
        }
        post('siqo_zone_delete', { id: id }).then(function (result) {
            if (result && result.success) {
                state.zones = result.data.zones || state.zones;
                selectZone(null);
                renderZones();
                renderManager();
            }
        });
    }

    function startDraw(event) {
        if (!state.drawZone || !state.editing) {
            return;
        }
        var target = event.target;
        if (target.closest && (target.closest('.fo_table_cell') || target.closest('.siqo-plan-zone'))) {
            return;
        }
        var start = pointToCanvas(event);
        var ghost = document.createElement('div');
        ghost.className = 'siqo-plan-zone siqo-plan-zone-ghost';
        ghost.style.left = start.x + 'px';
        ghost.style.top = start.y + 'px';
        ghost.style.width = '0px';
        ghost.style.height = '0px';
        refs.zones.appendChild(ghost);
        function onMove(ev) {
            var p = pointToCanvas(ev);
            var x = Math.max(0, Math.min(start.x, p.x));
            var y = Math.max(0, Math.min(start.y, p.y));
            ghost.style.left = x + 'px';
            ghost.style.top = y + 'px';
            ghost.style.width = Math.max(20, Math.abs(p.x - start.x)) + 'px';
            ghost.style.height = Math.max(20, Math.abs(p.y - start.y)) + 'px';
        }
        function onUp(ev) {
            document.removeEventListener('pointermove', onMove);
            document.removeEventListener('pointerup', onUp);
            var p = pointToCanvas(ev);
            var geo = {
                x: Math.max(0, Math.round(Math.min(start.x, p.x) / D.step) * D.step),
                y: Math.max(0, Math.round(Math.min(start.y, p.y) / D.step) * D.step),
                w: Math.max(D.minW, Math.round(Math.abs(p.x - start.x) / D.step) * D.step),
                h: Math.max(D.minH, Math.round(Math.abs(p.y - start.y) / D.step) * D.step)
            };
            ghost.parentNode.removeChild(ghost);
            state.drawZone = false;
            var name = window.prompt('Nome della zona');
            if (!name) {
                return;
            }
            geo.name = name;
            geo.floor_id = state.floor;
            post('siqo_zone_create', geo).then(function (result) {
                if (result && result.success) {
                    state.zones = result.data.zones || state.zones;
                    renderZones();
                    renderManager();
                    setStatus('Zona creata', false);
                } else {
                    setStatus('Creazione zona non riuscita', true);
                }
            });
        }
        document.addEventListener('pointermove', onMove);
        document.addEventListener('pointerup', onUp);
        event.preventDefault();
        event.stopPropagation();
    }

    function payload() {
        var tables = visibleCards().map(function (card) {
            var c = cardData(card);
            return {
                id: c.id,
                x: c.x,
                y: c.y,
                w: c.w,
                h: c.h,
                shape: c.shape,
                seats: c.seats,
                zone_id: c.zone
            };
        });
        var zones = state.zones.filter(function (zone) {
            return Number(zone.floor) === state.floor;
        }).map(function (zone) {
            return { id: zone.id, x: zone.x, y: zone.y, w: zone.w, h: zone.h };
        });
        return {
            action: 'siqo_save_table_layout',
            nonce: refs.nonce ? refs.nonce.value : '',
            layout: JSON.stringify({
                floor_id: state.floor,
                canvas: state.canvas,
                tables: tables,
                zones: zones
            })
        };
    }

    function saveLayout() {
        if (!refs.nonce) {
            return;
        }
        setStatus('Salvataggio...', false);
        fetch(refs.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: new URLSearchParams(payload())
        }).then(function (response) {
            return response.json();
        }).then(function (result) {
            if (result && result.success) {
                if (result.data && result.data.canvas) {
                    state.canvas = result.data.canvas;
                    applyCanvas();
                }
                setStatus('Disposizione salvata', false);
            } else {
                var message = result && result.data && result.data.message ? result.data.message : 'Salvataggio non riuscito';
                setStatus(message, true);
            }
        }).catch(function () {
            setStatus('Salvataggio non riuscito', true);
        });
    }

    function bind() {
        qsa('[data-plan-view]', refs.toolbar).forEach(function (btn) {
            btn.addEventListener('click', function () {
                setView(btn.dataset.planView);
            });
        });
        refs.edit.addEventListener('click', function () {
            if (state.view !== 'plan') {
                setView('plan');
            }
            setEditing(!state.editing);
        });
        qsa('[data-plan-zoom]', refs.toolbar).forEach(function (btn) {
            btn.addEventListener('click', function () {
                var action = btn.dataset.planZoom;
                if (action === 'in') {
                    setZoom(state.zoom + 0.1);
                } else if (action === 'out') {
                    setZoom(state.zoom - 0.1);
                } else if (action === 'fit') {
                    fitZoom();
                }
            });
        });
        var reload = qs('[data-plan-reload]', refs.toolbar);
        if (reload) {
            reload.addEventListener('click', function () {
                window.location.reload();
            });
        }

        /*
         * Schermo intero: il pulsante dedicato ("Mappa intera") è stato rimosso
         * perché duplicava "Schermo intero" della barra di stato. Il blocco che
         * segue resta perché gestisce gli EVENTI del browser (syncFs): quando si
         * entra o si esce dal fullscreen, la toolbar viene spostata dentro lo
         * stage e lo zoom viene ricalcolato. Senza il pulsante il listener sul
         * click non viene registrato, ma la sincronizzazione sì.
         */
        var fsBtn = qs('[data-plan-fullscreen]', refs.toolbar);
        if (refs.stage) {
            if (fsBtn) {
                fsBtn.addEventListener('click', function () {
                    var doc = document;
                    if (doc.fullscreenElement || doc.webkitFullscreenElement) {
                        var exit = doc.exitFullscreen || doc.webkitExitFullscreen;
                        if (exit) {
                            var p1 = exit.call(doc);
                            if (p1 && p1.catch) {
                                p1.catch(function () {});
                            }
                        }
                        return;
                    }
                    var target = refs.stage;
                    var req = target.requestFullscreen || target.webkitRequestFullscreen;
                    if (!req) {
                        setStatus('Schermo intero non supportato da questo browser', true);
                        return;
                    }
                    var p2 = req.call(target);
                    if (p2 && p2.catch) {
                        // Su alcuni browser il fullscreen richiede un gesto utente o
                        // può essere bloccato da policy: niente errore in console.
                        p2.catch(function () {
                            setStatus('Schermo intero non disponibile', true);
                        });
                    }
                });
            }

            var syncFs = function () {
                var active = !!(document.fullscreenElement || document.webkitFullscreenElement);
                if (fsBtn) {
                    fsBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
                }
                document.body.classList.toggle('siqo-plan-fs', active);
                var label = fsBtn ? qs('.siqo-plan-fullscreen-label', fsBtn) : null;
                if (label) {
                    label.textContent = active ? 'Esci' : 'Mappa intera';
                }

                /*
                 * La toolbar vive fuori dalla vista (per restare visibile anche
                 * in griglia). In fullscreen il browser renderizza solo
                 * l'elemento a schermo intero e i suoi discendenti: quindi la
                 * spostiamo DENTRO lo stage solo mentre siamo in fullscreen, e
                 * la riportiamo al suo posto all'uscita.
                 */
                if (!refs.toolbarHome) {
                    refs.toolbarHome = refs.toolbar.parentNode;
                    refs.toolbarNext = refs.toolbar.nextSibling;
                }
                if (active) {
                    if (refs.toolbar.parentNode !== refs.stage) {
                        refs.stage.insertBefore(refs.toolbar, refs.stage.firstChild);
                    }
                } else if (refs.toolbar.parentNode !== refs.toolbarHome) {
                    refs.toolbarHome.insertBefore(refs.toolbar, refs.toolbarNext);
                }

                // ricalcola lo zoom sullo spazio ora disponibile
                window.setTimeout(fitZoom, 60);
            };
            document.addEventListener('fullscreenchange', syncFs);
            document.addEventListener('webkitfullscreenchange', syncFs);
        }
        if (refs.file) {
            refs.file.addEventListener('change', function () {
                var file = refs.file.files && refs.file.files[0];
                if (!file || !state.selectedZone) {
                    return;
                }
                var form = new FormData();
                form.append('action', 'siqo_zone_bg_upload');
                form.append('nonce', refs.nonce ? refs.nonce.value : '');
                form.append('zone_id', state.selectedZone.getAttribute('data-zone-id'));
                form.append('file', file);
                refs.file.value = '';
                setStatus('Caricamento sfondo...', false);
                fetch(refs.ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: form
                }).then(function (response) {
                    return response.json();
                }).then(function (result) {
                    if (result && result.success) {
                        state.zones = result.data.zones || state.zones;
                        renderZones();
                        setStatus('Sfondo aggiornato', false);
                    } else {
                        setStatus(result && result.data && result.data.message ? result.data.message : 'Caricamento non riuscito', true);
                    }
                }).catch(function () {
                    setStatus('Caricamento non riuscito', true);
                });
            });
        }
        refs.canvas.addEventListener('pointerdown', startDraw, true);
        refs.canvas.addEventListener('focusin', function (event) {
            var card = event.target.closest ? event.target.closest('.fo_table_cell') : null;
            if (card && state.editing && state.view === 'plan') {
                selectCard(card);
            }
        });
        refs.canvas.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }
            var card = event.target.closest ? event.target.closest('.fo_table_cell') : null;
            if (!card) {
                return;
            }
            event.preventDefault();
            selectCard(card);
        });
        refs.canvas.addEventListener('pointerdown', onCanvasPointerDown);
        refs.canvas.addEventListener('click', onCanvasClick, true);
        if (refs.manage) {
            refs.manage.addEventListener('click', function () {
                if (refs.manager.hidden) {
                    openManager();
                } else {
                    closeManager();
                }
            });
        }
        if (refs.tabs) {
            refs.tabs.addEventListener('keydown', onTabsKeyDown);
        }
        if (refs.zones) {
            refs.zones.addEventListener('pointerdown', onZonesPointerDown);
        }
        document.addEventListener('pointermove', onPointerMove);
        document.addEventListener('pointerup', onPointerUp);
        document.addEventListener('pointercancel', onPointerUp);
        document.addEventListener('keydown', onKeyDown);
    }

    function init() {
        refs.toolbar = qs('[data-plan-toolbar]');
        refs.area = qs('[data-plan-area]');
        refs.stage = qs('[data-plan-stage]');
        refs.canvas = qs('[data-plan-canvas]');
        refs.shell = qs('.siqo-plan-shell');
        refs.zones = qs('[data-plan-zones]');
        refs.grid = qs('[data-plan-grid]');
        refs.tabs = qs('[data-plan-tabs]');
        refs.status = qs('[data-plan-status]');
        refs.edit = qs('[data-plan-edit]');
        refs.hint = qs('[data-plan-hint]');
        refs.inspector = qs('[data-plan-inspector]');
        refs.manager = qs('[data-plan-manager]');
        refs.manage = qs('[data-plan-manage]');
        refs.file = qs('[data-plan-file]');
        refs.zoomValue = qs('[data-plan-zoom-value]');
        refs.nonce = qs('[data-plan-nonce]');
        refs.ajaxUrl = (window.SIQO_plan_editor && window.SIQO_plan_editor.ajaxUrl) || '/wp-admin/admin-ajax.php';
        var config = readConfig() || {};
        refs.floors = config.floors || [];
        if (!refs.toolbar || !refs.area || !refs.canvas || !refs.grid) {
            return;
        }
        state.cards = qsa('.fo_table_cell', refs.grid);
        state.floors = refs.floors;
        state.zones = config.zones || [];
        state.floor = int(config.floor, 0);
        if (config.canvas) {
            state.canvas = { w: int(config.canvas.w, 1200), h: int(config.canvas.h, 800) };
        }
        state.cards.forEach(function (card) {
            writeCard(card);
        });
        /*
         * Vista predefinita: GRIGLIA.
         *
         * La disposizione 2D è ancora sperimentale e serve soprattutto da una
         * postazione fissa: aprire la pagina sulla mappa costringeva a un click
         * per la vista che si usa davvero (griglia da cellulare e bancone).
         * La mappa resta a un click, dal toggle "Griglia | Disposizione".
         */
        state.view = 'grid';
        setView('grid');
        fitCanvasToContent();
        renderTabs();
        renderZones();
        renderManager();
        applyCanvas();
        fitZoom();
        bind();
        window.SIQO_plan = {
            setView: setView,
            setFloor: setFloor,
            getState: function () {
                return state;
            }
        };
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
