// The browser key is intentionally public. Restrict it by referrer and API in Google Cloud.
let loader;
function loadGoogle(key) {
  if (loader) return loader;
  loader = new Promise((resolve,reject) => {
    const script = document.createElement('script');
    const timeout = setTimeout(reject, 15000);
    window.touringMapsReady = () => {
      clearTimeout(timeout);
      resolve(window.google.maps);
    };
    window.gm_authFailure = () => {
      reject();
      window.dispatchEvent(new Event('maps-unavailable'));
    };
    script.onerror = reject;
    script.src = 'https://maps.googleapis.com/maps/api/js?' + new URLSearchParams({
      key, v:'weekly', loading:'async', language:'ja', region:'JP', callback:'touringMapsReady',
    });
    document.head.append(script);
  }).catch(error => {
    loader = null;
    throw error;
  });
  return loader;
}

export async function searchPlace(key, label, choose) {
  const dialog = document.querySelector('#place-search');
  const target = dialog.querySelector('[data-widget]');
  dialog.onclose = () => target.replaceChildren();
  target.textContent = '候補検索を準備中…';
  dialog.showModal();
  try {
    const google = await loadGoogle(key);
    const {PlaceAutocompleteElement} = await google.importLibrary('places');
    if (!dialog.open) return;
    const widget = new PlaceAutocompleteElement();
    widget.placeholder = label + ' を検索';
    widget.addEventListener('gmp-select', event => {
      const id = event.placePrediction.placeId;
      if (id) {
        choose(id);
        dialog.close();
      }
    });
    widget.addEventListener('gmp-error', () => { target.textContent = '候補を取得できません。手入力で続けられます。'; });
    target.replaceChildren(widget);
    widget.focus();
  } catch {
    target.textContent = '候補を取得できません。手入力で続けられます。';
  }
}

function requestFor(route, Place) {
  const locations = route.stops.map(stop => stop.placeId ? new Place({id:stop.placeId}) : stop.name);
  return {
    origin:locations[0], destination:locations.at(-1),
    intermediates:locations.slice(1,-1).map(location => ({location})),
    travelMode:'DRIVING', optimizeWaypointOrder:false,
    routeModifiers:{
      avoidHighways:route.avoid.includes('highways'),
      avoidTolls:route.avoid.includes('tolls'),
      avoidFerries:route.avoid.includes('ferries'),
    },
    fields:['path','distanceMeters','durationMillis','warnings'],
  };
}

export function initRoads(panel) {
  const button = panel.querySelector('[data-calculate]');
  const canvas = panel.querySelector('.road-map');
  const status = panel.querySelector('.estimate');
  const warnings = panel.querySelector('.warnings');
  let route = JSON.parse(panel.dataset.route || 'null');
  let map, timer, active = false, revision = 0, lines = [];

  function clear() {
    lines.forEach(line => line.setMap(null));
    lines = [];
    warnings.textContent = '';
    status.textContent = '';
  }

  function unavailable() {
    revision++;
    clearTimeout(timer);
    clear();
    active = false;
    button.hidden = false;
    canvas.hidden = true;
    status.textContent = '経路を取得できません。地点を確認して再試行するか、保存したコースをGoogle マップで開いてください。';
  }

  async function calculate(version) {
    try {
      const maps = await loadGoogle(panel.dataset.key);
      const [{Map}, {Route}] = await Promise.all([maps.importLibrary('maps'), maps.importLibrary('routes')]);
      if (version !== revision) return;
      const places = route.stops.some(stop => stop.placeId) ? await maps.importLibrary('places') : {};
      if (version !== revision) return;
      const {routes} = await Route.computeRoutes(requestFor(route, places.Place));
      if (version !== revision) return;
      const result = routes?.[0];
      if (!result?.path?.length || !Number.isFinite(result.durationMillis) || !Number.isFinite(result.distanceMeters)) {
        unavailable();
        return;
      }
      canvas.hidden = false;
      map ??= new Map(canvas, {center:result.path[0], zoom:9, mapTypeControl:false, streetViewControl:false});
      const bounds = new maps.LatLngBounds();
      result.path.forEach(point => bounds.extend(point));
      map.fitBounds(bounds, 30);
      lines = result.createPolylines();
      lines.forEach(line => line.setMap(map));
      const minutes = Math.round(result.durationMillis / 60000);
      const duration = (minutes >= 60 ? Math.floor(minutes/60)+'時間' : '') + minutes%60+'分';
      status.textContent = '予想走行距離 ' + (result.distanceMeters/1000).toFixed(1) + ' km　約' + duration;
      warnings.textContent = (result.warnings || []).join(' ');
    } catch {
      if (version === revision) unavailable();
    }
  }

  function schedule(delay) {
    clearTimeout(timer);
    clear();
    const version = ++revision;
    if (!route || route.stops.some(stop => !stop.name || stop.name.includes('|'))) {
      status.textContent = 'すべての地点を入力してください。';
      return;
    }
    status.textContent = '道路ルートを計算中…';
    timer = setTimeout(() => calculate(version), delay);
  }

  window.addEventListener('maps-unavailable', unavailable);
  button.addEventListener('click', () => {
    button.hidden = true;
    active = true;
    schedule(0);
  });
  return next => {
    route = next;
    if (active) schedule(700);
  };
}
