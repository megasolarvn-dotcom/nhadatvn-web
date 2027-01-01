import json,gzip,sys
S=sys.argv[1];D='/home/user/nhadatvn-web/plugin/nhadep-ai-core/data/land-price/'
recs=json.load(open(S+'/recs-ct.json'));wno=json.load(open(S+'/wno.json'))
U='https://data.cantho.gov.vn/dataset/1761/resource/'
files={'nq':['Nghị quyết 41/2025/NQ-HĐND (toàn văn)',U+'498e7ebc-2f8e-4361-b77c-b8aeaff3c93c/download/41-2025-nq-bang-gia-dat.-31.12.25-p.hanh.pdf'],
 'pl4':['Phụ lục IV – Giá đất ở tại nông thôn',U+'e8239eba-6344-4d7a-ad3b-19f65568b0c8/download/phu-luc-iv.-gia-dat-o-tai-nong-thon.pdf'],
 'pl5':['Phụ lục V – Giá đất ở tại đô thị',U+'c2c88c33-d620-4073-b6d9-171581359821/download/phu-luc-v.-gia-dat-o-tai-do-thi.pdf'],
 'pl7':['Phụ lục VII – Giá đất thương mại, dịch vụ',U+'d81ece62-5a56-4786-93dd-10dcdcc6101d/download/phu-luc-vii.-gia-dat-thuong-mai-dich-vu.pdf'],
 'pl8':['Phụ lục VIII – Giá đất cơ sở sản xuất phi nông nghiệp',U+'9e887ca5-950a-42ff-ad1f-616c4ad52164/download/phu-luc-viii.-gia-dat-co-so-san-xuat-phi-nong-nghiep.pdf']}
G=[(['Phường Ninh Kiều','Phường Cái Khế','Phường Tân An'],[2000,1600,1400]),
 (['Phường An Bình','Phường Thới An Đông','Phường Bình Thủy','Phường Long Tuyền','Phường Cái Răng','Phường Hưng Phú'],[1500,1200,1050]),
 (['Phường Ô Môn','Phường Phước Thới','Phường Thới Long','Phường Trung Nhứt','Phường Thuận Hưng','Phường Thốt Nốt','Phường Tân Lộc'],[1000,800,700]),
 (['Xã Phong Điền','Xã Nhơn Ái','Xã Trường Long','Xã Thới Lai','Xã Đông Thuận','Xã Trường Xuân','Xã Trường Thành'],[600,480,420]),
 (['Xã Cờ Đỏ','Xã Đông Hiệp','Xã Trung Hưng','Xã Vĩnh Thạnh','Xã Vĩnh Trinh','Xã Thạnh An','Xã Thạnh Phú','Xã Thới Hưng','Xã Thạnh Quới'],[350,280,245]),
 (['Phường Phú Lợi','Phường Sóc Trăng','Phường Mỹ Xuyên','Phường Vĩnh Phước','Phường Vĩnh Châu','Phường Khánh Hòa','Phường Ngã Năm','Phường Mỹ Quới','Phường Vị Thanh','Phường Vị Tân','Phường Long Bình','Phường Long Mỹ','Phường Long Phú 1','Phường Đại Thành','Phường Ngã Bảy','Xã Thạnh Xuân','Xã Trường Long Tây','Xã Châu Thành','Xã Đông Phước','Xã Tân Hòa'],[500,400,350])]
vt4={}
for ws,v in G:
    for w in ws:
        assert w in wno,w
        vt4[w]=v
for w in wno:vt4.setdefault(w,[300,240,210])
meta={'key':'ct-nq41-2025','prov':'can-tho','prov_name':'TP. Cần Thơ','doc':'Nghị quyết số 41/2025/NQ-HĐND','issuer':'HĐND TP. Cần Thơ','signed':'31/12/2025','effective':'01/01/2026','year':'2026',
 'appendix':'Phụ lục IV, V, VII, VIII','area':'toàn thành phố, gồm cả Sóc Trăng, Hậu Giang cũ','example':'VD: Hòa Bình · 30 Tháng 4 Ninh Kiều · hẻm Trần Hưng Đạo Phú Lợi','unit':1000,'url':files['nq'][1],'files':files,'wno':wno,'vt4':vt4,
 'note':'Nghị quyết 57/2026/NQ-HĐND (hiệu lực 22/10/2026) đã sửa giá một số tuyến đường và bổ sung đoạn mới. NHADATVN.VN đang cập nhật phần sửa đổi này – khi làm thủ tục vui lòng đối chiếu thêm Nghị quyết 57/2026.',
 'rules':{'vt':[1,0.3,0.2,0],
  'vt_labels':['Vị trí 1 – mặt tiền (đường, hẻm có tên)','Vị trí 2 – hẻm không tên từ 3m (30%)','Vị trí 3 – hẻm không tên dưới 3m (20%)','Vị trí 4 – còn lại (giá cố định)'],
  'depth':[['Trong 20m đầu',[1,1,1]],['Phần sâu 20–50m (đất ở 80%)',[0.8,1,1]],['Phần sâu trên 50m (40%)',[0.4,0.4,0.4]]],
  'alley':[['Đường, hẻm không tên rộng <b>từ 3m</b>: vị trí 2',1,'Hẻm ≥3m'],['Đường, hẻm không tên rộng <b>dưới 3m</b>: vị trí 3',2,'Hẻm <3m']],
  'alley_note':'Bảng giá Cần Thơ có ghi giá riêng nhiều hẻm (VD "Hẻm 122 – Đường Trần Hưng Đạo"): hẻm có tên trong bảng thì dùng đúng giá của hẻm đó.',
  'text':'Vị trí 1: mặt tiền đường, hẻm, khu dân cư có tên trong bảng giá – 20m đầu tính 100%, phần sâu trên 20m đến 50m tính 80%, phần trên 50m tính 40% (đất thương mại, sản xuất: 50m đầu 100%, phần sau 40%). Vị trí 2: đường, hẻm không có tên trong bảng giá, rộng từ 3m, thông ra trục đường đã có giá: 30% giá vị trí 1. Vị trí 3: rộng dưới 3m: 20%. Vị trí 4 (còn lại): giá cố định theo từng phường, xã, từ 300.000 đến 2.000.000 đ/m² đất ở. Giá tính ra thấp hơn giá vị trí 4 thì lấy bằng giá vị trí 4 (Điều 4, 5 Nghị quyết 41/2025/NQ-HĐND).'}}
cols=['ward','stt','sub','name','from','to','o','tm','sx','grp','head','ok','src','page']
import collections
ordc=collections.Counter()
for x in recs:
    ordc[(x['w'],x['n'])]+=1;x['sub']=ordc[(x['w'],x['n'])]
rows=[[x['w'],x['n'],x['sub'],x['name'],x['f'],x['t'],x['o'],x['tm'],x['sx'],x['g'],0,x['ok'],x['src'],x['p']] for x in recs]
raw=json.dumps({'meta':meta,'cols':cols,'rows':rows},ensure_ascii=False,separators=(',',':')).encode()
open(D+'ct-nq41-2025.json.gz','wb').write(gzip.compress(raw,9,mtime=0))
print(len(rows),len(wno),'wards',round(len(gzip.compress(raw,9))/1024),'KB', 'dup keys',len(rows)-len(set((r[0],r[1],r[2]) for r in rows)))
