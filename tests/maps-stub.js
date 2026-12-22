// Served only by Playwright network interception. No real network calls or credentials.
window.requests = [];
class TestWidget extends HTMLElement {
  connectedCallback() {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = '候補を選ぶ';
    button.onclick = () => {
      const event = new Event('gmp-select');
      event.placePrediction = {placeId:'place_A'};
      this.dispatchEvent(event);
    };
    this.append(button);
  }
}
customElements.define('test-place', TestWidget);
window.google = {maps:{
  importLibrary: async name => ({
    places:{PlaceAutocompleteElement:TestWidget, Place:class { constructor({id}) { this.id=id; } }},
    routes:{Route:{computeRoutes:async request => {
      window.requests.push(request);
      if (request.origin==='失敗例') throw new Error('route unavailable');
      return {routes:[{
        path:[{lat:35,lng:139},{lat:36,lng:140}],
        durationMillis:3900000, distanceMeters:52300, warnings:['テスト注意事項'],
        createPolylines:()=>[{ setMap(map) { window.hasLine=Boolean(map); } }],
      }]};
    }}},
    maps:{Map:class { fitBounds() {} }},
  }[name]),
  LatLngBounds:class { extend() {} },
}};
window.touringMapsReady();
