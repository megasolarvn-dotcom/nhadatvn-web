import json,gzip,copy
D='/home/user/nhadatvn-web/plugin/nhadep-ai-core/data/land-price/'
base=json.loads(gzip.decompress(open(D+'hcm-nq87-2025-pl4.json.gz','rb').read()))['meta']
ISS={48991:'62+63',48992:'64+65',48993:'66+67',48994:"68+69",48995:"70+71",48996:"72+73",48997:"74+75",48998:'76+77',48999:'78+79',49000:'80+81',49001:'82+83',49002:'84+85'}
def f(c):return ['Công báo TP.HCM số %s (01/3/2026)'%ISS[c],'https://congbao.hochiminhcity.gov.vn/DKC.MFiles.CB/VanBan/File/48983?cbid=%d&ngaybanhanh=26-12-2025&sovanban=87/2025/NQ-H%%C4%%90ND'%c]
FIXW={'Xã Xuân Thái Sơn':'Xã Xuân Thới Sơn','Xã Phú Bình Mỹ':'Xã Bình Mỹ'}
cols=['ward','stt','sub','name','from','to','o','tm','sx','grp','head','ok','src','page']
for key,app,area,src,cb in [('hcm-nq87-2025-pl2','Phụ lục II','khu vực TP.HCM cũ','recs-II.json',[48991,48992,48993,48994,48995,48996]),('hcm-nq87-2025-pl3','Phụ lục III','khu vực Bình Dương cũ','recs-III.json',[48996,48997,48998,48999,49000]),('hcm-nq87-2025-pl4','Phụ lục IV','khu vực Bà Rịa – Vũng Tàu cũ','recs.json',[49000,49001,49002])]:
    r=json.load(open(src));m=copy.deepcopy(base);m.update(key=key,appendix=app,area=area,files={str(c):f(c) for c in cb})
    rows=[[FIXW.get(x['w'],x['w']),x['n'],x.get('sub',0),x['name'],x['f'],x['t'],x['o'],x['tm'],x['sx'],x['g'],x['head'],x.get('ok',0),x['src'],x['p']] for x in r]
    raw=json.dumps({'meta':m,'cols':cols,'rows':rows},ensure_ascii=False,separators=(',',':')).encode()
    open(D+key+'.json.gz','wb').write(gzip.compress(raw,9,mtime=0));print(key,len(rows),len(set(x[0] for x in rows)),'phường',round(len(gzip.compress(raw,9))/1024),'KB')
