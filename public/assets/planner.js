import { initRoads, searchPlace } from './google.js';

const form = document.querySelector('.planner');
const roads = document.querySelector('.roads');
const changed = roads ? initRoads(roads) : () => {};
if (form) initEditor(form);

function initEditor(form) {
  const root = form.querySelector('.waypoints');
  const vias = root.querySelector('[data-vias]');
  const add = root.querySelector('.add-via');
  const preview = form.querySelector('[data-preview]');
  const rows = () => [...root.querySelectorAll('.stop-row')];
  const name = row => row.querySelector('input[type=text]');
  const place = row => row.querySelector('input[type=hidden]');
  const read = row => ({name:name(row).value.trim(), placeId:place(row).value});
  const write = (row, item) => {
    name(row).value = item.name;
    place(row).value = item.placeId;
    row.querySelector('.unbind').hidden = !item.placeId;
  };

  function refresh() {
    const ordered = rows();
    const stops = ordered.map(read);
    const avoid = [...root.querySelectorAll('[name="avoid[]"]:checked')];
    preview.replaceChildren(...stops.map((item,i) => {
      const li = document.createElement('li');
      const dot = document.createElement('span');
      dot.className = 'dot';
      dot.textContent = i===0 ? 'S' : i===stops.length-1 ? 'G' : i;
      const text = document.createElement('span');
      text.textContent = item.name || ordered[i].querySelector('.stop-label').textContent + 'を入力';
      if (!item.name) text.className = 'muted';
      li.append(dot, text);
      return li;
    }));
    form.querySelector('[data-total]').textContent = stops.length + '地点';
    form.querySelector('[data-avoid]').textContent = avoid.length
      ? avoid.map(field => field.parentElement.textContent.trim()).join('・')+'を回避' : '回避指定なし';
    changed({stops, avoid:avoid.map(field => field.value)});
  }

  function numberRows() {
    [...vias.children].forEach((row,i) => {
      const label = '経由地 ' + (i+1);
      row.querySelector('.stop-label').textContent = label;
      row.querySelectorAll('[data-move]').forEach(button => {
        button.setAttribute('aria-label', label + ' ' + button.title);
        button.disabled = (button.dataset.move === 'up' && i === 0)
          || (button.dataset.move === 'down' && i === vias.childElementCount-1);
      });
      row.querySelector('.lookup')?.setAttribute('aria-label', label + 'の施設を検索');
    });
    add.disabled = vias.childElementCount >= 25;
    root.querySelector('[data-count]').textContent = vias.childElementCount + ' / 25';
  }

  function update(message) {
    numberRows();
    root.querySelector('[data-moved]').textContent = message;
    root.dispatchEvent(new Event('input', {bubbles:true}));
  }

  root.addEventListener('input', event => {
    if (event.target.matches('input[type=text]')) {
      const row = event.target.closest('.stop-row');
      place(row).value = '';
      row.querySelector('.unbind').hidden = true;
    }
    refresh();
  });

  add.addEventListener('click', () => {
    vias.append(document.querySelector('#via-template').content.cloneNode(true));
    update('経由地を追加しました');
    name(vias.lastElementChild).focus();
  });
  root.querySelector('[data-reverse]').addEventListener('click', () => {
    const items = rows().map(read).reverse();
    rows().forEach((row,i) => write(row, items[i]));
    update('出発地から目的地まで逆順にしました');
  });

  root.addEventListener('click', event => {
    const button = event.target.closest('button');
    const row = button?.closest('.stop-row');
    if (!row) return;
    if (button.matches('.lookup')) {
      if (!name(row).reportValidity() || !read(row).name) return name(row).focus();
      searchPlace(roads.dataset.key, read(row).name, placeId => {
        write(row, {name:read(row).name,placeId});
        update('施設を指定しました');
      });
    } else if (button.matches('.unbind')) {
      write(row, {name:read(row).name,placeId:''});
      update('施設指定を解除しました');
      name(row).focus();
    } else if (button.dataset.move === 'remove') {
      const neighbor = row.nextElementSibling || row.previousElementSibling;
      row.remove();
      update('経由地を削除しました');
      (neighbor ? name(neighbor) : add).focus();
    } else if (button.dataset.move) {
      if (button.dataset.move === 'up') vias.insertBefore(row,row.previousElementSibling);
      else vias.insertBefore(row.nextElementSibling,row);
      update('経由地を移動しました');
      (button.disabled ? name(row) : button).focus();
    }
  });

  draggable(vias, () => update('経由地の順番を変更しました'));
  form.querySelectorAll('[name=cover]').forEach(input => input.addEventListener('change', () => {
    form.querySelector('.preview-art').src = input.parentElement.querySelector('img').src;
  }));
  numberRows();
  refresh();
}

// Use pointer capture on the fixed list so reordering a row does not lose a touch drag.
function draggable(list, finish) {
  let drag;
  function move(y) {
    const {row,offset} = drag;
    const siblings = [...list.children].filter(sibling => sibling !== row);
    const before = siblings.find(sibling => {
      const rect = sibling.getBoundingClientRect();
      return y < rect.top + rect.height/2;
    });
    if (row.nextElementSibling !== (before || null)) list.insertBefore(row, before || null);
    row.style.transform = '';
    const delta = y - row.getBoundingClientRect().top - offset;
    row.style.transform = 'translateY(' + delta + 'px)';
  }
  function scroll() {
    if (!drag) return;
    const speed = drag.y < 65 ? -10 : drag.y > window.innerHeight-100 ? 10 : 0;
    if (speed) {
      window.scrollBy(0,speed);
      move(drag.y);
    }
    drag.frame = requestAnimationFrame(scroll);
  }
  list.addEventListener('pointerdown', event => {
    if (!event.target.closest('.grip') || event.button !== 0 || drag) return;
    event.preventDefault();
    const row = event.target.closest('.stop-row');
    drag = {row, y:event.clientY, offset:event.clientY-row.getBoundingClientRect().top,
      next:row.nextElementSibling, id:event.pointerId};
    list.setPointerCapture(event.pointerId);
    row.classList.add('dragging');
    scroll();
  });
  list.addEventListener('pointermove', event => {
    if (!drag || event.pointerId !== drag.id) return;
    drag.y = event.clientY;
    move(event.clientY);
  });
  function end(event) {
    if (!drag || drag.id !== event.pointerId) return;
    cancelAnimationFrame(drag.frame);
    const {row,next} = drag;
    drag = null;
    row.classList.remove('dragging');
    row.style.transform = '';
    if (event.type !== 'pointerup') list.insertBefore(row,next);
    if (row.nextElementSibling !== next) finish();
  }
  for (const type of ['pointerup','pointercancel','lostpointercapture']) list.addEventListener(type,end);
}
