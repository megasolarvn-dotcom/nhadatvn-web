# Công cụ nạp bảng giá đất từ Công báo (PDF gốc)

Chỉ dùng văn bản chính thức do HĐND/UBND tỉnh ban hành (file PDF trên Công báo tỉnh).

1. Tải file PDF Công báo (bản có lớp chữ) vào một thư mục riêng.
2. `python3 -I parse_congbao.py a.pdf b.pdf …` → `rows.json` (đọc bảng theo tọa độ chữ; nhận tiêu đề "BẢNG GIÁ ĐẤT PHƯỜNG/XÃ …").
3. `python3 -I build_records.py` → `recs.json`: chuẩn hóa chữ, tách chữ dính, tự đánh dấu dòng có giá bất thường (ok=0).
4. Đóng gói thành `plugin/nhadep-ai-core/data/land-price/<mã>.json.gz` (meta: số văn bản, cơ quan, ngày, link công báo, quy tắc vị trí).
   Plugin tự nạp khi cập nhật; dòng ok=0 ẩn cho tới khi quản trị đối chiếu trong Điều hành → Bảng giá đất.

Bộ hiện có (Nghị quyết 87/2025/NQ-HĐND TP.HCM): `hcm-nq87-2025-pl2` (TP.HCM cũ, 80 phường/xã), `hcm-nq87-2025-pl3` (Bình Dương cũ, 25), `hcm-nq87-2025-pl4` (BR-VT cũ, 30). Còn thiếu Công báo số 68+69, 72+73, 74+75 (33 phường/xã).
