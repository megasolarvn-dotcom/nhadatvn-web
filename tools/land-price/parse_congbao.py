import pdfplumber,sys,re,json,unicodedata
def lines_of(page):
    ws=page.extract_words(keep_blank_chars=False)
    ws.sort(key=lambda w:(round(w['top']),w['x0']))
    out=[]
    for w in ws:
        if out and abs(out[-1][0]-w['top'])<=2.5: out[-1][1].append(w)
        else: out.append([w['top'],[w]])
    for l in out: l[1].sort(key=lambda w:w['x0'])
    return out
MARK=re.compile(r'^\(.\)$')
NUM=re.compile(r'^\d{1,3}(\.\d{3})*$')
rows=[];cur=None;ward=None;appx=None;borders=None;in_table=False
prev=None;trunc=set()
for f in sys.argv[1:]:
    src=f.split('/')[-1].split('.')[0]
    if prev is not None and int(src)!=prev+1:
        if ward: trunc.add((appx,ward))
        ward=None;cur=None;borders=None
    prev=int(src)
    pdf=pdfplumber.open(f)
    for pi,page in enumerate(pdf.pages):
        in_table=False
        for top,ws in lines_of(page):
            txt=' '.join(w['text'] for w in ws)
            if re.search(r'Xem ti[eêế]p|Tiếp theo Công báo|Tiêp theo',txt): continue
            if 'CÔNG BÁO TP.HCM' in txt or txt.startswith('Ký bởi') : in_table=False; continue
            m=re.match(r'^Phụ lục ([IVX]+)$',txt.strip())
            if m: appx=m.group(1); continue
            m=re.match(r'^BẢNG GIÁ ĐẤT (.+)$',txt.strip())
            if m: ward=m.group(1).strip(); in_table=False; cur=None; continue
            marks=[w for w in ws if MARK.match(w['text'])]
            if len(marks)>=5 and len(marks)==len(ws):
                cs=[(w['x0']+w['x1'])/2 for w in marks]
                borders=[(cs[i]+cs[i+1])/2 for i in range(len(cs)-1)];ncol=len(cs);c1=cs[0]
                in_table=True; continue
            if not in_table: continue
            cols=[[] for _ in range(len(borders)+1)]
            for w in ws:
                c=(w['x0']+w['x1'])/2; k=sum(1 for b in borders if c>b)
                if k==0 and not (re.match(r'^\d+$',w['text']) and abs(c-c1)<9): k=1
                if k>=4 and not re.match(r'^[\d.,]+$',w['text']): k=3
                cols[k].append(w['text'])
            if cols[0] and re.match(r'^\d+$',cols[0][0]) and len(cols[0])==1:
                cur={'src':src,'page':pi+1,'appx':appx,'ward':ward,'stt':int(cols[0][0]),'cols':[[] for _ in cols],'ncol':len(cols),'lines':[]}
                rows.append(cur); cols[0]=[]
            if cur is None: 
                sys.stderr.write(f'orphan {src} p{pi+1}: {txt}\n'); continue
            for k,c in enumerate(cols):
                if k<len(cur['cols']) and c: cur['cols'][k].append(' '.join(c))
            cur['lines'].append((top+pi*10000,[' '.join(c) for c in cols]))
if len(sys.argv)>1 and ward and prev!=49002: trunc.add((appx,ward))
out=[]
for r in rows:
    if r['ward'] is None or (r['appx'],r['ward']) in trunc: continue
    c=[' '.join(x).strip() for x in r['cols']]
    D=re.compile(r'\b\d{1,3}(?:\.\d{3})+\b')
    pl=[(t,cs) for t,cs in r['lines'] if len(cs)>4 and D.search(cs[4] or '')]
    if len(D.findall(c[4] if len(c)>4 else ''))>=2 and len(pl)>=2:
        segs=[[[] for _ in c] for _ in pl];tops=[t for t,_ in pl]
        for t,cs in r['lines']:
            i=min(range(len(tops)),key=lambda j:(abs(tops[j]-t),j))
            for k,v in enumerate(cs):
                if v and k>=2 and k<len(c): segs[i][k].append(v)
        for i,sg in enumerate(segs):
            cc=[c[0],c[1]]+[' '.join(v).strip() for v in sg[2:]]
            out.append({'src':r['src'],'page':r['page'],'appx':r['appx'],'ward':r['ward'],'stt':r['stt'],'sub':i+1,'ncol':r['ncol'],'c':cc})
        continue
    out.append({'src':r['src'],'page':r['page'],'appx':r['appx'],'ward':r['ward'],'stt':r['stt'],'sub':0,'ncol':r['ncol'],'c':c})
json.dump(out,open('rows.json','w'),ensure_ascii=False,indent=0)
print(len(out),'bỏ phường thiếu trang:',sorted(w for a,w in trunc))
