# Công cụ nạp bảng giá đất từ Công báo (PDF gốc)

Chỉ dùng văn bản chính thức do HĐND/UBND tỉnh ban hành (file PDF trên Công báo tỉnh).

1. Tải file PDF Công báo (bản có lớp chữ) vào một thư mục riêng.
2. `python3 -I parse_congbao.py a.pdf b.pdf …` → `rows.json` (đọc bảng theo tọa độ chữ; nhận tiêu đề "BẢNG GIÁ ĐẤT PHƯỜNG/XÃ …").
3. `python3 -I build_records.py` → `recs.json`: chuẩn hóa chữ, tách chữ dính, tự đánh dấu dòng có giá bất thường (ok=0).
4. Đóng gói thành `plugin/nhadep-ai-core/data/land-price/<mã>.json.gz` (meta: số văn bản, cơ quan, ngày, link công báo, quy tắc vị trí).
   Plugin tự nạp khi cập nhật; dòng ok=0 ẩn cho tới khi quản trị đối chiếu trong Điều hành → Bảng giá đất.

Bộ hiện có (Nghị quyết 87/2025/NQ-HĐND TP.HCM, Công báo số 62+63 → 84+85): `hcm-nq87-2025-pl2` (TP.HCM cũ, 102 phường/xã), `hcm-nq87-2025-pl3` (Bình Dương cũ, 36), `hcm-nq87-2025-pl4` (BR-VT cũ, 30) = đủ 168.

## Cần Thơ – NQ 41/2025/NQ-HĐND (Core 3.50.0)
- Nguồn: Cổng dữ liệu TP. Cần Thơ (data.cantho.gov.vn, bộ "Bảng giá đất" của Sở Nông nghiệp và Môi trường): Phụ lục IV (đất ở nông thôn), V (đất ở đô thị), VII (thương mại, dịch vụ), VIII (sản xuất).
- `parse_cantho.py file.pdf out.json` – đọc bảng có kẻ ô (pdfplumber extract_tables); giữ hẻm/nhánh có tên riêng dưới đường chính; số thứ tự lặp ở trang sau = cùng đường.
- `build_cantho.py thư_mục` – ghép đất ở với TM, SX theo (phường, số thứ tự, đoạn); kiểm tra TM = 80%, SX = 70% đất ở. 4.200/4.211 dòng khớp, 11 dòng (văn bản in lệch ô) ẩn chờ đối chiếu.
- `pack_cantho.py thư_mục` → `data/land-price/ct-nq41-2025.json.gz` (103 phường/xã), kèm quy tắc vị trí: VT2 30%, VT3 20%, VT4 giá cố định theo phường (`vt4`), chiều sâu 20m/50m, giá sàn = VT4.
- Chưa nhập: sửa đổi NQ 57/2026/NQ-HĐND (hiệu lực 22/10/2026) – trang web ghi chú rõ; cần file chính thức để cập nhật.
