const menu = document.querySelector('.account');
const toast = document.querySelector('.toast');
let timeout;

function announce(message) {
  clearTimeout(timeout);
  toast.hidden = false;
  toast.textContent = message;
  timeout = setTimeout(() => { toast.hidden = true; }, 4400);
}

if (!toast.hidden) announce(toast.textContent);

document.addEventListener('click', event => {
  if (!menu.contains(event.target)) menu.open = false;
  const button = event.target.closest('[data-dialog]');
  if (button) document.getElementById(button.dataset.dialog).showModal();
  if (event.target.closest('[data-close]')) event.target.closest('dialog').close();
});

document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && menu.open && !document.querySelector('dialog[open]')) {
    menu.open = false;
    menu.querySelector('summary').focus();
  }
});

for (const form of document.querySelectorAll('.favorite')) {
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('button');
    const data = new FormData(form);
    data.set('action', 'favorite');
    button.disabled = true;
    try {
      const response = await fetch(location.href, {
        method: 'POST', body: data, headers: { Accept: 'application/json' },
      });
      if (!response.ok) throw new Error();
      const result = await response.json();
      button.setAttribute('aria-pressed', String(result.favorite));
      if (!result.favorite && new URLSearchParams(location.search).get('favorite') === '1') {
        location.reload();
      } else {
        announce(result.favorite ? 'お気に入りに追加しました' : 'お気に入りから外しました');
      }
    } catch {
      announce('保存できませんでした。画面を更新して再度お試しください。');
    } finally {
      button.disabled = false;
    }
  });
}

document.querySelector('.print')?.addEventListener('click', () => window.print());

const editor = document.querySelector('[data-editor]');
if (editor) {
  let dirty = false;
  editor.addEventListener('input', () => { dirty = true; });
  editor.addEventListener('submit', () => { dirty = false; });
  window.addEventListener('beforeunload', event => {
    if (dirty) {
      event.preventDefault();
      event.returnValue = true;
    }
  });
  const upload = editor.elements.photo;
  upload?.addEventListener('change', () => {
    upload.setCustomValidity(upload.files[0]?.size > 2097152 ? '写真は2 MB以内で選んでください。' : '');
    upload.reportValidity();
  });
}

document.querySelector('[data-postcard]')?.addEventListener('click', async event => {
  const button = event.currentTarget;
  button.disabled = true;
  try {
    const { postcard } = await import('./postcard.js');
    await postcard(document.querySelector('#postcard'), document.querySelector('.detail'));
  } catch {
    announce('表紙を読み込めませんでした。時間をおいてもう一度お試しください。');
  } finally {
    button.disabled = false;
  }
});
