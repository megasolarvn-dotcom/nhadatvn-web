// Dựng khung hình cho Xưởng video. node render.js <thư mục> len | thumb | <từ khung> <đến khung>
const {chromium}=require('playwright');const path=require('path');
const [wd,a,b]=process.argv.slice(2);const FPS=30;
const fs=require('fs');const [VW,VH]=(fs.existsSync(path.resolve(wd,'size.txt'))?fs.readFileSync(path.resolve(wd,'size.txt'),'utf8'):'1080x1920').trim().split('x').map(Number);
(async()=>{const br=await chromium.launch();const p=await br.newPage({viewport:{width:VW,height:VH}});
p.on('pageerror',e=>{console.error('Lỗi trang:',e.message);process.exitCode=2;});
await p.goto('file://'+path.resolve(wd,'v.html'),{waitUntil:'load'});
await p.evaluate(async()=>{await document.fonts.ready;await Promise.all([...document.images].map(i=>i.complete?0:new Promise(r=>{i.onload=i.onerror=r;})));});
await p.waitForTimeout(400);
if(a==='len'){console.log(await p.evaluate(()=>window.T));}
else if(a==='plan'){console.log(JSON.stringify(await p.evaluate(()=>window.PLAN)));}
else if(a==='thumb'){await p.evaluate(()=>render(3.2));await p.screenshot({path:path.resolve(wd,'thumb.jpg'),type:'jpeg',quality:82});}
else{for(let i=+a;i<+b;i++){await p.evaluate(t=>render(t),i/FPS);await p.screenshot({path:path.resolve(wd,'fr',String(i).padStart(5,'0')+'.jpg'),type:'jpeg',quality:90});}}
await br.close();})().catch(e=>{console.error(e);process.exit(1);});
