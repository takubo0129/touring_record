const panel = document.querySelector('.map-panel');
if (panel) {
  const points = JSON.parse(panel.dataset.points);
  const editing = panel.dataset.edit === '1';
  const statusLine = panel.querySelector('.pin-count');
  const invite = panel.querySelector('.map-invite');
  const undo = panel.querySelector('.undo');
  if (points.length) statusLine.textContent = points.length + '地点を記録';

  panel.querySelector('.open-map').addEventListener('click', () => {
    invite.hidden = true;
    panel.querySelector('.map-controls').hidden = false;
    const map = L.map(panel.querySelector('.map'), { scrollWheelZoom: false }).setView([35.35, 139.3], 9);
    const line = L.polyline(points, { color: '#155c43', weight: 4 }).addTo(map);
    const pins = L.layerGroup().addTo(map);
    const tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    });
    tiles.on('tileerror', () => {
      statusLine.textContent = '地図の一部を読み込めませんでした。ネットワークをご確認ください。';
    });
    tiles.addTo(map);
    if (points.length) map.fitBounds(line.getBounds(), { padding: [30,30], maxZoom: 14 });

    function redraw() {
      pins.clearLayers();
      line.setLatLngs(points);
      points.forEach((point, index) => {
        L.marker(point, {
          icon: L.divIcon({className:'point', html: String(index+1), iconSize: [26,26]}),
          title: '地点 ' + (index+1),
        }).addTo(pins);
      });
      statusLine.textContent = points.length + '地点を記録';
      if (editing) undo.disabled = !points.length;
    }

    function change(point) {
      if (!point) {
        points.pop();
      } else if (points.length >= 25) {
        statusLine.textContent = 'ピンは25地点までです。';
        return;
      } else {
        points.push([point.lat, point.wrap().lng]);
      }
      const field = panel.querySelector('input[name="points"]');
      field.value = JSON.stringify(points);
      field.dispatchEvent(new Event('input', { bubbles: true }));
      redraw();
    }

    redraw();
    if (editing) {
      map.on('click', event => change(event.latlng));
      panel.querySelector('.pin').addEventListener('click', () => change(map.getCenter()));
      undo.addEventListener('click', () => change(null));
    }
    new ResizeObserver(() => map.invalidateSize()).observe(panel);
  }, {once: true});
}
