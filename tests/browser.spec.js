const { test, expect } = require('@playwright/test');
const { randomUUID } = require('node:crypto');
const { AxeBuilder } = require('@axe-core/playwright');

const button = (page, name) => page.getByRole('button', { name, exact: true });
const account = page => page.locator('summary[aria-label="アカウントメニュー"]').click();
const fill = (page, key, text) => page.locator('input[name="'+key+'"]').fill(text);
const save = page => button(page, '記録を保存').click();

test('デモはセッション単位で独立。GET削除、無効なCSRF、他人の記録を拒否', async ({page, browser}) => {
  await page.goto('/');
  for (const path of ['/var/journal.sqlite', '/app/account.php', '/docs/migration.md']) {
    expect((await page.request.get(path)).status()).toBe(404);
  }
  const link = await page.locator('.card-link').first().getAttribute('href');
  const id = new URL(link, page.url()).searchParams.get('id');
  const other = await browser.newContext({baseURL: new URL(page.url()).origin});
  const second = await other.newPage();
  await second.goto('/');
  const token = await second.locator('[name=csrf]').first().inputValue();
  for (const p of ['ride','form','photo']) {
    expect((await other.request.get('/?p='+p+'&id='+id)).status()).toBe(404);
  }
  for (const action of ['delete','favorite','save']) {
    const url = action==='save' ? '/?p=form' : '/?p=ride';
    const form = { action, id, csrf: token };
    expect((await other.request.post(url, {form})).status()).toBe(404);
  }
  expect((await page.request.post('/'+link, {form:{id,action:'delete'}})).status()).toBe(403);
  await page.goto(link+'&action=delete');
  await expect(page.locator('h1')).toContainText('伊豆');
  await other.close();
});

test('地図・写真・夜間の旅を追加、編集、削除', async ({page}) => {
  await page.route('https://tile.openstreetmap.org/**', route => route.fulfill({ path:'public/assets/art/fields.webp', contentType:'image/webp' }));
  await page.goto('/?p=form');
  await fill(page,'title','海と星');
  await fill(page,'departure','横浜');
  await fill(page,'destination','江ノ島');
  await fill(page,'distance','23.5');
  await fill(page,'start_time','23:55');
  await fill(page,'return_time','00:25');
  await page.locator('.rating label').nth(3).click();
  await page.locator('[name=note]').fill('<b>また来たい</b>');
  await page.locator('input[type=file]').setInputFiles('public/assets/art/cape.webp');
  await page.locator('.map-details summary').click();
  await button(page,'地図を表示').click();
  await button(page,'中心にピンを置く').click();
  await page.locator('.map').click({position:{x:200,y:120}});
  await button(page,'1つ戻す').click();
  await page.locator('.map').click({position:{x:180,y:100}});
  await expect(page.locator('.point')).toHaveCount(2);
  await save(page);
  await expect(page.locator('h1')).toHaveText('海と星');
  await expect(page.locator('dl')).toContainText('30分');
  await expect(page.locator('.stars .lit')).toHaveCount(4);
  await expect(page.locator('.detail')).toContainText('<b>また来たい</b>');
  await expect(page.locator('.pin-count')).toContainText('2地点');
  const photo = await page.locator('.landscape').getAttribute('src');
  expect((await page.request.get('/'+photo)).headers()['content-type']).toBe('image/webp');
  await page.getByText('編集',{exact:true}).click();
  await fill(page,'title','月と海');
  await save(page);
  await expect(page.locator('h1')).toHaveText('月と海');
  await button(page,'削除').click();
  await button(page,'キャンセル').click();
  await button(page,'削除').click();
  await button(page,'削除する').click();
  await expect(page).toHaveURL(/p=rides/);
  expect((await page.request.get('/'+photo)).status()).toBe(404);
});

