# Đọc phụ lục bảng giá đất Cần Thơ (NQ 41/2025/NQ-HĐND) -> danh sách dòng
import pdfplumber,re,json,sys
NUM=re.compile(r'^\d{1,3}(\.\d{3})*$')
def clean(s):return re.sub(r'\s+',' ',(s or '').replace('\n',' ')).strip()
def parse(path):
    out=[];sstt=None;parent='';sub='';ward=None;wno=None;street=None;sstt=None;seg=0
    pdf=pdfplumber.open(path)
    for pi,p in enumerate(pdf.pages):
        for t in p.extract_tables():
            for r in t:
                if len(r)<5:continue
                r=(r+[None])[:5] if len(r)==5 else r[:4]+[r[-1]]
                stt,name,fr,to,pr=[x if x is None else (x.strip() or None) for x in r]
                if stt in('Số TT',) or fr=='Từ' or (name or '').startswith('Tên đơn vị') :continue
                if stt and re.fullmatch(r'\d+',stt) and name and re.match(r'^(Phường|Xã)\b',name) and not pr:
                    ward=clean(name);wno=int(stt);street=None;continue
                if ward is None:continue
                prices=[x for x in (pr or '').split('\n') if x.strip()]
                if stt and re.fullmatch(r'\d+\.\d+(\.\d+)?',stt) and stt==sstt and street is not None:
                    # cùng số thứ tự lặp lại ở trang sau (ô gộp bị cắt trang) -> vẫn là đường cũ
                    nm=clean(name) if name else parent
                    if nm==parent or parent.startswith(nm) or nm.startswith(parent):street=parent;sub=''
                    else:street=nm;sub=parent
                elif stt and re.fullmatch(r'\d+\.\d+(\.\d+)?',stt):
                    parent=street=clean(name);sstt=stt;seg=0;sub=''
                elif stt is None and name and street is not None:
                    nm=clean(name)
                    if nm==parent or parent.startswith(nm) or nm.startswith(parent):street=parent;sub=''
                    else:street=nm;sub=parent   # hẻm/nhánh có tên riêng nằm trong đường chính
                if street is None:continue
                frs=[clean(fr)];tos=[clean(to)]
                if len(prices)>1:
                    fl=[x for x in (fr or '').split('\n')];tl=[x for x in (to or '').split('\n')]
                    bad=1
                    for pp in prices:
                        seg+=1;out.append(dict(w=ward,wn=wno,stt=sstt,seg=seg,name=street,par=sub,f=clean(fr),t=clean(to),v=pp.strip(),page=pi+1,multi=1))
                    continue
                if not prices:
                    if not (fr or to):continue
                    seg+=1;out.append(dict(w=ward,wn=wno,stt=sstt,seg=seg,name=street,par=sub,f=frs[0],t=tos[0],v='',page=pi+1));continue
                seg+=1;out.append(dict(w=ward,wn=wno,stt=sstt,seg=seg,name=street,par=sub,f=frs[0],t=tos[0],v=prices[0].strip(),page=pi+1))
    return out
if __name__=='__main__':
    rows=parse(sys.argv[1]);json.dump(rows,open(sys.argv[2],'w'),ensure_ascii=False)
    bad=[r for r in rows if not NUM.match(r['v'] or 'x')]
    print(len(rows),'rows',len(set(r['w'] for r in rows)),'wards; bad price',len(bad),'multi',sum(1 for r in rows if r.get('multi')))
    for b in bad[:15]:print(' ',b)
