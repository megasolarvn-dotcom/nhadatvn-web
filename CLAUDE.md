# NHADATVN.VN – hướng dẫn cho trợ lý AI

Web bất động sản WordPress tại https://nhadatvn.vn. Chủ web nói tiếng Việt: **luôn trả lời và báo cáo bằng tiếng Việt**, ngắn gọn, dễ hiểu cho người không chuyên kỹ thuật.

## Cấu trúc
- `plugin/nhadep-ai-core/` – plugin "NHADATVN.VN Core" (toàn bộ tính năng: đăng tin, tự duyệt, tìm kiếm, định giá, ký gửi, đăng hộ, thông báo…). Phiên bản ở dòng `Version:` trong `nhadep-ai-core.php`.
- `theme/nhadep-ai-theme/` – giao diện. Phiên bản ở `style.css`.
- `tools/tests/*.php` – bài kiểm tra chạy trên một bản WordPress thử: `php tools/tests/X.php /đường/dẫn/wordpress` (in `PASS`/`FAIL`).
- `tools/deploy.js` – cập nhật plugin/giao diện lên web thật qua trang quản trị (đọc thông tin đăng nhập từ `/home/user/.env`, **không bao giờ** đưa file đó lên kho).

## Quy trình mỗi thay đổi
1. Sửa mã trong kho → `php -l` mọi file PHP đã sửa.
2. Chạy thử trên WordPress cục bộ (không phải web thật) + các bài trong `tools/tests/`.
3. Tăng số phiên bản (plugin hoặc giao diện).
4. Nén zip thư mục plugin/giao diện → cập nhật lên web → mở lại vài trang để kiểm tra (chỉ xem).
5. Commit lên nhánh riêng, mô tả bằng tiếng Việt ngắn gọn.

## Quy tắc an toàn (bắt buộc)
- **Không tạo, sửa, xóa dữ liệu trên web thật khi thử nghiệm** (không đăng tin thử, không gửi form, không bấm "Hiện số"…). Thử trên bản cục bộ.
- Không xóa tin, tài khoản, đơn hàng của khách. Không đổi giá gói, không đụng tới tiền, không duyệt/hủy đơn thanh toán.
- Không tự động lấy tin từ Facebook, Zalo hay web khác. Tin chỉ đến từ chính môi giới/chủ nhà hoặc có sự đồng ý của họ (xem tính năng "Đăng hộ" và "Ký gửi").
- Không đưa mật khẩu, khóa, cookie đăng nhập, số điện thoại/email khách vào kho hay vào tin nhắn.
- Được tự sửa **lỗi nhỏ** (giao diện, chữ sai, lỗi hiển thị, lỗi PHP rõ ràng) sau khi đã thử kỹ. Việc lớn (tính năng mới, đổi chính sách, đổi giá, đổi luồng duyệt tin) thì **chỉ đề xuất**, chờ chủ web đồng ý.
- Mỗi lần cập nhật web thật phải giữ được bản trước để quay lại.

## Chính sách hiện hành (đừng tự đổi)
- Đăng tin miễn phí không giới hạn, tin không hết hạn; chống rác 20 tin mới/24h/tài khoản; tự duyệt bật.
- Gói trả phí bán ưu tiên hiển thị, lượt làm mới, đẩy tin.
- Ký gửi: chủ nhà trực tiếp 2%; qua môi giới tổng 2%, mỗi bên 1%.
