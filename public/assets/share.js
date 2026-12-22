const publisher = document.querySelector('.publish');
if (publisher) {
  const preview = publisher.querySelector('[data-selection]');
  const confirm = publisher.elements.confirm;
  const selected = () => [...publisher.querySelectorAll('[name="include[]"]:checked')];
  publisher.addEventListener('change', event => {
    if (event.target === confirm) return;
    confirm.checked = false;
    const names = selected().map(input => input.closest('label').querySelector('b').textContent);
    preview.textContent = names.join(' → ') || '地点は選択されていません';
  });
  publisher.addEventListener('submit', event => {
    const first = publisher.querySelector('[name="include[]"]');
    if (selected().length >= 2) return;
    event.preventDefault();
    first.setCustomValidity('2か所以上選択してください');
    first.reportValidity();
    first.setCustomValidity('');
  });
}

const link = document.querySelector('[data-share-link]');
if (link) {
  const url = link.href;
  const title = 'Touring Record でツーリングコースを見てみよう';
  const input = document.querySelector('.share-row input');
  input.value = url;
  document.querySelector('[data-local]').hidden = !['localhost','127.0.0.1','[::1]'].includes(location.hostname);
  document.querySelector('[data-line]').href = 'https://social-plugins.line.me/lineit/share?url=' + encodeURIComponent(url);
  document.querySelector('[data-x]').href = 'https://x.com/intent/tweet?' + new URLSearchParams({text:title, url});
  const native = document.querySelector('[data-native]');
  native.hidden = !navigator.share;
  native.addEventListener('click', async () => {
    try {
      await navigator.share({title,url});
    } catch (error) {
      if (error.name !== 'AbortError') showMessage('共有できませんでした。URLをコピーしてください。');
    }
  });
  document.querySelector('[data-copy]').addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(url);
      showMessage('URLをコピーしました');
    } catch {
      input.focus();
      input.select();
      showMessage('選択したURLをコピーしてください');
    }
  });
}
function showMessage(text) {
  const status = document.querySelector('.toast');
  status.textContent = text;
  status.hidden = false;
  setTimeout(() => { status.hidden = true; }, 3000);
}
