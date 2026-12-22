const { test, expect } = require('@playwright/test');

if (process.env.CAPTURE === '1') {
  test('README 用のデモ画面', async ({page}) => {
    const capture = async (name, width, height) => {
      await page.setViewportSize({width,height});
      await page.evaluate(async () => {
        await document.fonts.ready;
        await Promise.all([...document.images].map(img => img.decode()));
      });
      await page.evaluate(()=>window.scrollTo(0,0));
      await page.screenshot({path:'docs/screenshots/'+name+'.jpg',quality:90,animations:'disabled'});
    };
    await page.goto('/');
    await expect(page.locator('.account')).toContainText('デモ利用中');
    await capture('home',1366,920);
    await capture('mobile',390,844);
    await page.setViewportSize({width:1366,height:960});
    await page.locator('.card-link').first().click();
    await page.getByText('絵はがきを作る').click();
    await expect(page.locator('#postcard')).toBeVisible();
    await page.locator('#postcard canvas').screenshot({path:'docs/screenshots/postcard.jpg',quality:93});
    await page.goto('/?p=stamps');
    await capture('stamps',1280,850);
    await page.goto('/?p=calendar');
    await capture('calendar',390,844);
    await page.goto('/?p=rides&view=list&favorite=1');
    await capture('favorites',390,844);
    await page.goto('/?p=plans');
    await capture('courses',1280,790);
    await page.locator('.card-link').first().click();
    await capture('route',1280,850);
    const detail = page.url();
    await page.getByText('編集',{exact:true}).click();
    await capture('editor',1366,1160);
    await capture('edit-mobile',390,844);
    await page.goto(detail);
    await page.getByText('コースを共有').click();
    await page.locator('[name="include[]"]').nth(1).check();
    await page.locator('[name="include[]"]').nth(2).check();
    await page.locator('[name="include[]"]').nth(3).check();
    await page.locator('[name=confirm]').check();
    await capture('share-select',390,1260);
    await page.getByText('共有リンクを作成').click();
    const url = await page.locator('[data-share-link]').getAttribute('href');
    await page.goto('/'+url);
    await capture('public-route',390,844);
  });
}
