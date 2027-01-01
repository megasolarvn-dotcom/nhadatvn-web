import json,re,collections
import sys
AP=sys.argv[1] if len(sys.argv)>1 else 'IV'
r=[x for x in json.load(open('rows.json')) if x['appx']==AP]
ACR={'QL','TL','ĐT','KCN','KDC','HTKT','TĐC','UBND','CCN','KCX','BOT','HL','ĐH','BV','THCS','THPT','TP','TP.','KP','TTHC','CMT8','DT','XHCN','KS','NTM','HTX','DN','BQL','ĐS','II','III','IV','VI','VII','VIII','IX','XI','XII','KV','KĐT','ĐTM','TT','UB','NN','QH','QL51','BR-VT','BRVT','TX','H.','X.','P.'}
ACR={'QL','TL','ĐT','KCN','KDC','HTKT','TĐC','UBND','CCN','BOT','THCS','THPT','KP','II','III','IV','VI','VII','VIII','IX','XI','XII','BR-VT','QH','NOXH','KĐT','TP','TP.HCM','HCM','KCX','BQL','HTX','CN','ĐH','HL','DT','BĐ','TTTM','XHCN','KS','DA','QHSỐ'}
def tc(s):
    s=re.sub(r'\s+',' ',s or '').strip();out=[]
    for w in s.split(' '):
        core=w.strip('(),.:;-–"\'')
        if re.search(r'\d',w) or core in ACR: out.append(w)
        else:
            lw=w.lower();i=next((k for k,ch in enumerate(lw) if ch.isalpha()),None)
            out.append(lw if i is None else lw[:i]+lw[i].upper()+lw[i+1:])
    return ' '.join(out)
import unicodedata
def undouble(t):
    for k in (4,3):
        if len(t)>=2*k and len(t)%k==0 and all(t[i::k]==t[::k] for i in range(1,k)): return t[::k]
    return t[::2] if len(t)>=4 and len(t)%2==0 and t[::2]==t[1::2] else t
def price(v):
    toks=[undouble(t).strip(',;') for t in (v or '').split()]
    dot=[t for t in toks if re.fullmatch(r'\d{1,3}(?:\.\d{3})+',t)]
    if dot: return int(dot[0].replace('.',''))
    j=''.join(toks)
    if re.fullmatch(r'\d{1,3}(?:\.\d{3})+',j): return int(j.replace('.',''))
    pl=[t for t in toks if re.fullmatch(r'\d{1,3}',t)]
    return int(pl[0]) if pl else 0
VOW=set(c for c in map(chr,range(0xC0,0x1EFA)) if c.isupper() and unicodedata.normalize('NFD',c)[0] in 'AEIOUY')|set('AEIOUYĂÂÊÔƠƯ')
V='['+''.join(sorted(VOW))+']'
SYL=re.compile(r'(?:NGH|NG|NH|CH|GH|GI|KH|PH|QU|TH|TR|[BCDĐGHKLMNPRSTVX])?'+V+r'{1,3}(?:NG|NH|CH|[CMNPT])?')
KEEP={'SONISONG'}
def split_tok(w):
    if w in KEEP or len(w)<5 or not re.fullmatch(r'[A-ZĐ'+''.join(VOW)+']+',w) or SYL.fullmatch(w): return w
    n=len(w);best=[None]*(n+1);best[0]=[]
    for i in range(n):
        if best[i] is None: continue
        for j in range(i+1,min(n,i+8)+1):
            if SYL.fullmatch(w[i:j]) and (best[j] is None or len(best[j])>len(best[i])+1): best[j]=best[i]+[w[i:j]]
    return ' '.join(best[n]) if best[n] else w
FIX=[(r'\bALEXANDREDE\b','ALEXANDRE DE'),(r'\bTNHHTRUNG\b','TNHH TRUNG'),(r'\bĐƯỜNGQHSỐ\b','ĐƯỜNG QH SỐ'),(r'\bĐƯỜNGLÔBC\b','ĐƯỜNG LÔ BC'),(r'\bTĐCPHƯỜNG\b','TĐC PHƯỜNG'),(r'\bTHCSQUANG\b','THCS QUANG'),(r'\bĐƯỜNNGCAO\b','ĐƯỜNG CAO'),(r'\bĐƯỜNNG\b','ĐƯỜNG'),(r'\bTRÀN\b','TRẦN'),(r'\bLÊ LƠI\b','LÊ LỢI'),(r'\bNHẢ LÒNG\b','NHÀ LỒNG'),(r'\bCHÙA BẢ\b','CHÙA BÀ'),(r'\bXUẦN\b','XUÂN'),(r'\bMÁY ĐẸN\b','MÁY ĐIỆN'),(r'\bQUÔC\b','QUỐC'),(r'\bSÔ\b(?= ?\d)','SỐ'),(r'\bĐINH\'','ĐỊNH'),(r'\bGIAP RANH\b','GIÁP RANH'),(r'\bNGUUỄN\b','NGUYỄN'),(r'\bTIÊP\b','TIẾP')]
def fixw(s):
    for a,c in FIX: s=re.sub(a,c,s)
    return s
def fixsp0(s): return re.sub(r'[^\s\-(),.:/]+',lambda m:split_tok(undouble(m.group(0))),s or '')
recs=[];issues=[];grp=None;grp_colon=False
for x in r:
    c=x['c']+['']*7
    name=fixw(fixsp0(re.sub(r'\s+',' ',c[1]).strip()));c[2]=fixw(fixsp0(c[2]));c[3]=fixw(fixsp0(c[3]))
    o,tm,sx=price(c[4]),price(c[5]),price(c[6])
    ward=tc(x['ward'].title() if False else x['ward'])
    ward=' '.join(w.capitalize() if i==0 or True else w for i,w in enumerate(x['ward'].lower().split()))
    ward=ward.replace('Đặc Khu','Đặc khu')
    dash=name.startswith('-')
    nm=name.lstrip('-– ').strip()
    if not (o or tm or sx):
        grp=nm;grp_colon=True
        recs.append({'w':ward,'n':x['stt'],'name':tc(nm),'raw':nm,'f':tc(c[2]),'t':tc(c[3]),'o':0,'tm':0,'sx':0,'g':'','head':1,'src':x['src'],'p':x['page'],'sub':x.get('sub',0)})
        continue
    g=''
    if grp and (dash or grp_colon): g=grp
    if not dash and not name.endswith(':'): 
        if not (grp_colon and (dash)): pass
    if not dash: grp_colon=False if not (grp and recs and recs[-1].get('head')) else grp_colon
    rec={'w':ward,'n':x['stt'],'name':tc(nm),'raw':nm,'f':tc(c[2]),'t':tc(c[3]),'o':o,'tm':tm,'sx':sx,'g':tc(g) if g else '','head':0,'src':x['src'],'p':x['page'],'sub':x.get('sub',0)}
    ok=o>0 and tm>0 and sx>0 and tm<=o and sx<=tm and 0.3<=tm/o<=0.75 and 0.2<=sx/o<=0.65
    rec['ok']=1 if ok else 0
    if not ok: issues.append(rec)
    recs.append(rec)
print('records',len(recs),'heads',sum(1 for x in recs if x['head']),'priced',sum(1 for x in recs if not x['head']),'issues',len(issues))
for i in issues[:int(sys.argv[2]) if len(sys.argv)>2 else 40]: print(i['w'],i['n'],i['raw'][:40],i['o'],i['tm'],i['sx'],i['src'],i['p'])
json.dump(recs,open('recs-%s.json'%AP if AP!='IV' else 'recs.json','w'),ensure_ascii=False)
