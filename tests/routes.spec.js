const { test, expect } = require('@playwright/test');
const { AxeBuilder } = require('@axe-core/playwright');

const input = (page,name) => page.locator('[name="'+name+'"]');
const click = (page,text) => page.getByText(text, {exact:true}).click();
const via = page => input(page,'via[]');
const names = page => page.locator('.route-panel .timeline li span:last-child');
const addStop = async (page, text) => {
  await page.locator('.add-via').click();
  await via(page).last().fill(text);
};

async function plan(page, count=2) {
  await page.goto('/?p=form&plan=1');
  await input(page,'title').fill('非公開タイトル');
  await input(page,'note').fill('秘密のメモ');
  await input(page,'departure').fill('自宅');
  await input(page,'destination').fill('職場');
  for (const stop of ['集合駅','海の公園','展望台','灯台'].slice(0,count)) await addStop(page,stop);
  await input(page,'avoid[]').nth(1).check();
  await click(page,'コースを保存');
  await expect(page.locator('h1')).toHaveText('非公開タイトル');
}

test('コース作成・ドラッグ・順番変更・削除・保存後の地図URLと再走行', async ({page}) => {
  await plan(page,4);
  await expect(page.locator('.leg')).toHaveCount(2);
  await click(page,'編集');
  const grip = page.locator('.grip').first();
  await grip.evaluate(el=>el.scrollIntoView({block:'center'}));
  const start = await grip.boundingBox();
  const target = await page.locator('.grip').nth(1).boundingBox();
  await page.mouse.move(start.x+12,start.y+20);
  await page.mouse.down();
  await page.mouse.move(target.x+12,target.y+31,{steps:8});
  await page.mouse.up();
  await expect(via(page).first()).toHaveValue('海の公園');
  await page.getByLabel('経由地 3 削除').click();
  await page.getByLabel('経由地 2 下へ').click();
  await click(page,'逆順にする');
  await input(page,'destination').fill('新しい終点');
  await input(page,'avoid[]').first().check();
  await click(page,'コースを保存');
  await page.reload();
  await expect(names(page)).toHaveText(['職場','集合駅','灯台','海の公園','新しい終点']);
  const targetURL = new URL(await page.locator('.route-panel .map-links a').first().getAttribute('href'));
  expect(targetURL.host).toBe('www.google.com');
  expect(targetURL.searchParams.get('waypoints')).toBe('集合駅|灯台|海の公園');
  expect(targetURL.searchParams.get('avoid')).toBe('highways,tolls');
  expect(targetURL.searchParams.get('destination')).toBe('新しい終点');
  await click(page,'このコースで記録');
  await expect(via(page).nth(1)).toHaveValue('灯台');
  await expect(input(page,'note')).toHaveValue('');
  await input(page,'distance').fill('120.1');
  await click(page,'記録を保存');
  await expect(page.locator('dl')).toContainText('120.1 km');
  await page.goto('/');
  await expect(page.locator('.counters')).toContainText('19 回');
  await page.goto('/?p=plans&q=灯台');
  await expect(page.locator('.card')).toHaveCount(1);
});

async function publish(page) {
  await click(page,'コースを共有');
  await expect(page.locator('[name="include[]"]:checked')).toHaveCount(0);
  await input(page,'include[]').nth(1).check();
  await input(page,'include[]').nth(2).check();
  await input(page,'confirm').check();
  await click(page,'共有リンクを作成');
  const field = page.getByLabel('共有URL');
  await expect(field).toHaveValue(/key=[0-9a-f]{64}/);
  return field.inputValue();
}

test('匿名閲覧・SNS・非公開項目の除外・他人の操作拒否・共有停止と再発行', async ({page, browser}) => {
  await page.addInitScript(() => {
    Object.defineProperty(navigator,'share',{value: async payload=>{window.nativePayload=payload;}});
    Object.defineProperty(navigator,'clipboard',{value:{writeText:async url=>{window.copiedUrl=url;}}});
  });
  await plan(page);
  const id = new URL(page.url()).searchParams.get('id');
  const url = await publish(page);
  const ownerPage = page.url();
  for (const selector of ['[data-line]','[data-x]']) {
    const intent = new URL(await page.locator(selector).getAttribute('href'));
    expect(intent.searchParams.get('url')).toBe(url);
  }
  await click(page,'URLをコピー');
  await click(page,'その他のアプリ');
  expect(await page.evaluate(()=>[window.copiedUrl,window.nativePayload.url])).toEqual([url,url]);

  const other = await browser.newContext({baseURL:new URL(page.url()).origin});
  const visitor = await other.newPage();
  const response = await visitor.goto(url);
  expect(response.headers()['x-robots-tag']).toContain('noindex');
  expect(response.headers()['referrer-policy']).toBe('no-referrer');
  expect(response.headers()['cache-control']).toContain('no-store');
  expect(await response.text()).not.toMatch(/秘密のメモ|非公開タイトル|自宅|職場|csrf|user_id|photo|nickname/);
  await expect(visitor.locator('.timeline')).toContainText('集合駅');
  await expect(visitor.locator('.map-links a')).toHaveAttribute('href',/www.google.com/);
  expect((await other.request.get(ownerPage)).status()).toBe(404);
  await visitor.goto('/');
  const csrf = await visitor.locator('[name=csrf]').first().inputValue();
  for (const action of ['publish','revoke']) {
    expect((await other.request.post(ownerPage,{form:{action,csrf,id}})).status()).toBe(404);
  }
  expect((await page.request.post(ownerPage,{form:{action:'revoke',id}})).status()).toBe(403);
  await click(page,'共有リンクを無効にする');
  await expect(page.locator('.publish')).toBeVisible();
  expect((await other.request.get(url)).status()).toBe(404);
  await click(page,'詳細に戻る');
  const second = await publish(page);
  expect(second).not.toBe(url);
  await click(page,'詳細に戻る');
  await click(page,'編集');
  await via(page).first().fill('変更した集合場所');
  await click(page,'コースを保存');
  await expect(page.locator('h1')).toHaveText('非公開タイトル');
  expect((await other.request.get(second)).status()).toBe(404);
  await other.close();
});

