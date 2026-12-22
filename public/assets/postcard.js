// Compose locally from the visible record. Do not send photos or location data to a sharing service.
export async function postcard(dialog, article) {
  const canvas = dialog.querySelector('canvas');
  const ctx = canvas.getContext('2d');
  const image = article.querySelector('.landscape');
  const face = '"Hiragino Sans","Yu Gothic",sans-serif';
  await Promise.all([image.decode(), document.fonts.load('italic 800 46px Brand'), document.fonts.load('700 38px Barlow')]);
  const green = '#103f35';
  ctx.fillStyle = '#fff7e5';
  ctx.fillRect(0, 0, 1500, 1000);

  const scale = Math.max(1420 / image.naturalWidth, 650 / image.naturalHeight);
  const w = 1420 / scale;
  const h = 650 / scale;
  ctx.drawImage(image, (image.naturalWidth-w)/2, (image.naturalHeight-h)/2, w, h, 40, 40, 1420, 650);

  ctx.fillStyle = green;
  ctx.font = '700 34px Barlow';
  ctx.fillText(article.querySelector('time').textContent, 64, 758);
  ctx.font = '700 62px ' + face;
  const fullTitle = article.querySelector('h1').textContent;
  let title = Array.from(fullTitle);
  while (ctx.measureText(title.join('')).width > 1040) title.pop();
  ctx.fillText(title.join('') + (title.join('') === fullTitle ? '' : '…'), 60, 848);

  ctx.font = '700 38px Barlow,' + face;
  const [distance, duration] = Array.from(article.querySelectorAll('dd'), el => el.textContent);
  ctx.fillText(distance + '     /     ' + duration, 64, 937);
  ctx.fillStyle = '#d58720';
  const rating = article.querySelectorAll('.stars .lit').length;
  ctx.fillText('★'.repeat(rating), 863, 937);

  ctx.save();
  ctx.translate(1292, 807);
  ctx.rotate(-0.16);
  ctx.fillStyle = '#fff7e5';
  ctx.strokeStyle = green;
  ctx.lineWidth = 6;
  ctx.beginPath();
  ctx.arc(0, 0, 147, 0, Math.PI*2);
  ctx.fill();
  ctx.stroke();
  ctx.setLineDash([5, 7]);
  ctx.lineWidth = 3;
  ctx.beginPath();
  ctx.arc(0, 0, 133, 0, Math.PI*2);
  ctx.stroke();
  ctx.setLineDash([]);
  ctx.fillStyle = '#e0823b';
  ctx.beginPath();
  ctx.arc(-47, -68, 17, 0, Math.PI*2);
  ctx.fill();
  ctx.fillStyle = green;
  ctx.beginPath();
  ctx.moveTo(-78,-34);
  ctx.lineTo(-28,-78);
  ctx.lineTo(-12,-61);
  ctx.lineTo(18,-98);
  ctx.lineTo(78,-34);
  ctx.fill();
  ctx.textAlign = 'center';
  ctx.font = 'italic 800 48px Brand';
  ctx.fillText('Touring', 0, 15);
  ctx.fillText('Record', 0, 60);
  ctx.font = '700 28px ' + face;
  ctx.fillText('★  ★  ★', 0, 104);
  ctx.restore();

  const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
  if (!blob) throw new Error('PNG');
  const url = URL.createObjectURL(blob);
  dialog.querySelector('a').href = url;
  dialog.addEventListener('close', () => URL.revokeObjectURL(url), {once:true});
  dialog.showModal();
}