test('お気に入りと複合検索、一覧切り替え、日付からの追加', async ({page}) => {
  await page.goto('/');
  await page.locator('.favorite button').first().click();
  await expect(page.locator('.favorite button').first()).toHaveAttribute('aria-pressed','true');
  await page.getByText('すべて見る').click();
  await fill(page,'q','亀石峠');
  await page.locator('[name=rating]').selectOption('5');
  await page.locator('[name=favorite]').check();
  await button(page,'検索').click();
  await expect(page.locator('.card')).toHaveCount(1);
  await page.getByLabel('リスト表示').click();
  await expect(page.locator('.compact .card')).toHaveCount(1);
  await page.getByText('クリア',{exact:true}).click();
  await expect(page.locator('.card')).toHaveCount(12);
  await page.getByText('次へ',{exact:true}).click();
  await expect(page.locator('.card')).toHaveCount(6);
  await page.getByText('カレンダー',{exact:true}).click();
  await expect(page.locator('.month')).toContainText('2026年5月');
  await page.getByLabel('前の月').click();
  await expect(page.locator('.month')).toContainText('2026年4月');
  await page.getByLabel('次の月').click();
  await page.locator('.days [aria-label^="1日 "]').click();
  await expect(page.locator('[name=date]')).toHaveValue('2026-05-01');
});

test('新規登録では自作分だけ引き継ぐ。プロフィール・ログアウト・再ログイン', async ({page}) => {
  const mail = randomUUID()+'@example.test';
  const pass = randomUUID();
  await page.goto('/?p=form');
  await fill(page,'departure','自宅');
  await fill(page,'destination','松本');
  await save(page);
  await account(page);
  await page.locator('.menu a[href*="signup"]').click();
  await fill(page,'email',mail);
  await fill(page,'password',pass);
  await fill(page,'nickname','テスト');
  await button(page,'新規登録').click();
  await expect(page.locator('.card')).toHaveCount(1);
  await account(page);
  await page.getByText('プロフィール').click();
  await fill(page,'bike_name','Cub');
  await button(page,'変更を保存').click();
  await expect(page.locator('[name=bike_name]')).toHaveValue('Cub');
  await account(page);
  await button(page,'ログアウト').click();
  await fill(page,'email',mail);
  await fill(page,'password',pass);
  await button(page,'ログイン').click();
  await expect(page.locator('.card h3')).toHaveText('松本への旅');
});

test('主要画面で横幅超過なし、WCAG自動検査', async ({page, browserName}) => {
  const found = [];
  for (const route of ['home','rides','plans','calendar','form','form&plan=1','stamps','signup','login','policy']) {
    await page.goto('/?p='+route);
    await page.evaluate(()=>document.fonts.ready);
    const overflow = await page.evaluate(()=>document.documentElement.scrollWidth - innerWidth);
    expect(overflow,route).toBeLessThanOrEqual(0);
    if (browserName === 'chromium') {
      const report = await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa']).analyze();
      for (const issue of report.violations) found.push([route,issue.id,issue.nodes[0].target,issue.nodes[0].failureSummary]);
    }
  }
  expect(found).toEqual([]);
});

test('絵はがきのPNGを端末に保存', async ({page}) => {
  await page.goto('/');
  await page.locator('.card-link').first().click();
  await button(page,'絵はがきを作る').click();
  await expect(page.locator('#postcard')).toBeVisible();
  const download = page.waitForEvent('download');
  await page.getByText('PNGを保存').click();
  const file = await download;
  expect(file.suggestedFilename()).toBe('touring-2026-05-18.png');
  const bytes = require('node:fs').readFileSync(await file.path());
  expect(bytes.readUInt32BE(16)).toBe(1500);
  expect(bytes.readUInt32BE(20)).toBe(1000);
});

test('同日の記録、未入力の距離、デモのリセット、画像の入力検証', async ({page}) => {
  await page.goto('/?p=form&date=2026-05-18');
  await fill(page,'departure','駅前');
  await fill(page,'destination','公園');
  const picture = page.locator('input[type=file]');
  await picture.setInputFiles({name:'broken.jpeg',mimeType:'image/jpeg',buffer:Buffer.from('no image')});
  await save(page);
  await expect(page.getByRole('alert')).toContainText('JPEG');
  await expect(page.locator('[name=departure]')).toHaveValue('駅前');
  await save(page);
  await expect(page.locator('dl')).toContainText('— km');
  await page.getByText('この月を振り返る').click();
  await page.locator('.days a[href*="2026-05-18"]').click();
  await expect(page.locator('.card')).toHaveCount(2);
  await account(page);
  await button(page,'デモをリセット').click();
  await button(page,'リセットする').click();
  await expect(page.locator('.counters')).toContainText('18 回');
});
