<?php
/** Nội dung trang Hướng dẫn sử dụng. Ảnh: assets/guide/<tên>.jpg. <span class="ndg-btn">…</span> = tên nút trên web. */
if (!defined('ABSPATH')) exit;
$B=function($s){return '<span class="ndg-btn">'.$s.'</span>';};
return [
// ───────────────────────── NGƯỜI TÌM NHÀ ─────────────────────────
['id'=>'nguoi-tim-nha','icon'=>'🔎','title'=>'Người tìm mua / thuê nhà','who'=>'Khách tìm nhà, tìm đất, tìm phòng','open'=>true,
 'intro'=>'Xem tin <b>không cần tài khoản</b>. Tạo tài khoản (miễn phí) khi bạn muốn lưu tin, nhắn tin cho người đăng hoặc nhận thông báo khi có tin mới.',
 'sections'=>[
 ['id'=>'tao-tai-khoan','title'=>'Tạo tài khoản và đăng nhập','steps'=>[
  ['t'=>'Mở trang Đăng ký','d'=>'Trên điện thoại: bấm '.$B('Tài khoản').' ở thanh dưới cùng → '.$B('Đăng ký miễn phí').'. Trên máy tính: bấm '.$B('Đăng ký').' ở góc trên bên phải.'],
  ['t'=>'Điền thông tin','list'=>['<b>Họ tên</b> và <b>Tên đăng nhập</b> (chữ không dấu, viết liền, ví dụ <code>nguyenvana</code>).','<b>Email</b> (để lấy lại mật khẩu khi quên) và <b>Mật khẩu</b> ít nhất 10 ký tự.','<b>Mục đích sử dụng</b>: chọn đúng vai trò của bạn (Khách tìm mua/thuê, Chủ nhà, Môi giới…). Có thể đổi lại sau.','Tích ô đồng ý điều khoản rồi bấm '.$B('Tạo tài khoản miễn phí').'.'],'img'=>'u-01-register.jpg','cap'=>'(1) Họ tên – (2) Mục đích sử dụng – (3) Nút tạo tài khoản'],
  ['t'=>'Đăng nhập những lần sau','d'=>'Nhập email (hoặc tên đăng nhập) và mật khẩu, bấm '.$B('Đăng nhập').'. Tích "Ghi nhớ đăng nhập" để không phải nhập lại.','img'=>'u-02-login.jpg','cap'=>'(4) Bấm "Quên mật khẩu?" nếu không nhớ mật khẩu'],
  ['t'=>'Quên mật khẩu','d'=>'Bấm '.$B('Quên mật khẩu?').' → nhập email hoặc tên đăng nhập → '.$B('Gửi link đặt lại mật khẩu').'. Mở email, bấm vào link và đặt mật khẩu mới. Không thấy email thì xem cả mục <b>Thư rác / Spam</b>.'],
 ],'tips'=>['Một số điện thoại/email chỉ nên dùng cho một tài khoản.','Không chia sẻ mật khẩu cho bất kỳ ai, kể cả người tự xưng là nhân viên NHADATVN.']],

 ['id'=>'tim-nha','title'=>'Tìm nhà nhanh từ trang chủ','steps'=>[
  ['t'=>'Chọn nhu cầu','d'=>'Bấm một nút màu: '.$B('Tất cả').', '.$B('Mua bán').' hoặc '.$B('Cho thuê').'. Danh sách tự lọc ngay.','img'=>'u-03-home.jpg','cap'=>'(1) Nút nhu cầu – (2) Ô tìm kiếm – (3) Bộ lọc'],
  ['t'=>'Gõ điều bạn muốn tìm','d'=>'Gõ tự nhiên như khi nói, ví dụ: <i>"nhà dưới 3 tỷ 2 phòng ngủ ở Tam Long"</i>, <i>"phòng trọ 2 triệu gần chợ"</i>, rồi bấm nút kính lúp màu cam. Hệ thống tự hiểu giá, số phòng và khu vực.'],
  ['t'=>'Lọc kỹ hơn bằng "Bộ lọc"','d'=>'Bấm '.$B('Bộ lọc').' để chọn Loại nhà đất, Tỉnh/thành, Phường/xã, khoảng giá, diện tích và cách sắp xếp. Chọn xong bấm nút kính lúp.','img'=>'u-04-filter.jpg'],
  ['t'=>'Hoặc bấm vào danh mục có sẵn','d'=>'Kéo xuống dưới: bấm '.$B('Nhà đất gần tôi').' để xem tin quanh vị trí bạn, hoặc bấm các ô '.$B('Nhà riêng').', '.$B('Căn hộ').', '.$B('Đất nền').'…','img'=>'u-05-home-tiles.jpg'],
 ]],

 ['id'=>'ket-qua','title'=>'Xem kết quả và nhận thông báo khi có tin mới','steps'=>[
  ['t'=>'Xem danh sách tin','d'=>'Kết quả hiện dạng thẻ có ảnh, giá, diện tích, khu vực. Bấm vào thẻ để xem chi tiết. Muốn bỏ điều kiện lọc thì bấm '.$B('Xóa lọc').'.','img'=>'u-06-results.jpg','cap'=>'(1) Đổi nhu cầu – (2) Nút nhận thông báo – (3) Bấm vào tin'],
  ['t'=>'Bật "Báo cho tôi khi có tin mới khớp"','d'=>'Bấm '.$B('🔔 Báo cho tôi khi có tin mới khớp').'. Từ nay, mỗi khi có tin mới đúng điều kiện bạn đang tìm, web sẽ báo cho bạn (cần đăng nhập).'],
  ['t'=>'Quản lý các tìm kiếm đã lưu','d'=>'Vào '.$B('Tài khoản').' → menu → '.$B('Tìm kiếm đã lưu').'. Bấm '.$B('Tắt').' ở tìm kiếm không cần nữa. Tối đa 10 tìm kiếm.','img'=>'u-18-savedsearch.jpg'],
 ]],

 ['id'=>'xem-tin','title'=>'Xem chi tiết một tin, lưu tin, chia sẻ','steps'=>[
  ['t'=>'Xem ảnh','d'=>'Vuốt ngang hoặc bấm mũi tên ‹ › để xem ảnh tiếp theo. Bấm ⛶ để xem toàn màn hình.','img'=>'u-07-detail-top.jpg','cap'=>'(1) Ảnh – (2) Lưu tin – (3) Chia sẻ'],
  ['t'=>'Lưu tin để xem lại sau','d'=>'Bấm '.$B('♡ Lưu tin').'. Tin đã lưu nằm trong mục '.$B('Đã lưu').' / '.$B('Tin đã lưu').'.'],
  ['t'=>'Chia sẻ cho người thân','d'=>'Bấm '.$B('↗ Chia sẻ').' → chọn Zalo, Facebook, Messenger… hoặc '.$B('Sao chép link').'.'],
  ['t'=>'Tính thử tiền trả góp (tin bán)','d'=>'Kéo xuống mục <b>Ước tính trả góp</b>, kéo thanh trượt số tiền trả trước, thời hạn vay và lãi suất để xem số tiền phải trả mỗi tháng. Đây chỉ là số tham khảo.','img'=>'u-09-loan.jpg'],
  ['t'=>'Báo tin sai / lừa đảo','d'=>'Thấy tin có dấu hiệu sai sự thật, bấm '.$B('⚑ Báo cáo tin sai sự thật / có dấu hiệu lừa đảo').' ở cuối phần mô tả.'],
 ]],

 ['id'=>'lien-he','title'=>'Liên hệ người đăng: hiện số, gọi, Zalo, nhắn tin','steps'=>[
  ['t'=>'Xem số điện thoại','d'=>'Trong khung <b>Liên hệ người đăng</b>, bấm '.$B('Hiện số').' để thấy đủ số điện thoại.','img'=>'u-08-contact.jpg','cap'=>'(1) Hiện số – (2) Nhắn tin cho người đăng'],
  ['t'=>'Gọi hoặc nhắn Zalo','d'=>'Trên điện thoại, thanh dưới cùng của tin luôn có '.$B('Gọi điện').', '.$B('Zalo').' và '.$B('Đặt lịch xem').'.','img'=>'u-10-mobilebar.jpg'],
  ['t'=>'Nhắn tin ngay trên web','d'=>'Bấm '.$B('💬 Nhắn tin cho người đăng').' (cần đăng nhập). Web có sẵn câu chào, bạn chỉ cần bấm '.$B('Gửi').'. Xem lại các cuộc trò chuyện ở mục '.$B('Tin nhắn').'.','img'=>'u-16-messages.jpg'],
  ['t'=>'Để lại số để người đăng gọi lại','d'=>'Mở khung '.$B('Để lại số, người đăng gọi lại').', điền họ tên, số điện thoại, yêu cầu rồi bấm '.$B('Gửi yêu cầu tư vấn').'.'],
 ],'tips'=>['<b>Không chuyển tiền đặt cọc khi chưa xem nhà</b> và chưa kiểm tra giấy tờ.','Hẹn xem nhà ở nơi công khai, nên đi cùng người thân.']],

 ['id'=>'gan-toi','title'=>'Tìm nhà đất gần vị trí của tôi','steps'=>[
  ['t'=>'Mở "Nhà đất gần tôi"','d'=>'Ở trang chủ bấm '.$B('Nhà đất gần tôi').' (hoặc menu '.$B('Gần tôi').').'],
  ['t'=>'Cho phép lấy vị trí','d'=>'Bấm '.$B('Dùng vị trí hiện tại').'. Điện thoại hỏi quyền vị trí thì bấm <b>Cho phép</b>. Vị trí của bạn không được lưu lại.','img'=>'u-11-near.jpg'],
  ['t'=>'Chọn bán kính và loại nhà','d'=>'Chọn bán kính 1–50 km, Mua bán / Cho thuê, loại nhà đất. Có thể chạm vào bản đồ để chọn chỗ khác.'],
 ]],

 ['id'=>'dang-nhu-cau','title'=>'Đăng nhu cầu tìm mua / thuê (để nhà tìm đến bạn)','intro'=>'Bạn chưa thấy nhà ưng ý? Đăng nhu cầu, hệ thống tự ghép các tin phù hợp và môi giới có thể gửi đề xuất (chỉ khi bạn cho phép).','steps'=>[
  ['t'=>'Mở trang đăng nhu cầu','d'=>'Ở trang chủ bấm '.$B('Đăng nhu cầu tìm mua / thuê').'.'],
  ['t'=>'Điền nhu cầu','list'=>['<b>Đang tìm gì?</b> Mua hay Thuê; loại bất động sản.','<b>Tỉnh/Thành</b> và Phường/Xã muốn ở. Muốn thêm khu vực bấm '.$B('+ Thêm khu vực').'.','Ngân sách, diện tích, số điện thoại liên hệ, ghi chú.'],'img'=>'u-12-request.jpg'],
  ['t'=>'Gửi','d'=>'Tích ô đồng ý (và ô cho phép môi giới gửi đề xuất nếu muốn) → bấm '.$B('Đăng nhu cầu và tìm nhà').'.','img'=>'u-13-request-submit.jpg'],
  ['t'=>'Xem nhà phù hợp và đề xuất','d'=>'Vào '.$B('Nhu cầu của tôi').': xem mục <b>Nhà đất phù hợp</b>; với đề xuất từ môi giới, bấm '.$B('Đồng ý liên hệ').' hoặc '.$B('Từ chối').'. Có thể '.$B('Sửa').', '.$B('Tạm dừng').' hoặc xóa nhu cầu.','img'=>'u-14-myreq.jpg'],
 ],'tips'=>['Số điện thoại của bạn chỉ hiện cho môi giới khi bạn bấm "Đồng ý liên hệ".']],

 ['id'=>'da-luu-thong-bao','title'=>'Tin đã lưu, thông báo và cài web lên điện thoại','steps'=>[
  ['t'=>'Xem tin đã lưu','d'=>'Bấm '.$B('Đã lưu').' (thanh dưới) hoặc '.$B('Tài khoản').' → '.$B('Tin đã lưu').'.','img'=>'u-17-saved.jpg'],
  ['t'=>'Xem thông báo','d'=>'Bấm biểu tượng chuông 🔔. Số đỏ là số thông báo chưa đọc. Bấm '.$B('Đánh dấu đã đọc').' khi đã xem.','img'=>'u-19-notify.jpg'],
  ['t'=>'Cài NHADATVN lên màn hình điện thoại','list'=>['<b>Android</b>: khi thấy khung "Cài NHADATVN lên điện thoại", bấm '.$B('Cài đặt').'.','<b>iPhone</b>: mở web bằng Safari → bấm nút Chia sẻ (ô vuông có mũi tên) → <b>Thêm vào MH chính</b>.','Bấm '.$B('Nhận tin mới').' (nút chuông nổi) và chọn <b>Cho phép</b> để nhận thông báo ngay cả khi không mở web.']],
  ['t'=>'Trang Tài khoản','d'=>'Mọi chức năng của bạn nằm trong '.$B('Tài khoản').' ở thanh dưới cùng.','img'=>'u-20-account.jpg'],
 ]],
]],

// ───────────────────────── CHỦ NHÀ / NGƯỜI ĐĂNG TIN ─────────────────────────
['id'=>'chu-nha','icon'=>'🏠','title'=>'Chủ nhà / người đăng tin','who'=>'Đăng bán, cho thuê nhà đất của bạn',
 'intro'=>'<b>Đăng tin miễn phí, không giới hạn số tin, tin không hết hạn.</b> Để chống tin rác, mỗi tài khoản đăng tối đa 20 tin mới trong 24 giờ.',
 'sections'=>[
 ['id'=>'mo-dang-tin','title'=>'Mở trang đăng tin','steps'=>[
  ['t'=>'Đăng nhập rồi bấm "Đăng tin"','d'=>'Bấm nút tròn màu cam '.$B('＋ Đăng tin').' ở giữa thanh dưới cùng (điện thoại) hoặc góc trên (máy tính). Hoặc vào '.$B('Tài khoản').' → ô '.$B('Đăng tin').'.','img'=>'o-01-account.jpg','cap'=>'(1) Đăng tin – (2) Tin của tôi'],
 ]],

 ['id'=>'dang-nhanh','title'=>'Cách nhanh nhất: dán nội dung tin có sẵn','intro'=>'Bạn đã có bài đăng (trên Zalo, Facebook, ghi chú…)? Chỉ cần dán vào, hệ thống tự điền giá, diện tích, khu vực, thổ cư, pháp lý…','steps'=>[
  ['t'=>'Dán nội dung','d'=>'Trên Zalo/Facebook: giữ ngón tay lên bài → <b>Sao chép</b>. Quay lại web, chạm vào ô <b>⚡ Tạo tin nhanh</b> → <b>Dán</b>. (Không cần dán link Facebook – Facebook không cho đọc tự động.)','img'=>'o-02-quick.jpg','cap'=>'(1) Ô dán nội dung – (2) Nút phân tích'],
  ['t'=>'Bấm "Phân tích & điền form"','d'=>'Chờ vài giây. Form bên dưới được điền sẵn. Muốn thêm ảnh ngay thì bấm '.$B('📷 Thêm ảnh').'.'],
  ['t'=>'Đọc khung vàng "Cần bạn kiểm tra lại"','d'=>'Đây là những chỗ hệ thống <b>chưa chắc chắn</b>. Ví dụ bài ghi "Hòa Long" nhưng không ghi tỉnh – có 2 nơi trùng tên: hãy <b>bấm chọn đúng nơi</b>. Giá viết tắt "1 tỷ 650" được hiểu là 1 tỷ 650 triệu – sai thì sửa ở bước Giá.','img'=>'o-03-result.jpg','cap'=>'(1) Danh sách cần kiểm tra – (2) Bấm để chọn đúng khu vực'],
  ['t'=>'Xem bảng kết quả','d'=>'Ô màu vàng có chữ ⚠ là thông tin còn thiếu, hãy bổ sung ở bước tương ứng. Số điện thoại chủ nhà trong bài được cất vào phần riêng tư, không hiện công khai.','img'=>'o-04-result2.jpg'],
 ]],

 ['id'=>'dang-5-buoc','title'=>'Kiểm tra 5 bước và gửi tin','intro'=>'Dù dán tin hay tự gõ, bạn đều đi qua 5 bước: <b>Cơ bản → Giá → Vị trí → Hình ảnh → Xem lại</b>. Bấm '.$B('Tiếp tục →').' để sang bước sau, '.$B('←').' để quay lại.','steps'=>[
  ['t'=>'Bước 1 – Cơ bản','d'=>'Kiểm tra <b>Tiêu đề</b> (8–180 ký tự, nên có loại nhà + khu vực), <b>Loại bất động sản</b>, <b>Nhu cầu</b> (Bán / Cho thuê) và <b>Mô tả</b>.','img'=>'o-05-step1.jpg','cap'=>'(1) Tiêu đề – (2) Nhu cầu – (3) Tiếp tục'],
  ['t'=>'Bước 2 – Giá và diện tích','d'=>'Gõ giá theo cách quen thuộc: <i>3 tỷ 200 triệu</i>, <i>950 triệu</i>, <i>5 triệu/tháng</i>. Dòng xanh "Giá đã nhận" cho biết web hiểu đúng chưa. Nhập diện tích (bắt buộc), ngang, dài, số phòng, thổ cư nếu có.','img'=>'o-06-step2.jpg'],
  ['t'=>'Bước 3 – Khu vực','d'=>'Chọn <b>Tỉnh/thành phố</b> rồi <b>Phường/xã</b> theo địa giới <b>mới</b> (sau sáp nhập 7/2025). Nhập địa chỉ, pháp lý.','img'=>'o-07-step3.jpg'],
  ['t'=>'Bước 3 – Ghim vị trí (không bắt buộc)','d'=>'Cách dễ nhất: mở Google Maps, giữ ngón tay vào miếng đất → <b>Chia sẻ</b> → <b>Sao chép đường liên kết</b>, rồi dán vào ô <b>Dán link Google Maps</b> và bấm '.$B('Định vị').'. Hoặc bấm '.$B('Vị trí điện thoại').' khi đang đứng tại nhà.','img'=>'o-08-map.jpg'],
  ['t'=>'Bước 4 – Hình ảnh','d'=>'Bấm '.$B('Chọn ảnh từ thiết bị').', chọn nhiều ảnh một lúc (tối đa 15). Ảnh số 1 là ảnh đại diện; dùng nút ← → dưới ảnh để đổi thứ tự. Web tự nén ảnh và tự che số điện thoại, tên web khác trong ảnh.','img'=>'o-09b-photos.jpg'],
  ['t'=>'Bước 5 – Xem lại và đăng','d'=>'Đọc lại toàn bộ thông tin. Đúng hết thì bấm '.$B('Đăng tin →').'. Tin được duyệt tự động và hiện trên web sau ít phút.','img'=>'o-10-review.jpg'],
 ],'tips'=>['Ảnh thật, rõ, chụp ban ngày giúp tin được xem nhiều hơn.','Không chụp sổ đỏ, CCCD lộ thông tin cá nhân. Nếu cần, dùng nút "Che thông tin" dưới ảnh.']],

 ['id'=>'quan-ly-tin','title'=>'Quản lý tin: sửa, ẩn, làm mới, đẩy tin, báo đã bán','steps'=>[
  ['t'=>'Mở "Tin của tôi"','d'=>'Vào '.$B('Tài khoản').' → '.$B('Tin của tôi').'. Các thẻ ở trên giúp xem theo trạng thái: '.$B('Hiển thị').', '.$B('Chờ duyệt').', '.$B('Tạm ẩn').', '.$B('Đã giao dịch').'… Ô tìm nhanh nhận mã tin, tiêu đề, khu vực.','img'=>'o-11-mylist.jpg','cap'=>'(1) Lọc theo trạng thái – (2) Nút ⋯ mở thao tác'],
  ['t'=>'Sửa tin','d'=>'Bấm '.$B('Sửa').' trên thẻ tin, sửa nội dung rồi bấm '.$B('Lưu thay đổi').'.'],
  ['t'=>'Các thao tác khác (nút ⋯)','list'=>[$B('Tạm ẩn').' / '.$B('Đăng lại').': ẩn tạm thời khi chưa muốn bán.',$B('Làm mới').': đưa tin lên đầu danh sách (miễn phí 1 lần / 7 ngày).',$B('Đẩy tin 48 giờ').': tin nằm ở vị trí nổi bật 48 giờ (dùng lượt đẩy).','Chọn '.$B('Đã bán').' / '.$B('Đã cho thuê').' rồi bấm '.$B('Đã giao dịch').' khi đã chốt.',$B('Xóa tin').': chuyển vào Thùng rác, có thể '.$B('Khôi phục').'.'],'img'=>'o-12-actions.jpg'],
  ['t'=>'Tin bị trả về "Cần sửa"','d'=>'Đọc dòng lý do màu đỏ trên thẻ tin, bấm '.$B('Sửa').' để chỉnh rồi lưu lại.'],
 ]],

 ['id'=>'goi-dich-vu','title'=>'Gói ưu tiên, lượt đẩy tin và cách thanh toán','intro'=>'Đăng tin luôn miễn phí. Gói trả phí giúp tin <b>được ưu tiên hiển thị</b>, có thêm lượt làm mới và lượt đẩy tin.','steps'=>[
  ['t'=>'Xem gói đang dùng','d'=>'Đầu trang '.$B('Tin của tôi').' có khung <b>Gói bạn đang dùng</b>: số tin đang hiển thị, lượt đẩy, lượt làm mới còn lại.','img'=>'o-13-plan.jpg'],
  ['t'=>'Chọn gói','d'=>'Bấm '.$B('Xem các gói').' → chọn gói phù hợp → '.$B('Đăng ký gói').' → '.$B('Xác nhận đăng ký').'.','img'=>'o-14-plans.jpg'],
  ['t'=>'Chuyển khoản','d'=>'Web hiện thông tin chuyển khoản và mã QR. Quét mã bằng ứng dụng ngân hàng hoặc bấm '.$B('Sao chép').' từng dòng. <b>Ghi đúng "Nội dung chuyển khoản"</b> để được kích hoạt nhanh. Quyền lợi có hiệu lực sau khi NHADATVN đối soát.'],
  ['t'=>'Mua lẻ lượt đẩy tin','d'=>'Vào '.$B('Tài khoản').' → '.$B('Đẩy tin').': chọn tin, chọn gói lượt rồi '.$B('Tạo đơn yêu cầu').'.','img'=>'o-15-boost.jpg'],
  ['t'=>'Theo dõi quyền lợi và đơn hàng','d'=>'Vào '.$B('Quyền lợi').' để xem hạn gói, đơn gần đây và link <b>Giới thiệu bạn bè – nhận 30 ngày</b>.','img'=>'o-16-benefits.jpg'],
 ]],

 ['id'=>'xac-thuc','title'=>'Xác thực tin (huy hiệu "Tin đã xác thực")','steps'=>[
  ['t'=>'Gửi yêu cầu xác thực','d'=>'Vào '.$B('Tài khoản').' → '.$B('Xác thực tin').' → chọn tin đã công khai → tích xác nhận → '.$B('Gửi yêu cầu xác thực').'. NHADATVN kiểm tra và gắn huy hiệu ✓ cho tin.','img'=>'o-17-verify.jpg'],
 ]],

 ['id'=>'gia-thi-truong','title'=>'Tham khảo giá thị trường trước khi đặt giá','steps'=>[
  ['t'=>'Tra cứu giá','d'=>'Vào menu '.$B('Giá thị trường').' (hoặc '.$B('Tài khoản').' → '.$B('Giá thị trường').'), chọn khu vực và loại nhà để xem giá chào bán, giá thuê tham khảo. Trên trang tin của bạn còn có mục <b>🔒 Chi tiết định giá (chỉ bạn thấy)</b>.','img'=>'o-18-market.jpg'],
 ],'tips'=>['Đây là giá chào trên tin đăng, không phải giá giao dịch thực tế.']],

 ['id'=>'ky-gui','title'=>'Ký gửi nhà đất cho NHADATVN','steps'=>[
  ['t'=>'Liên hệ NHADATVN','d'=>'Nhắn Zalo/Fanpage NHADATVN: muốn ký gửi bán hoặc cho thuê, kèm thông tin và ảnh nhà.'],
  ['t'=>'Nhận và đồng ý thỏa thuận ký gửi','d'=>'NHADATVN gửi thỏa thuận qua Zalo (ghi rõ mức phí và quyền lợi). Bạn đọc kỹ và xác nhận.'],
  ['t'=>'Tin được gắn huy hiệu','d'=>'Tin của bạn có nhãn <b>✓ Ký gửi NHADATVN</b>, được đội ngũ hỗ trợ dẫn khách.'],
 ]],
]],

// ───────────────────────── MÔI GIỚI ─────────────────────────
['id'=>'moi-gioi','icon'=>'💼','title'=>'Môi giới','who'=>'Quản lý giỏ hàng, khách hàng, đăng nhiều tin',
 'intro'=>'Môi giới dùng mọi chức năng của người đăng tin ở phần trên, cộng thêm bảng điều khiển, sổ khách hàng, chợ nhu cầu và đăng nhiều tin.',
 'sections'=>[
 ['id'=>'tro-thanh-moi-gioi','title'=>'Chuyển tài khoản sang "Môi giới"','steps'=>[
  ['t'=>'Khi đăng ký','d'=>'Ở ô <b>Mục đích sử dụng chính</b>, chọn <b>Môi giới</b>.'],
  ['t'=>'Nếu đã có tài khoản','d'=>'Vào '.$B('Tài khoản').' → '.$B('Hồ sơ & cài đặt').' → mục <b>Mục đích sử dụng tài khoản</b> → chọn <b>Môi giới</b> → '.$B('Lưu mục đích sử dụng').'. Trang Tài khoản sẽ chuyển thành <b>Tổng quan môi giới</b>.'],
 ],'tips'=>['Nhãn "✓ Môi giới xác thực" đi kèm gói Chuyên nghiệp / Văn phòng.']],

 ['id'=>'bang-dieu-khien','title'=>'Bảng điều khiển môi giới','steps'=>[
  ['t'=>'Xem số liệu nhanh','d'=>'Đầu trang có: Tổng tin, Đang hiển thị, Chờ duyệt, Khách quan tâm. Nút cam '.$B('+').' để đăng tin.','img'=>'m-01-dash.jpg'],
  ['t'=>'Lưới chức năng','d'=>'Các ô được chia nhóm: <b>Tin đăng</b> (Đăng tin, Tin của tôi, Thống kê, Xác thực, Sổ chủ nhà, Nhà trọ), <b>Khách hàng</b> (Khách liên hệ, Sổ khách mua/thuê, Chợ nhu cầu, Tin đã lưu), <b>Dự án</b>, <b>Gói & quảng bá</b>, <b>Tiện ích</b>.','img'=>'m-02-launcher.jpg'],
 ]],

 ['id'=>'khach-lien-he','title'=>'Khách liên hệ: chăm sóc và hẹn xem nhà','steps'=>[
  ['t'=>'Mở danh sách khách quan tâm','d'=>'Ở bảng điều khiển, kéo xuống mục <b>Khách hàng quan tâm</b> (hoặc ô '.$B('Khách liên hệ').'). Đây là khách đã để lại số trên tin của bạn.','img'=>'m-03-crm.jpg'],
  ['t'=>'Cập nhật tiến trình','d'=>'Với mỗi khách: chọn <b>Trạng thái</b> (Mới → Đang tư vấn → Đặt lịch → Đã giao dịch), đặt <b>Lịch hẹn xem nhà</b>, ghi chú nội bộ → '.$B('Lưu cập nhật').'.'],
 ]],

 ['id'=>'so-khach','title'=>'Sổ khách mua/thuê và gợi ý tin phù hợp','steps'=>[
  ['t'=>'Mở Sổ khách','d'=>'Bấm ô '.$B('Sổ khách mua/thuê').' → '.$B('+ Thêm khách').'.','img'=>'m-04-buyers.jpg'],
  ['t'=>'Nhập nhu cầu của khách','d'=>'Tên, số điện thoại, nhu cầu (mua/thuê), loại nhà, khu vực, khoảng giá, diện tích, ghi chú → tích ô xác nhận khách đồng ý → '.$B('Thêm khách hàng').'.','img'=>'m-05-addbuyer.jpg'],
  ['t'=>'Xem gợi ý từ giỏ hàng','d'=>'Mỗi khách có mục <b>Gợi ý từ giỏ hàng</b>: các tin của bạn khớp nhu cầu, để gửi ngay cho khách.'],
 ]],

 ['id'=>'cho-nhu-cau','title'=>'Chợ nhu cầu: gửi đề xuất cho khách đang tìm nhà','steps'=>[
  ['t'=>'Lọc nhu cầu','d'=>'Bấm ô '.$B('Chợ nhu cầu').', chọn tỉnh, phường, loại, nhu cầu → '.$B('Lọc nhu cầu').'.','img'=>'m-06-market.jpg'],
  ['t'=>'Gửi đề xuất','d'=>'Ở nhu cầu phù hợp: chọn tin trong giỏ hàng của bạn → '.$B('Gửi đề xuất').'. Mỗi đề xuất dùng 1 lượt kết nối; mỗi nhu cầu nhận tối đa 3 đề xuất. Số điện thoại khách chỉ hiện khi khách bấm "Đồng ý liên hệ".'],
 ]],

 ['id'=>'dang-nhieu-tin','title'=>'Đăng nhiều tin một lần','steps'=>[
  ['t'=>'Mở "Đăng nhiều tin"','d'=>'Vào '.$B('Tin của tôi').' → '.$B('Đăng nhiều tin').'. Chọn '.$B('📋 Dán nội dung').' hoặc '.$B('📄 Tải file Excel (CSV)').' (có file mẫu để tải).','img'=>'m-07-bulk.jpg'],
  ['t'=>'Dán các tin, cách nhau bằng dòng ---','d'=>'Mỗi tin là một đoạn; giữa hai tin gõ một dòng chỉ có <code>---</code>. Tối đa 50 tin mỗi lần → bấm '.$B('Tách tin & xem trước →').'.'],
  ['t'=>'Kiểm tra và đăng','d'=>'Điền giá trị mặc định cho ô còn thiếu, bỏ chọn tin không muốn đăng → '.$B('Đăng các tin đã chọn').'. Sau đó bấm '.$B('Tải ảnh & gửi duyệt').' ở từng tin để thêm ảnh.'],
 ]],

 ['id'=>'ho-so-moi-gioi','title'=>'Hồ sơ môi giới và thống kê tin','steps'=>[
  ['t'=>'Hồ sơ thương hiệu','d'=>'Vào '.$B('Hồ sơ môi giới').': tên thương hiệu, khu vực hoạt động, giới thiệu, số điện thoại công khai. Hồ sơ hiện ở trang công khai của bạn.','img'=>'m-08-profile.jpg'],
  ['t'=>'Thống kê','d'=>'Vào '.$B('Thống kê tin').' để xem lượt xem, lượt liên hệ của từng tin và biết tin nào cần sửa ảnh/giá.','img'=>'m-12-stats.jpg'],
 ]],

 ['id'=>'dang-ho','title'=>'Nhờ NHADATVN đăng hộ và mời bạn bè','steps'=>[
  ['t'=>'Bật "Đăng hộ"','d'=>'Vào '.$B('Quyền lợi').' (hoặc trang Đăng hộ), đọc điều khoản, tích ô đồng ý → '.$B('Bật đăng hộ').'. Sau đó gửi bài (nội dung + ảnh) qua Zalo cho NHADATVN, chúng tôi đăng lên <b>tài khoản của bạn</b>, hiện <b>số điện thoại của bạn</b>. Có thể '.$B('Tắt đăng hộ').' bất cứ lúc nào.','img'=>'m-10-dangho.jpg'],
  ['t'=>'Mời môi giới khác – nhận 30 ngày miễn phí','d'=>'Ở mục <b>Giới thiệu bạn bè</b>: bấm '.$B('Sao chép').' hoặc '.$B('Gửi Zalo').' để gửi link mời. Khi người được mời có 5 tin được duyệt, bạn được tặng 30 ngày gói Khởi đầu.','img'=>'m-09-invite.jpg'],
 ]],
]],

// ───────────────────────── CHỦ NHÀ TRỌ ─────────────────────────
['id'=>'chu-tro','icon'=>'🏢','title'=>'Chủ nhà trọ – Quản lý phòng trọ','who'=>'Phòng, khách thuê, điện nước, hóa đơn, tạm trú',
 'intro'=>'Quản lý nhà trọ <b>miễn phí</b> ngay trên điện thoại: theo dõi phòng trống, chốt điện nước, gửi hóa đơn có mã QR, giấy tờ tạm trú. Phòng trống được <b>tự đăng tin cho thuê</b>, có khách thì tự ẩn.',
 'sections'=>[
 ['id'=>'mo-nha-tro','title'=>'Mở Quản lý nhà trọ','steps'=>[
  ['t'=>'Vào từ trang Tài khoản','d'=>'Bấm '.$B('Tài khoản').' → ô '.$B('Nhà trọ').' (nhóm Tin đăng).','img'=>'rh-00-open.jpg'],
  ['t'=>'Làm quen các thẻ','d'=>'Thanh trên cùng chỉ có 4 thẻ: '.$B('Tổng quan').' · '.$B('Phòng').' · '.$B('Thu tiền').' (gồm Chốt điện nước, Hóa đơn, Gửi & nhắc nợ) · '.$B('Thêm').' (Khách thuê, Giấy tờ & tạm trú, Khu trọ & cài đặt). Trang Tổng quan cho biết tỷ lệ lấp đầy, tiền phải thu/đã thu/còn nợ trong tháng và các việc cần làm.','img'=>'rh-01-overview.jpg'],
 ]],

 ['id'=>'tao-khu-tro','title'=>'Bước 1: Tạo khu trọ và bảng giá điện nước','steps'=>[
  ['t'=>'Mở "Khu trọ & cài đặt"','d'=>'Lần đầu dùng, bấm '.$B('+ Tạo khu trọ').'. Về sau vào '.$B('Thêm').' → '.$B('Khu trọ & cài đặt').'. Có nhiều khu thì bấm '.$B('+ Khu mới').'.','img'=>'rh-02-building.jpg','cap'=>'(1) Chọn khu / thêm khu – (2) Tên khu trọ'],
  ['t'=>'Điền thông tin khu','list'=>['Tên khu trọ, tỉnh/thành, phường/xã, địa chỉ (hiện trên tin đăng).','<b>Giá điện</b> (đ/kWh), cách <b>tính nước</b> (theo đồng hồ m³ hoặc theo đầu người) và giá nước.','<b>Ngày chốt tiền</b> hằng tháng.','<b>Phí dịch vụ</b> (rác, wifi, gửi xe…): tên phí, số tiền, tính theo phòng hay theo người.','<b>Tài khoản nhận tiền</b>: mã ngân hàng, số tài khoản, tên chủ tài khoản – để in mã QR trên hóa đơn.','Thông tin chủ nhà (dùng cho hợp đồng, giấy tạm trú), mô tả và ảnh khu trọ.']],
  ['t'=>'Lưu','d'=>'Kéo xuống cuối, bấm '.$B('Lưu khu trọ').'.','img'=>'rh-03-building-save.jpg'],
 ]],

 ['id'=>'them-phong','title'=>'Bước 2: Thêm phòng','steps'=>[
  ['t'=>'Mở thẻ "Phòng"','d'=>'Mỗi phòng là một ô màu: xanh = đang thuê, xám = trống, tím = đã cọc… Lọc nhanh theo trạng thái ở trên. Ô có chữ đỏ "Nợ" là phòng còn nợ tiền.','img'=>'rh-04-rooms.jpg','cap'=>'(1) Thêm phòng – (2) Bấm vào phòng để xem chi tiết'],
  ['t'=>'Bấm "+ Thêm phòng"','list'=>['Tên/số phòng (vd 101). Muốn tạo nhiều phòng liền nhau, nhập <b>Số phòng tạo cùng lúc</b> (vd 5 → 101…105).','Tầng, diện tích, <b>giá thuê/tháng</b>, <b>tiền cọc</b>, số người tối đa.','<b>Chỉ số điện, nước hiện tại</b> (để tháng sau tính tiền).','Tiện ích, ảnh phòng.','Tích <b>"Tự đăng tin khi phòng trống"</b> để web tự đăng tin cho thuê.','Bấm '.$B('Thêm phòng').'.'],'img'=>'rh-05-addroom.jpg'],
 ]],

 ['id'=>'nhan-khach','title'=>'Bước 3: Nhận khách thuê vào phòng','steps'=>[
  ['t'=>'Bấm vào phòng trống','d'=>'Ở thẻ '.$B('Phòng').', bấm vào ô phòng trống. Trang phòng hiện khung <b>Nhận khách thuê</b>.','img'=>'rh-06-checkin.jpg'],
  ['t'=>'Điền thông tin','list'=>['Họ tên khách (bắt buộc), số điện thoại, số CCCD 12 số, ngày sinh, giới tính, nơi thường trú.','Số người ở, ngày vào ở, ngày hết hạn hợp đồng, giá thuê, tiền cọc đã nhận.','<b>Chỉ số điện, nước lúc vào</b>, biển số xe.']],
  ['t'=>'Bấm "Nhận khách – ẩn tin đăng"','d'=>'Phòng chuyển sang "Đang thuê" và tin cho thuê của phòng tự ẩn. Phòng đang sửa thì bấm '.$B('Đang sửa phòng (ẩn tin)').'.','img'=>'rh-07-checkin-btn.jpg'],
  ['t'=>'Khách mới cọc giữ chỗ, chưa vào ở','d'=>'Mở '.$B('🔒 Khách đã cọc giữ phòng (ẩn tin)').', ghi <b>tên khách, số điện thoại, tiền cọc giữ chỗ, giữ phòng đến ngày</b> → '.$B('Lưu giữ phòng').'. Tin đăng tự ẩn. Quá hạn mà khách chưa đến, trang Tổng quan sẽ nhắc. Khi khách đến ở, khung Nhận khách đã <b>điền sẵn</b> tên, số điện thoại và tiền cọc; khách không đến thì bấm '.$B('Hủy giữ phòng').'.','img'=>'rh-18-reserve.jpg'],
 ]],

 ['id'=>'giay-to','title'=>'Người ở, tạm trú và in giấy tờ','steps'=>[
  ['t'=>'In hợp đồng và giấy tạm trú','d'=>'Trong trang phòng đang thuê, bấm '.$B('🖨 Hợp đồng thuê').', '.$B('🖨 Tờ khai tạm trú CT01').' hoặc '.$B('🖨 Văn bản đồng ý cho tạm trú').'. Trang in mở ra, bấm '.$B('🖨 In / Lưu PDF').'. Muốn sửa ngày hết hạn, giá… bấm '.$B('Sửa hợp đồng / gia hạn').'.','img'=>'rh-08-room.jpg'],
  ['t'=>'Khai đủ người ở','d'=>'Mục <b>Người ở & tạm trú</b> nhắc khi phòng có nhiều người hơn số đã khai. Bấm '.$B('+ Thêm người ở').' để nhập từng người (họ tên, CCCD, ngày sinh, quan hệ…), đánh dấu <b>Đã khai báo</b> tạm trú kèm ngày khai.','img'=>'rh-09-occupants.jpg'],
  ['t'=>'Báo cáo cho công an khu vực','d'=>'Vào '.$B('Thêm').' → '.$B('Giấy tờ & tạm trú').': cho biết phòng nào thiếu giấy tờ, người nào chưa khai báo. Phía dưới có nút in <b>Danh sách người đang tạm trú</b>, <b>Người đã chuyển đi</b>, <b>Tờ khai CT01 trống</b> và '.$B('⬇ Xuất Excel (CSV)').'.','img'=>'rh-15-docs.jpg'],
 ],'tips'=>['Khai báo tạm trú có thể làm qua ứng dụng VNeID hoặc Cổng dịch vụ công Bộ Công an, hoặc nộp tờ khai CT01 tại công an phường/xã.']],

 ['id'=>'chot-dien-nuoc','title'=>'Hằng tháng: chốt điện nước và tạo hóa đơn','steps'=>[
  ['t'=>'Mở "Thu tiền" → "Chốt điện nước"','d'=>'Bấm thẻ '.$B('Thu tiền').' rồi chọn '.$B('⚡ Chốt điện nước').' (hoặc nút này ở Tổng quan). Kiểm tra <b>Tháng tính tiền</b> cho đúng.','img'=>'rh-11-readings.jpg','cap'=>'(1) Tháng tính tiền – (2) Ô chỉ số mới – (3) Tạo hóa đơn'],
  ['t'=>'Nhập chỉ số mới của từng phòng','d'=>'Ghi chỉ số trên đồng hồ vào ô <b>Điện</b>, <b>Nước</b> (số cũ hiện sẵn trong ngoặc). Để trống = giữ chỉ số cũ. Có phát sinh (sửa ống nước, giảm tiền…) thì nhập ở ô <b>Phát sinh (+/−)</b> kèm ghi chú. Thay đồng hồ mới thì tích ô "Thay đồng hồ".'],
  ['t'=>'Bấm "Tạo hóa đơn"','d'=>'Web tự tính tiền phòng + điện + nước + phí dịch vụ và tạo hóa đơn cho <b>tất cả phòng</b> đã nhập. Chỉ số nhỏ hơn số cũ sẽ bị chặn để tránh nhập nhầm.'],
 ]],

 ['id'=>'thu-tien','title'=>'Gửi hóa đơn cho khách và ghi nhận đã thu','steps'=>[
  ['t'=>'Mở "Thu tiền" → "Hóa đơn"','d'=>'Chọn '.$B('Phải thu').', '.$B('Đã thu').', '.$B('Còn nợ').' hoặc '.$B('Tất cả').'. Bấm vào một hóa đơn để mở.','img'=>'rh-12-invoices.jpg'],
  ['t'=>'Xem hóa đơn có mã QR','d'=>'Hóa đơn ghi rõ tiền phòng, điện cũ → mới, nước, từng loại phí, tổng cộng. Khách còn nợ tháng trước thì hóa đơn tự ghi thêm dòng <b>Nợ T../..</b> và <b>Tổng cần thanh toán</b>. Kèm <b>mã QR chuyển khoản</b> có sẵn số tiền (gồm cả nợ cũ) và nội dung.','img'=>'rh-13-invoice.jpg'],
  ['t'=>'Gửi cho khách qua Zalo','d'=>'Bấm '.$B('Sao chép gửi Zalo').' → bấm '.$B('Mở Zalo khách').' → dán vào tin nhắn. Khách mở link là thấy hóa đơn và mã QR, không cần tài khoản. Bấm '.$B('In').' nếu muốn in giấy.','img'=>'rh-14-pay.jpg','cap'=>'(1) Gửi Zalo – (2) Ghi nhận đã thu'],
  ['t'=>'Ghi nhận thanh toán','d'=>'Khách trả đủ: chọn hình thức (Tiền mặt/Chuyển khoản) → '.$B('Đã thu đủ …').'. Khách trả một phần: sửa số tiền → '.$B('Thu một phần').', phần còn lại vẫn hiện là nợ. Khách trả luôn nợ cũ: bấm '.$B('Thu tất cả …').' – web ghi đã thu cho tất cả hóa đơn còn nợ của khách, cũ trước.'],
 ],'tips'=>['Nhập sai chỉ số? Mở hóa đơn chưa thu → "Xóa hóa đơn (chốt lại chỉ số)" rồi chốt lại.','Mỗi thứ Hai web báo cho bạn tổng tiền còn nợ; hợp đồng sắp hết hạn được nhắc trước 7 ngày.']],

 ['id'=>'gui-nhac-no','title'=>'Gửi hóa đơn hàng loạt và nhắc nợ','steps'=>[
  ['t'=>'Mở "Thu tiền" → "Gửi & nhắc nợ"','d'=>'Mỗi khách còn nợ là một dòng, ghi rõ nợ tháng nào bao nhiêu; khách <b>quá hạn</b> (qua ngày chốt tiền) xếp lên đầu. Lọc nhanh '.$B('Quá hạn').' / '.$B('Trong hạn').'.','img'=>'rh-17-send.jpg','cap'=>'(1) Lọc quá hạn – (2) Nút gửi của từng khách'],
  ['t'=>'Gửi từng khách','list'=>[$B('📋 Gửi hóa đơn').': chép hóa đơn đầy đủ (gồm nợ cũ, link xem và mã QR) → bấm '.$B('💬 Zalo').' → dán vào tin nhắn.',$B('🔔 Nhắc nợ').': chép tin nhắn ngắn nhắc tổng tiền còn nợ.',$B('✉️ SMS').': mở sẵn tin nhắn điện thoại có nội dung nhắc nợ, chỉ cần bấm gửi.']],
  ['t'=>'Theo dõi đã gửi','d'=>'Dòng nào đã bấm gửi sẽ có dấu <b>✓ Đã gửi ngày giờ</b> (lưu trên máy đang dùng) để không gửi sót, không gửi trùng.'],
 ],'tips'=>['Vừa tạo hóa đơn xong, thông báo màu xanh có nút '.$B('📤 Gửi hóa đơn cho khách →').' để đi thẳng tới trang này.']],

 ['id'=>'tra-phong','title'=>'Khách trả phòng','steps'=>[
  ['t'=>'Khách báo trước','d'=>'Trong trang phòng, mở '.$B('Trả phòng').', nhập <b>Ngày dự kiến trả</b> → '.$B('Lưu ngày báo trả').'. Tin đăng tự đổi thành "Phòng trống từ ngày…" để tìm khách mới sớm.','img'=>'rh-10-checkout.jpg'],
  ['t'=>'Ngày khách dọn đi','d'=>'Nhập chỉ số điện, nước cuối; nếu có hư hỏng thì nhập <b>Khấu trừ hư hỏng</b> và lý do. Tích "Lập hóa đơn trả phòng" để tính tiền tháng cuối (có thể tính theo ngày ở). Chọn sau khi trả là "Phòng trống – tự đăng tin" hay "Cần sửa".'],
  ['t'=>'Web tự tính tiền hoàn cọc','d'=>'Bảng <b>quyết toán cọc</b> tự tính ngay khi bạn nhập: tiền cọc − nợ cũ chưa thu − hóa đơn trả phòng = <b>Hoàn lại cho khách</b>. Nếu cọc không đủ, bảng ghi <b>Khách còn phải trả thêm</b>. Để ô "Trừ các khoản còn nợ vào tiền cọc" được tích, web tự ghi các hóa đơn là "đã thu – trừ tiền cọc".','img'=>'rh-19-settle.jpg'],
  ['t'=>'Xác nhận và in biên bản','d'=>'Bấm '.$B('Xác nhận trả phòng').' → bấm '.$B('Xem hóa đơn trả phòng →').' và '.$B('In biên bản trả phòng →').' để hai bên ký.'],
 ]],

 ['id'=>'danh-sach-khach','title'=>'Danh sách khách thuê (đang ở và đã trả)','steps'=>[
  ['t'=>'Mở "Thêm" → "Khách thuê"','d'=>'Xem toàn bộ khách: tên, phòng, thời gian thuê, tiền cọc, trạng thái. Bấm vào khách để mở phòng; khách đã trả có nút '.$B('Biên bản trả phòng').'.','img'=>'rh-16-tenants.jpg'],
 ]],
]],
];
