const {chromium}=require('playwright');const fs=require('fs');
const env=Object.fromEntries(fs.readFileSync('/home/user/.env','utf8').trim().split('\n').map(l=>l.split(/=(.*)/s).slice(0,2)));
const [,,kind,zip]=process.argv;const B='https://nhadatvn.vn';
(async()=>{const b=await chromium.launch();const c=await b.newContext({storageState:fs.existsSync(process.env.ST)?process.env.ST:undefined,viewport:{width:1300,height:900}});const p=await c.newPage();
 const go=async u=>{for(let i=0;i<4;i++){try{await p.goto(u,{waitUntil:'domcontentloaded',timeout:60000});return;}catch(e){console.log('retry',e.message.split('\n')[0]);await p.waitForTimeout(3000);}}throw new Error('nav failed '+u);};
 await go(B+'/wp-admin/');
 if(p.url().includes('wp-login')){await p.fill('#user_login',env.WP_TEST_USER);await p.fill('#user_pass',env.WP_TEST_PASS);await Promise.all([p.waitForLoadState('domcontentloaded'),p.click('#wp-submit')]);await p.waitForTimeout(2000);}
 if(kind==='themever'){await go(B+'/wp-admin/themes.php');console.log(await p.$eval('.theme.active',e=>e.innerText.replace(/\s+/g,' ')).catch(()=>'?'));await go(B+'/wp-content/themes/nhadep-ai-theme/style.css');console.log((await p.content()).match(/Version:[^\n<]*/)?.[0]);}
 else{
  await go(B+(kind==='theme'?'/wp-admin/theme-install.php?browse=upload':'/wp-admin/plugin-install.php?tab=upload'));
  const tg=p.locator('.upload-view-toggle');if(await tg.count()&&!(await p.locator(kind==='theme'?'#install-theme-submit':'#install-plugin-submit').isVisible()))await tg.first().click();
  await p.setInputFiles(kind==='theme'?'#themezip':'#pluginzip',zip);
  await Promise.all([p.waitForLoadState('domcontentloaded',{timeout:120000}),p.click(kind==='theme'?'#install-theme-submit':'#install-plugin-submit')]);
  await p.waitForTimeout(2000);
  console.log('upload page:',(await p.innerText('.wrap')).replace(/\s+/g,' ').slice(0,900));
  const rep=p.locator('a.update-from-upload-overwrite');
  if(await rep.count()){await Promise.all([p.waitForLoadState('domcontentloaded',{timeout:120000}),rep.first().click()]);await p.waitForTimeout(3000);console.log('replace:',(await p.innerText('.wrap')).replace(/\s+/g,' ').slice(0,700));}
  await p.screenshot({path:process.env.SHOT||'/dev/null'});
 }
 await c.storageState({path:process.env.ST});await b.close();})();