test('施設候補・道路計算・再計算・回避条件・取得失敗時の代替導線', async ({page}) => {
  await page.route('https://maps.googleapis.com/**', route => route.fulfill({
    contentType:'text/javascript',path:'tests/maps-stub.js',
  }));
  await page.goto('http://127.0.0.1:8875/?p=form&plan=1');
  await input(page,'departure').fill('出発駅');
  await input(page,'destination').fill('目的地');
  await addStop(page,'峠');
  await page.getByLabel('経由地 1の施設を検索').click();
  await click(page,'候補を選ぶ');
  await expect(input(page,'via_id[]')).toHaveValue('place_A');
  await click(page,'道路ルートを表示');
  await expect(page.locator('.estimate')).toContainText('52.3 km');
  await expect(page.locator('.estimate')).toContainText('1時間5分');
  await expect(page.locator('.warnings')).toContainText('テスト注意事項');
  await input(page,'avoid[]').last().check();
  await input(page,'destination').fill('終点');
  await addStop(page,'途中駅');
  await page.getByLabel('経由地 2 上へ').click();
  await expect.poll(()=>page.evaluate(()=>window.requests.at(-1).intermediates.length)).toBe(2);
  const request = await page.evaluate(()=>window.requests.at(-1));
  expect(request.destination).toBe('終点');
  expect(request.intermediates).toEqual([{location:'途中駅'},{location:{id:'place_A'}}]);
  expect(request.routeModifiers.avoidFerries).toBe(true);
  expect(request.optimizeWaypointOrder).toBe(false);
  await via(page).nth(1).fill('別の峠');
  await expect(input(page,'via_id[]').last()).toHaveValue('');
  await input(page,'departure').fill('失敗例');
  await expect(page.locator('.estimate')).toContainText('経路を取得できません');
  await expect(page.locator('.road-map')).toBeHidden();
  await click(page,'コースを保存');
  await expect(page.locator('.map-links a')).toHaveAttribute('href',/www.google.com/);
  await expect(page.locator('body')).not.toContainText('52.3 km');
  await expect(page.locator('body')).not.toContainText('テスト注意事項');
});

test('コース編集・詳細・共有画面の表示とアクセシビリティ', async ({page,browserName}) => {
  const violations = [];
  async function checkPage() {
    await page.evaluate(()=>document.fonts.ready);
    expect(await page.evaluate(()=>document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(0);
    if (browserName === 'chromium') {
      const report = await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa']).analyze();
      for (const issue of report.violations) violations.push([page.url().split('&')[0],issue.id,issue.nodes[0].target,issue.nodes[0].failureSummary]);
    }
  }
  await plan(page,4);
  await checkPage();
  const detail = page.url();
  await click(page,'編集');
  await checkPage();
  await page.goto(detail);
  await click(page,'コースを共有');
  await checkPage();
  await page.goto(detail);
  const url = await publish(page);
  await checkPage();
  await page.goto(url);
  await checkPage();
  expect(violations).toEqual([]);
});

test('スマホ幅でタッチ操作による並び替えと保存', async ({browser, browserName, baseURL}) => {
  const context = await browser.newContext({baseURL,viewport:{width:375,height:812},isMobile:true,hasTouch:true});
  const page = await context.newPage();
  await page.goto('/?p=form&plan=1');
  await input(page,'departure').fill('港');
  await input(page,'destination').fill('駅');
  await addStop(page,'海辺');
  await addStop(page,'遊歩道');
  if (browserName === 'webkit') {
    await page.getByLabel('経由地 1 下へ').tap();
  } else {
    const grip = page.locator('.grip').first();
    await grip.evaluate(el=>el.scrollIntoView({block:'center'}));
    const from = await grip.boundingBox();
    const to = await page.locator('.grip').last().boundingBox();
    const session = await context.newCDPSession(page);
    const touch = (type,y) => session.send('Input.dispatchTouchEvent',{
      type, touchPoints:y===undefined ? [] : [{x:from.x+16,y}],
    });
    await touch('touchStart',from.y+20);
    await touch('touchMove',from.y+38);
    await touch('touchMove',to.y+30);
    await touch('touchEnd');
  }
  await expect(via(page).first()).toHaveValue('遊歩道');
  await click(page,'プレビュー・保存');
  await click(page,'コースを保存');
  await expect(names(page)).toHaveText(['港','遊歩道','海辺','駅']);
  await context.close();
});

test('記録の削除で共有も終了し、経由地名を再検索できる', async ({page}) => {
  await page.goto('/?p=form');
  await input(page,'departure').fill('自宅');
  await input(page,'destination').fill('職場');
  await addStop(page,'道の駅いずみ');
  await addStop(page,'山の公園');
  await click(page,'記録を保存');
  const link = await publish(page);
  await page.goto('/?p=rides&q=いずみ');
  await expect(page.locator('.card-link')).toHaveCount(1);
  await page.locator('.card-link').click();
  await click(page,'削除');
  await click(page,'削除する');
  await expect(page).toHaveURL(/p=rides/);
  expect((await page.request.get(link)).status()).toBe(404);
});
