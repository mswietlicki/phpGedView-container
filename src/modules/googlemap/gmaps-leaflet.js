/**
 * The part of the Google Maps JavaScript API (v3) that PhpGedView's map pages use,
 * built on Leaflet with OpenStreetMap tiles. Google Maps no longer loads for this
 * site; with this file the pages' own scripts (placehierarchy.php, googlemap.php,
 * pedigree_map.php, places_edit.php) keep working nearly unchanged.
 *
 * Covered: Map, Marker, InfoWindow, Polyline, LatLng, LatLngBounds, Point, Size,
 * event, Geocoder (through Nominatim, OpenStreetMap's search) and InfoBubble (the
 * tabbed info window from infobubble.js). Load leaflet/leaflet.js first.
 *
 * GPL-2.0, like PhpGedView.
 */
(function () {
	'use strict';
	if (!window.L) {
		return;
	}
	var script = document.currentScript;
	var base = script ? script.src.replace(/[^\/]*(\?.*)?$/, '') : 'modules/googlemap/';

	function addCss() {
		if (document.getElementById('pgv-leaflet-css')) {
			return;
		}
		var link = document.createElement('link');
		link.id = 'pgv-leaflet-css';
		link.rel = 'stylesheet';
		link.href = base + 'leaflet/leaflet.css';
		document.head.appendChild(link);
		var style = document.createElement('style');
		style.textContent =
			'.leaflet-container{font:inherit;font-size:13px}' +
			'.leaflet-popup-content{margin:10px 14px;line-height:1.4}' +
			'.leaflet-popup-content .iwstyle{width:auto!important;max-width:300px}' +
			'.pgv-dot{border-radius:50%;border:2px solid #fff;box-shadow:0 0 2px #333}' +
			'.pgv-dot-green{background:#2e9e44}.pgv-dot-yellow{background:#f2c200}.pgv-dot-red{background:#d33}' +
			'.pgv-tabs{margin:-2px 14px 8px 0;border-bottom:1px solid #b9c0e2;white-space:nowrap;overflow-x:auto}' +
			'.pgv-tab{display:inline-block;padding:3px 8px;margin-right:2px;border:1px solid #b9c0e2;border-bottom:none;' +
			'border-radius:4px 4px 0 0;background:#eef1fa;color:#222;text-decoration:none}' +
			'.pgv-tab.active{background:#fff;font-weight:bold;position:relative;top:1px}';
		document.head.appendChild(style);
	}
	addCss();
	L.Icon.Default.imagePath = base + 'leaflet/images/';

	// --- events -------------------------------------------------------------
	function Events() {}
	Events.prototype.addListener = function (name, fn) {
		var all = this.__ev || (this.__ev = {});
		var list = all[name] || (all[name] = []);
		list.push(fn);
		return {
			remove: function () {
				var i = list.indexOf(fn);
				if (i >= 0) {
					list.splice(i, 1);
				}
			}
		};
	};
	Events.prototype.__fire = function (name, arg) {
		var list = this.__ev && this.__ev[name];
		if (!list) {
			return;
		}
		var copy = list.slice();
		for (var i = 0; i < copy.length; i++) {
			copy[i].call(this, arg);
		}
	};
	function inherit(Child) {
		Child.prototype = Object.create(Events.prototype);
		Child.prototype.constructor = Child;
	}

	// --- coordinates --------------------------------------------------------
	function LatLng(lat, lng) {
		if (lat && typeof lat === 'object') {
			lng = typeof lat.lng === 'function' ? lat.lng() : lat.lng;
			lat = typeof lat.lat === 'function' ? lat.lat() : lat.lat;
		}
		this._lat = parseFloat(lat);
		this._lng = parseFloat(lng);
	}
	LatLng.prototype.lat = function () { return this._lat; };
	LatLng.prototype.lng = function () { return this._lng; };
	LatLng.prototype.equals = function (o) {
		return !!o && Math.abs(this._lat - o.lat()) < 1e-9 && Math.abs(this._lng - o.lng()) < 1e-9;
	};
	LatLng.prototype.toString = function () { return '(' + this._lat + ', ' + this._lng + ')'; };
	LatLng.prototype.toJSON = function () { return { lat: this._lat, lng: this._lng }; };

	function toL(p) {
		if (p instanceof L.LatLng) {
			return p;
		}
		var ll = new LatLng(p);
		return L.latLng(ll._lat, ll._lng);
	}
	function fromL(ll) {
		return new LatLng(ll.lat, ll.lng);
	}
	function valid(ll) {
		return isFinite(ll.lat) && isFinite(ll.lng);
	}

	function LatLngBounds(sw, ne) {
		this._b = null;
		if (sw) { this.extend(sw); }
		if (ne) { this.extend(ne); }
	}
	LatLngBounds.prototype.extend = function (p) {
		var ll = toL(p);
		if (valid(ll)) {
			if (this._b) {
				this._b.extend(ll);
			} else {
				this._b = L.latLngBounds(ll, ll);
			}
		}
		return this;
	};
	LatLngBounds.prototype.union = function (o) {
		if (o && o._b) {
			this.extend(o._b.getSouthWest());
			this.extend(o._b.getNorthEast());
		}
		return this;
	};
	LatLngBounds.prototype.isEmpty = function () { return !this._b; };
	LatLngBounds.prototype.getNorthEast = function () {
		return this._b ? fromL(this._b.getNorthEast()) : new LatLng(-90, -180);
	};
	LatLngBounds.prototype.getSouthWest = function () {
		return this._b ? fromL(this._b.getSouthWest()) : new LatLng(90, 180);
	};
	LatLngBounds.prototype.getCenter = function () {
		return this._b ? fromL(this._b.getCenter()) : new LatLng(0, 0);
	};
	LatLngBounds.prototype.contains = function (p) {
		return !!this._b && this._b.contains(toL(p));
	};

	// A LatLngBounds, or a literal {east, north, south, west}, as Leaflet bounds.
	function toLBounds(b) {
		if (!b) {
			return null;
		}
		if (b instanceof LatLngBounds) {
			return b._b;
		}
		if ('north' in b) {
			return L.latLngBounds([b.south, b.west], [b.north, b.east]);
		}
		return null;
	}

	function Point(x, y) { this.x = x; this.y = y; }
	function Size(w, h) { this.width = w; this.height = h; }

	// --- map ----------------------------------------------------------------
	function GMap(div, opts) {
		opts = opts || {};
		var self = this;
		this._div = div;
		var m = this._m = L.map(div, { scrollWheelZoom: false, worldCopyJump: true });
		L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
			maxZoom: 19,
			attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>',
			// The site's own policy sends no Referer to other sites, and OpenStreetMap's
			// tile servers refuse requests without one.
			referrerPolicy: 'strict-origin-when-cross-origin'
		}).addTo(m);
		// Zoom with the wheel only after the map was clicked, so scrolling the page
		// doesn't zoom the map by accident.
		m.on('click', function () { m.scrollWheelZoom.enable(); });
		m.on('mouseout', function () { m.scrollWheelZoom.disable(); });
		m.on('click', function (e) { self.__fire('click', { latLng: fromL(e.latlng) }); });
		m.on('dblclick', function (e) { self.__fire('dblclick', { latLng: fromL(e.latlng) }); });
		m.on('zoomend', function () { self.__fire('zoom_changed'); });
		// Google fires these after the call that moved the map has returned.
		m.on('moveend', function () {
			setTimeout(function () {
				self.__fire('bounds_changed');
				self.__fire('idle');
			}, 0);
		});
		m.on('load', function () { div.style.backgroundImage = 'none'; });
		if (opts.center) {
			this.setCenter(opts.center, opts.zoom != null ? opts.zoom : 6);
		}
	}
	inherit(GMap);
	GMap.prototype._zoomOr = function (z) {
		if (z != null && isFinite(parseInt(z, 10))) {
			return parseInt(z, 10);
		}
		if (this._m._loaded) {
			return this._m.getZoom();
		}
		return this._pendingZoom != null ? this._pendingZoom : 6;
	};
	GMap.prototype.getDiv = function () { return this._div; };
	GMap.prototype.getContainer = GMap.prototype.getDiv;
	GMap.prototype.setOptions = function () {
		// The pages hide the zoom buttons while the mouse is outside the map; they stay
		// visible here, which is easier to find.
	};
	GMap.prototype.fitBounds = function (b) {
		this._m.invalidateSize(false);
		var lb = toLBounds(b);
		if (!lb || !lb.isValid()) {
			if (!this._m._loaded) {
				this._m.setView([52, 19], 5);
			}
			return;
		}
		this._m.fitBounds(lb, { padding: [20, 20], maxZoom: 13 });
	};
	GMap.prototype.panToBounds = function (b) {
		var lb = toLBounds(b);
		if (lb && this._m._loaded && !this._m.getBounds().contains(lb)) {
			this._m.panTo(lb.getCenter());
		}
	};
	GMap.prototype.setCenter = function (p, zoom) {
		var ll = toL(p);
		if (valid(ll)) {
			this._m.setView(ll, this._zoomOr(zoom));
		}
	};
	GMap.prototype.getCenter = function () {
		return this._m._loaded ? fromL(this._m.getCenter()) : new LatLng(0, 0);
	};
	GMap.prototype.panTo = function (p) {
		if (this._m._loaded) {
			this._m.panTo(toL(p));
		} else {
			this.setCenter(p);
		}
	};
	GMap.prototype.setZoom = function (z) {
		z = parseInt(z, 10);
		if (!isFinite(z)) {
			return;
		}
		if (this._m._loaded) {
			this._m.setZoom(z);
		} else {
			this._pendingZoom = z;
		}
	};
	GMap.prototype.getZoom = function () { return this._zoomOr(null); };
	GMap.prototype.getBounds = function () {
		if (!this._m._loaded) {
			return new LatLngBounds();
		}
		var lb = this._m.getBounds();
		return new LatLngBounds(lb.getSouthWest(), lb.getNorthEast());
	};
	GMap.prototype.setMapTypeId = function () {};

	// --- markers ------------------------------------------------------------
	var iconCache = {};
	var blank = L.divIcon({ className: '', html: '', iconSize: [1, 1] });
	function applyIcon(mk, icon) {
		var url = typeof icon === 'string' ? icon : (icon && icon.url);
		if (!url) {
			mk.setIcon(new L.Icon.Default());
			return;
		}
		// Google's small "ridefinder" dots are gone from its servers.
		var dot = /mm_20_(\w+)\.png/.exec(url);
		if (dot) {
			mk.setIcon(L.divIcon({ className: 'pgv-dot pgv-dot-' + dot[1], iconSize: [12, 12] }));
			return;
		}
		var anchor = icon && icon.anchor ? [icon.anchor.x, icon.anchor.y] : null;
		var key = url + '|' + anchor;
		if (iconCache[key]) {
			mk.setIcon(iconCache[key]);
			return;
		}
		mk.setIcon(blank);
		var img = new Image();
		img.onload = function () {
			var w = img.naturalWidth, h = img.naturalHeight;
			var a = anchor || [Math.round(w / 2), h];
			iconCache[key] = L.icon({
				iconUrl: url,
				iconSize: [w, h],
				iconAnchor: a,
				popupAnchor: [Math.round(w / 2) - a[0], -a[1] + 2]
			});
			mk.setIcon(iconCache[key]);
		};
		img.onerror = function () { mk.setIcon(new L.Icon.Default()); };
		img.src = url;
	}

	function Marker(o) {
		o = o || {};
		var self = this;
		this._map = null;
		this._mk = L.marker(toL(o.position || { lat: 0, lng: 0 }), {
			title: o.title ? String(o.title) : '',
			draggable: !!o.draggable,
			riseOnHover: true
		});
		applyIcon(this._mk, o.icon);
		this._mk.on('click', function () { self.__fire('click'); });
		this._mk.on('dragend', function () { self.__fire('dragend'); });
		if (o.map) {
			this.setMap(o.map);
		}
	}
	inherit(Marker);
	Marker.prototype.setMap = function (map) {
		if (this._map) {
			this._map._m.removeLayer(this._mk);
		}
		this._map = map || null;
		if (map) {
			this._mk.addTo(map._m);
		}
	};
	Marker.prototype.getMap = function () { return this._map; };
	Marker.prototype.getPosition = function () { return fromL(this._mk.getLatLng()); };
	Marker.prototype.setPosition = function (p) { this._mk.setLatLng(toL(p)); };
	Marker.prototype.setIcon = function (icon) { applyIcon(this._mk, icon); };
	Marker.prototype.setTitle = function (t) {
		this._mk.options.title = t;
		var el = this._mk.getElement();
		if (el) {
			el.title = t;
		}
	};
	Marker.prototype.setVisible = function (v) { this._mk.setOpacity(v ? 1 : 0); };

	// --- info windows -------------------------------------------------------
	function InfoWindow(o) {
		this._content = (o && o.content) || '';
		this._p = L.popup({ maxWidth: 340, minWidth: 120, autoPanPadding: [20, 20] });
	}
	inherit(InfoWindow);
	InfoWindow.prototype.setContent = function (c) {
		this._content = c;
		this._p.setContent(c);
	};
	InfoWindow.prototype.open = function (map, marker) {
		if (!map) {
			return;
		}
		this._p.setContent(this._content);
		if (marker && marker._mk) {
			this._p._source = marker._mk; // opens above the marker's icon
			this._p.setLatLng(marker._mk.getLatLng());
		}
		this._p.openOn(map._m);
	};
	InfoWindow.prototype.close = function () {
		if (this._p._map) {
			this._p._map.closePopup(this._p);
		}
	};
	InfoWindow.prototype.isOpen = function () { return !!this._p._map; };

	// The tabbed window from infobubble.js: one tab per event at the same place.
	function InfoBubble() {
		this._tabs = [];
		this._active = 0;
		this._iw = new InfoWindow({});
	}
	inherit(InfoBubble);
	InfoBubble.prototype.addTab = function (label, content) {
		this._tabs.push({ label: label, content: content });
	};
	InfoBubble.prototype._render = function () {
		var self = this, root = document.createElement('div');
		if (this._tabs.length > 1) {
			var bar = document.createElement('div');
			bar.className = 'pgv-tabs';
			this._tabs.forEach(function (t, i) {
				var a = document.createElement('a');
				a.href = '#';
				a.className = 'pgv-tab' + (i === self._active ? ' active' : '');
				a.innerHTML = t.label;
				a.onclick = function (e) {
					e.preventDefault();
					self.setTabActive(i + 1);
				};
				bar.appendChild(a);
			});
			root.appendChild(bar);
		}
		var body = document.createElement('div');
		body.innerHTML = this._tabs[this._active] ? this._tabs[this._active].content : '';
		root.appendChild(body);
		return root;
	};
	InfoBubble.prototype.open = function (map, marker) {
		this._iw._content = this._render();
		this._iw.open(map, marker);
	};
	InfoBubble.prototype.close = function () { this._iw.close(); };
	InfoBubble.prototype.isOpen = function () { return this._iw.isOpen(); };
	InfoBubble.prototype.setTabActive = function (n) {
		this._active = Math.max(0, Math.min(this._tabs.length - 1, n - 1));
		if (this.isOpen()) {
			this._iw.setContent(this._render());
		}
	};

	// --- lines --------------------------------------------------------------
	function Polyline(o) {
		o = o || {};
		this._map = null;
		this._l = L.polyline((o.path || []).map(function (p) { return toL(p); }), {
			color: o.strokeColor || '#3b4a8c',
			opacity: o.strokeOpacity != null ? o.strokeOpacity : 1,
			weight: o.strokeWeight || 3
		});
		if (o.map) {
			this.setMap(o.map);
		}
	}
	inherit(Polyline);
	Polyline.prototype.setMap = function (map) {
		if (this._map) {
			this._map._m.removeLayer(this._l);
		}
		this._map = map || null;
		if (map) {
			this._l.addTo(map._m);
		}
	};

	// --- place search (Nominatim) -------------------------------------------
	function Geocoder() {}
	Geocoder.prototype.geocode = function (req, cb) {
		var cr = req.componentRestrictions || {};
		var q = req.address || cr.administrativeArea || cr.locality || '';
		var lang = (document.documentElement.lang || 'pl').substr(0, 2);
		var url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=10&accept-language=' +
			encodeURIComponent(lang) + '&q=' + encodeURIComponent(q);
		fetch(url, { referrerPolicy: 'strict-origin-when-cross-origin' })
			.then(function (r) { return r.json(); })
			.then(function (list) {
				if (!list.length) {
					cb([], 'ZERO_RESULTS');
					return;
				}
				cb(list.map(function (x) {
					var bb = x.boundingbox;
					return {
						formatted_address: x.display_name,
						geometry: {
							location: new LatLng(x.lat, x.lon),
							viewport: new LatLngBounds(new LatLng(bb[0], bb[2]), new LatLng(bb[1], bb[3]))
						}
					};
				}), 'OK');
			}, function () { cb([], 'ERROR'); });
	};

	var event = {
		addListener: function (obj, name, fn) { return obj.addListener(name, fn); },
		addListenerOnce: function (obj, name, fn) {
			var h = obj.addListener(name, function (arg) {
				h.remove();
				fn.call(this, arg);
			});
			return h;
		},
		addDomListener: function (el, name, fn) {
			el.addEventListener(name, fn, false);
			return { remove: function () { el.removeEventListener(name, fn, false); } };
		},
		removeListener: function (h) {
			if (h && h.remove) {
				h.remove();
			}
		},
		trigger: function (obj, name, arg) {
			if (obj && obj.nodeType) {
				obj.dispatchEvent(new Event(name));
			} else if (obj && obj.__fire) {
				obj.__fire(name, arg);
			}
		}
	};

	window.google = window.google || {};
	window.google.maps = {
		Map: GMap,
		Marker: Marker,
		InfoWindow: InfoWindow,
		Polyline: Polyline,
		LatLng: LatLng,
		LatLngBounds: LatLngBounds,
		Point: Point,
		Size: Size,
		Geocoder: Geocoder,
		GeocoderStatus: { OK: 'OK', ZERO_RESULTS: 'ZERO_RESULTS', ERROR: 'ERROR' },
		MapTypeId: { ROADMAP: 'roadmap', SATELLITE: 'satellite', HYBRID: 'hybrid', TERRAIN: 'terrain' },
		event: event
	};
	window.InfoBubble = InfoBubble;
})();
