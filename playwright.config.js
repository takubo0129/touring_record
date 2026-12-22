const { defineConfig } = require('@playwright/test');
const { mkdtempSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');

const baseURL = 'http://127.0.0.1:8874';
const testDir = process.env.TOURING_TEST_DIR ??= mkdtempSync(join(tmpdir(), 'touring-tests-'));

module.exports = defineConfig({
  testDir: 'tests', workers: 2, reporter: 'list',
  use: { baseURL, locale: 'ja-JP', timezoneId: 'Asia/Tokyo' },
  projects: [
    { name: 'chromium', use: { browserName: 'chromium', viewport: {width:1366,height:960} } },
    { name: 'webkit', use: { browserName: 'webkit', viewport: {width:390,height:844}, isMobile:true, hasTouch:true } },
  ],
  webServer: [{
    command: 'php -S 127.0.0.1:8874 -t public', url: baseURL, stderr: 'ignore',
    env: {TOURING_DB: join(testDir,'test.sqlite'), GOOGLE_MAPS_BROWSER_KEY:''},
  }, {
    command: 'php -S 127.0.0.1:8875 -t public', url: 'http://127.0.0.1:8875', stderr:'ignore',
    env: {TOURING_DB:join(testDir,'mock-maps.sqlite'), GOOGLE_MAPS_BROWSER_KEY:'playwright-stub'},
  }],
});
