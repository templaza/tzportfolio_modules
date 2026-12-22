/* TZ Portfolio - Project Map module: draws the projects on a Leaflet map. */
(function (window, document) {
    'use strict';

    function el(tag, className, text) {
        var node = document.createElement(tag);

        node.className = className;

        if (text) {
            node.textContent = text;
        }

        return node;
    }

    function popup(place) {
        var card = el('a', 'tz-map__card'),
            body = el('span', 'tz-map__card-body'),
            image;

        card.href = place.link;

        if (place.image) {
            image = el('img', 'tz-map__card-image');
            image.src = place.image;
            image.alt = '';
            card.appendChild(image);
        }

        if (place.category) {
            body.appendChild(el('span', 'tz-map__card-category', place.category));
        }

        body.appendChild(el('strong', 'tz-map__card-title', place.title));

        if (place.address) {
            body.appendChild(el('span', 'tz-map__card-address', place.address));
        }

        card.appendChild(body);

        return card;
    }

    function start(root) {
        var config = JSON.parse(root.getAttribute('data-tz-map')),
            canvas = root.querySelector('.tz-map__canvas'),
            filter = root.querySelector('.tz-map__filter'),
            ask    = root.querySelector('.tz-map__ask'),
            chosen = 0,
            L      = window.L,
            map, layer, markers;

        function show() {
            var visible = markers.filter(function (marker) {
                return !chosen || marker.tzCats.indexOf(chosen) > -1;
            });

            map.closePopup();
            layer.clearLayers();
            visible.forEach(function (marker) {
                layer.addLayer(marker);
            });

            if (visible.length) {
                map.fitBounds(L.latLngBounds(visible.map(function (marker) {
                    return marker.getLatLng();
                })), {padding: [48, 48], maxZoom: config.maxZoom, animate: !window.matchMedia('(prefers-reduced-motion: reduce)').matches});
            }
        }

        function draw() {
            map = L.map(canvas, {scrollWheelZoom: config.wheel, zoomControl: true, minZoom: 1}).setView([20, 0], 2);
            map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
            L.tileLayer(config.url, {attribution: config.credit, maxZoom: 19}).addTo(map);

            layer = config.cluster && L.markerClusterGroup ? L.markerClusterGroup({
                showCoverageOnHover: false,
                maxClusterRadius: 48,
                iconCreateFunction: function (cluster) {
                    var icon = el('span', 'tz-map__cluster', String(cluster.getChildCount()));

                    return L.divIcon({html: icon, className: '', iconSize: [44, 44]});
                }
            }) : L.layerGroup();

            markers = config.places.map(function (place) {
                var marker = L.marker([place.lat, place.lng], {
                    title: place.title,
                    alt: place.title,
                    icon: L.divIcon({
                        html: '<svg viewBox="0 0 32 42" width="32" height="42" aria-hidden="true"><path d="M16 1C7.7 1 1 7.6 1 15.8 1 26.6 16 41 16 41s15-14.4 15-25.2C31 7.6 24.3 1 16 1z"/><circle cx="16" cy="16" r="5.5"/></svg>',
                        className: 'tz-map__pin',
                        iconSize: [32, 42],
                        iconAnchor: [16, 41],
                        popupAnchor: [0, -38]
                    })
                });

                marker.tzCats = place.cats;
                marker.bindPopup(function () {
                    return popup(place);
                }, {minWidth: 240, maxWidth: 240, className: 'tz-map__popup', autoPanPaddingTopLeft: [52, 12]});
                // A screen reader hears the name of the project, not "generic"
                marker.on('add', function () {
                    var icon = marker.getElement();

                    if (icon) {
                        icon.setAttribute('role', 'button');
                        icon.setAttribute('aria-label', place.title);
                    }
                });

                return marker;
            });

            layer.addTo(map);
            show();

            // The map may start in a closed tab or a hidden column
            if (window.ResizeObserver) {
                var width = canvas.offsetWidth;

                new ResizeObserver(function () {
                    map.invalidateSize();

                    if (!width && canvas.offsetWidth) {
                        show();
                    }
                    width = canvas.offsetWidth;
                }).observe(canvas);
            }
        }

        if (filter) {
            filter.hidden = false;
            filter.addEventListener('click', function (event) {
                var button = event.target.closest('button');

                if (!button) {
                    return;
                }

                chosen = Number(button.getAttribute('data-cat'));
                filter.querySelectorAll('button').forEach(function (other) {
                    other.setAttribute('aria-pressed', String(other === button));
                });
                root.querySelectorAll('.tz-map__list li').forEach(function (item) {
                    item.hidden = !!chosen && item.getAttribute('data-cats').split(' ').indexOf(String(chosen)) < 0;
                });

                if (map) {
                    show();
                }
            });
        }

        if (ask) {
            ask.hidden = false;
            ask.querySelector('button').addEventListener('click', function () {
                ask.remove();
                draw();
                canvas.focus();
            });
        } else if (window.IntersectionObserver) {
            // The tiles are loaded when the map comes near the screen
            var observer = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) {
                    observer.disconnect();
                    draw();
                }
            }, {rootMargin: '300px'});

            observer.observe(canvas);
        } else {
            draw();
        }
    }

    function init() {
        document.querySelectorAll('[data-tz-map]').forEach(start);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
