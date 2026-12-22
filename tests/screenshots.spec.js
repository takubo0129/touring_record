const { test, expect } = require('@playwright/test');

if (process.env.CAPTURE === '1') {
  test('README 用のデモ画面', async ({page}) => {
    const capture = async (name, width, height) => {
      await page.setViewportSize({width,height});
      await page.evaluate(async () => {
        await document.fonts.ready;
        await Promise.all([...document.images].map(img => img.decode()));
      });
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
  });
}
