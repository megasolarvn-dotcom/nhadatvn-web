import json,re,collections,sys
D=sys.argv[1]
def num(v):
    v=re.sub(r'[ .]','',v or '')
    return int(v) if v.isdigit() else 0
TONE={'oà':'òa','oá':'óa','oả':'ỏa','oã':'õa','oạ':'ọa','uỷ':'ủy','uý':'úy','uỳ':'ùy','uỹ':'ũy','uỵ':'ụy','oè':'òe','oé':'óe','Oà':'Òa'}
def nt(s):
    for a,b in TONE.items():s=re.sub(a+r'(?=\b|$)',b,s)
    return s
def load(f):
    r=json.load(open(D+'/'+f+'.json'))
    for x in r:x['w']=nt(x['w'])
    return r
O=[(r,'pl4') for r in load('pl4')]+[(r,'pl5') for r in load('pl5')]
def loc(r):return int(r['stt'].split('.',1)[1].split('.')[0]) if r['stt'] else 0
def key(r):return (r['w'],r['stt'].split('.',1)[1] if r['stt'] else '',r['seg'])
def nk(r):return (r['w'],r['name'],r['f'],r['t'])
idx={}
for tag in('pl7','pl8'):
    a={};b={}
    for r in load(tag):a[key(r)]=r;b.setdefault((r['w'],key(r)[1],r['name'],r['f'],r['t']),[]).append(r)
    g={}
    for r in load(tag):g.setdefault((r['w'],key(r)[1]),[]).append(r)
    idx[tag]=(a,b,g)
used=collections.Counter()
recs=[];st=collections.Counter();wno={}
for r,src in O:
    wno[r['w']]=r['wn']
    o=num(r['v']);got={}
    for tag in('pl7','pl8'):
        a,b,g=idx[tag];k5=(r['w'],key(r)[1],r['name'],r['f'],r['t'])
        c=b.get(k5,[]);i=used[(tag,)+k5];used[(tag,)+k5]+=1
        x=c[i] if i<len(c) else None
        if not x:
            x=a.get(key(r))
            if x and x['name']!=r['name']:x=None
            if not x:
                want=round(o*(0.8 if tag=='pl7' else 0.7))
                c=[y for y in g.get((r['w'],key(r)[1]),[]) if num(y['v'])==want and (y['f']==r['f'] or y['t']==r['t'] or y['seg']==r['seg'])]
                x=c[0] if c else None
                if x:st[tag+'_byval']+=1
            st[tag+'_byseg' if x else tag+'_miss']+=1
        got[tag]=num(x['v']) if x else 0
    tm,sx=got['pl7'],got['pl8']
    ok=1;why=''
    if not(o and tm and sx):ok=0;why='thiếu giá'
    elif not(tm<=o and sx<=tm):ok=0;why='thứ tự giá'
    elif not(0.5<=tm/o<=0.9 and 0.4<=sx/o<=0.8):ok=0;why='tỷ lệ'
    st['ok' if ok else 'bad_'+why]+=1
    name=r['name'] if not r.get('par') else r['name']+' – '+r['par']
    recs.append(dict(w=r['w'],n=loc(r),sub=r['seg'],name=name,f=r['f'],t=r['t'],o=o,tm=tm,sx=sx,g=r.get('par',''),head=0,ok=ok,src=src,p=r['page'],why=why,stt=r['stt']))
print(st,len(recs))
rt=collections.Counter((round(x['tm']/x['o'],2),round(x['sx']/x['o'],2)) for x in recs if x['o'] and x['tm'])
print(rt.most_common(8))
json.dump(recs,open(D+'/recs-ct.json','w'),ensure_ascii=False);json.dump(wno,open(D+'/wno.json','w'),ensure_ascii=False)
for x in [x for x in recs if not x['ok']][:30]:print(x['w'],x['stt'],x['sub'],x['name'][:40],'|',x['f'][:25],'|',x['o'],x['tm'],x['sx'],x['why'],'p',x['p'])
