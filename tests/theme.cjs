const { chromium } = require('C:/Users/offic/sertifikat-magang-prototype/node_modules/playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({channel:'msedge',headless:true});
 try {
 const page=await browser.newPage();
 const js=fs.readFileSync('resources/js/app.js','utf8');
 await page.route('http://theme.test/**',route=>route.fulfill({contentType:'text/html',body:`<body><button data-theme>Theme</button><script>${js}</script></body>`}));
 await page.goto('http://theme.test/dashboard');
 await page.click('[data-theme]');
 assert.equal(await page.evaluate(()=>document.body.classList.contains('dark')),true);
 await page.goto('http://theme.test/participants');
 assert.equal(await page.evaluate(()=>document.body.classList.contains('dark')),true,'Dark theme must persist across pages');
 await page.reload();
 assert.equal(await page.evaluate(()=>document.body.classList.contains('dark')),true);
 await page.click('[data-theme]');
 await page.goto('http://theme.test/profile');
 assert.equal(await page.evaluate(()=>document.body.classList.contains('dark')),false);
 console.log('PASS: dark/light persists across navigation and refresh');
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
