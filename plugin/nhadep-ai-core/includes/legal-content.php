<?php
/** Nội dung các trang pháp lý & giới thiệu của NHADATVN.VN.
 * Các biến {CTY}, {MST}, {EMAIL}, {PHONE}, {WEB}, {DIACHI}, {ADDR}, {NGAY} được thay khi hiển thị.
 */
if(!defined('ABSPATH'))exit;
return [

/* ===================================================================== */
've-chung-toi'=>['Về chúng tôi',<<<'HTML'
<p class="ndlg-lead"><strong>NHADATVN.VN</strong> là kênh thông tin mua bán và cho thuê bất động sản, giúp người mua, người thuê tìm đúng nhà đất nhanh hơn, và giúp chủ nhà, môi giới, chủ đầu tư đưa thông tin đến đúng khách hàng.</p>

<h2>Sứ mệnh</h2>
<p>Thị trường nhà đất có rất nhiều thông tin nhưng không phải lúc nào cũng rõ ràng. NHADATVN.VN được xây dựng để mỗi tin đăng đều <strong>dễ đọc, dễ so sánh và có thể kiểm tra</strong>: giá rõ ràng, diện tích, pháp lý, vị trí trên bản đồ và các tiện ích xung quanh được trình bày nhất quán.</p>

<h2>Chúng tôi mang đến điều gì</h2>
<h3>Cho người mua và người thuê</h3>
<ul>
<li><strong>Tìm kiếm theo khu vực mới:</strong> danh mục 34 tỉnh, thành phố và phường, xã theo đơn vị hành chính sau sắp xếp năm 2025.</li>
<li><strong>Nhà đất gần tôi:</strong> xem tin đăng quanh vị trí hiện tại, sắp xếp theo khoảng cách.</li>
<li><strong>Giá thị trường tham khảo:</strong> giá chào bán và giá thuê trung vị theo khu vực và loại bất động sản, tính từ các tin đang đăng.</li>
<li><strong>Địa điểm xung quanh:</strong> UBND, trường học, bệnh viện, chợ, ngân hàng gần mỗi bất động sản.</li>
<li><strong>Đăng nhu cầu tìm mua, tìm thuê:</strong> hệ thống tự ghép với các tin phù hợp và thông báo cho bạn.</li>
<li><strong>Thông báo tức thì</strong> khi có tin mới phù hợp với khu vực bạn quan tâm.</li>
</ul>
<h3>Cho chủ nhà, môi giới và chủ đầu tư</h3>
<ul>
<li>Đăng tin nhanh: dán nội dung tin, hệ thống tự nhận diện loại nhà đất, khu vực, diện tích, giá, pháp lý.</li>
<li>Ghim vị trí bằng đường link Google Maps, tải ảnh thực tế, quản lý tin đăng như một ứng dụng.</li>
<li>Trang dự án với bảng giá, chính sách bán hàng, tiến độ, mặt bằng và form nhận khách quan tâm.</li>
<li><strong>Quản lý nhà trọ miễn phí:</strong> phòng, khách thuê, điện nước, hóa đơn kèm mã QR chuyển khoản; tự đăng tin khi phòng trống và tự ẩn tin khi đã có người thuê.</li>
<li>Thống kê lượt xem, khách liên hệ, các gói tin VIP và đẩy tin.</li>
</ul>

<h2>Nguyên tắc hoạt động</h2>
<ul>
<li><strong>Minh bạch:</strong> tin đăng được kiểm duyệt trước khi hiển thị; giá tham khảo luôn ghi rõ nguồn và cách tính.</li>
<li><strong>Tôn trọng quyền riêng tư:</strong> số điện thoại riêng của chủ nhà cung cấp cho môi giới được lưu ở chế độ riêng tư, không hiển thị công khai; vị trí của bạn khi dùng tính năng “Gần tôi” không được lưu lại.</li>
<li><strong>Không thay mặt các bên giao dịch:</strong> NHADATVN.VN là nơi cung cấp thông tin, không phải bên mua, bên bán hay bên nhận đặt cọc.</li>
</ul>

<h2>Đơn vị chủ quản</h2>
<div class="ndlg-company">
<p><strong>{CTY}</strong></p>
<p>Mã số thuế / Mã số doanh nghiệp: <strong>{MST}</strong></p>
{DIACHI}
<p>Website: <a href="{WEB}">nhadatvn.vn</a></p>
<p>Email: <a href="mailto:{EMAIL}">{EMAIL}</a></p>
<p>Điện thoại / Zalo: <a href="tel:{PHONE_RAW}">{PHONE}</a></p>
</div>
<p>{CTY} đồng thời là đơn vị thiết kế, phát triển và vận hành nền tảng NHADATVN.VN.</p>

<h2>Liên hệ hợp tác</h2>
<p>Chúng tôi luôn sẵn sàng hợp tác với các sàn giao dịch, văn phòng môi giới, chủ đầu tư và đơn vị dịch vụ nhà đất (pháp lý, vay vốn, thiết kế, xây dựng, vận chuyển…). Vui lòng gửi thông tin qua trang <a href="/hop-tac-dich-vu/">Đăng ký hợp tác</a> hoặc liên hệ trực tiếp qua email, điện thoại ở trên.</p>
HTML],

/* ===================================================================== */
'quy-che-hoat-dong'=>['Quy chế hoạt động',<<<'HTML'
<p class="ndlg-lead">Quy chế này quy định quyền, nghĩa vụ của Ban quản lý website NHADATVN.VN và của mọi tổ chức, cá nhân tham gia sử dụng website; được xây dựng theo quy định của pháp luật về thương mại điện tử, kinh doanh bất động sản, bảo vệ quyền lợi người tiêu dùng và bảo vệ dữ liệu cá nhân.</p>

<h2>1. Nguyên tắc chung</h2>
<ol>
<li>Website NHADATVN.VN (sau đây gọi là “Website”) do <strong>{CTY}</strong> (mã số thuế {MST}, sau đây gọi là “Ban quản lý” hoặc “Chúng tôi”) sở hữu, thiết kế và vận hành.</li>
<li>Website là kênh cung cấp thông tin về bất động sản đang được mua bán, cho thuê, chuyển nhượng; nơi người đăng tin giới thiệu bất động sản và người có nhu cầu tìm kiếm, liên hệ với người đăng tin.</li>
<li><strong>Ban quản lý không phải là một bên trong giao dịch</strong> mua bán, cho thuê, đặt cọc giữa người đăng tin và khách hàng; không thu hộ, giữ hộ tiền đặt cọc hay tiền thanh toán của các bên.</li>
<li>Thành viên tham gia Website phải tuân thủ Quy chế này, <a href="/quy-che-dang-tin/">Quy chế đăng tin</a>, <a href="/dieu-khoan-thoa-thuan/">Điều khoản thỏa thuận</a>, <a href="/chinh-sach-bao-mat/">Chính sách bảo mật</a> và quy định của pháp luật Việt Nam.</li>
</ol>

<h2>2. Giải thích từ ngữ</h2>
<ul>
<li><strong>Thành viên:</strong> tổ chức, cá nhân đã đăng ký tài khoản trên Website, gồm: người dùng thông thường, chủ nhà (chính chủ), môi giới bất động sản, chủ đầu tư/đơn vị phân phối dự án, đối tác dịch vụ.</li>
<li><strong>Người đăng tin:</strong> Thành viên đăng thông tin giới thiệu bất động sản, dự án hoặc dịch vụ.</li>
<li><strong>Khách hàng:</strong> người xem tin, đăng nhu cầu, gửi liên hệ hoặc giao dịch với Người đăng tin.</li>
<li><strong>Tin đăng:</strong> nội dung giới thiệu bất động sản gồm tiêu đề, mô tả, giá, diện tích, vị trí, hình ảnh, thông tin pháp lý và thông tin liên hệ.</li>
<li><strong>Dịch vụ có phí:</strong> gói tin VIP, đẩy tin, gói thành viên môi giới, quảng bá dự án, quảng cáo đối tác và các dịch vụ khác được công bố trên Website.</li>
</ul>

<h2>3. Quy trình hoạt động</h2>
<h3>3.1. Đối với người đăng tin</h3>
<ol>
<li>Đăng ký tài khoản bằng số điện thoại hoặc email; cập nhật hồ sơ (họ tên, số điện thoại liên hệ, vai trò chủ nhà/môi giới).</li>
<li>Tạo tin đăng theo mẫu, hoặc dùng chức năng “Nhập tin nhanh” để hệ thống tự điền thông tin; người đăng có trách nhiệm kiểm tra lại toàn bộ nội dung trước khi gửi.</li>
<li>Tin đăng được chuyển sang trạng thái <strong>Chờ duyệt</strong>. Ban quản lý kiểm duyệt trong giờ hành chính, thông thường trong vòng 24 giờ làm việc.</li>
<li>Tin đạt yêu cầu được hiển thị công khai; tin chưa đạt sẽ được thông báo lý do để người đăng chỉnh sửa.</li>
<li>Người đăng có thể sửa, tạm ẩn, gia hạn, đánh dấu đã giao dịch hoặc xóa tin trong trang quản lý tin.</li>
</ol>
<h3>3.2. Đối với khách hàng</h3>
<ol>
<li>Tìm kiếm theo khu vực, loại bất động sản, giá, diện tích; xem trên bản đồ hoặc dùng chức năng “Gần tôi”.</li>
<li>Liên hệ trực tiếp với người đăng tin qua điện thoại, Zalo hoặc form liên hệ.</li>
<li>Tự kiểm tra pháp lý, hiện trạng bất động sản, tư cách của người bán/cho thuê trước khi đặt cọc hoặc ký kết hợp đồng.</li>
<li>Có thể đăng nhu cầu tìm mua/thuê để nhận thông báo khi có tin phù hợp.</li>
</ol>
<h3>3.3. Đối với dịch vụ có phí</h3>
<ol>
<li>Thành viên chọn gói dịch vụ, xem rõ giá, thời hạn và quyền lợi trước khi đặt mua.</li>
<li>Thanh toán bằng chuyển khoản ngân hàng theo thông tin và mã QR hiển thị trên đơn hàng. Website không thu thập, không lưu trữ thông tin thẻ ngân hàng.</li>
<li>Dịch vụ được kích hoạt sau khi Ban quản lý xác nhận đã nhận thanh toán. Chính sách hoàn tiền được quy định tại <a href="/dieu-khoan-thoa-thuan/">Điều khoản thỏa thuận</a>.</li>
</ol>

<h2>4. Quyền và nghĩa vụ của Ban quản lý</h2>
<h3>Quyền</h3>
<ul>
<li>Kiểm duyệt, yêu cầu chỉnh sửa, từ chối, tạm ẩn hoặc gỡ bỏ tin đăng vi phạm Quy chế hoặc pháp luật mà không cần báo trước trong trường hợp khẩn cấp (lừa đảo, giả mạo, vi phạm pháp luật).</li>
<li>Tạm khóa hoặc chấm dứt tài khoản vi phạm nhiều lần hoặc vi phạm nghiêm trọng.</li>
<li>Thu phí các dịch vụ có phí theo bảng giá công bố; điều chỉnh bảng giá với thông báo trước trên Website.</li>
<li>Sửa đổi Quy chế; nội dung sửa đổi có hiệu lực kể từ ngày đăng tải.</li>
</ul>
<h3>Nghĩa vụ</h3>
<ul>
<li>Duy trì hoạt động ổn định của Website; khắc phục sự cố kỹ thuật trong thời gian sớm nhất.</li>
<li>Công bố công khai Quy chế, bảng giá dịch vụ, cơ chế giải quyết khiếu nại.</li>
<li>Bảo vệ thông tin cá nhân của thành viên theo <a href="/chinh-sach-bao-mat/">Chính sách bảo mật</a>.</li>
<li>Tiếp nhận, xử lý phản ánh, khiếu nại theo <a href="/giai-quyet-khieu-nai/">Quy trình giải quyết khiếu nại</a>; phối hợp với cơ quan nhà nước có thẩm quyền khi được yêu cầu.</li>
<li>Áp dụng biện pháp kỹ thuật và nghiệp vụ để phát hiện, ngăn chặn tin đăng lừa đảo, giả mạo, trùng lặp.</li>
</ul>

<h2>5. Quyền và nghĩa vụ của Người đăng tin</h2>
<h3>Quyền</h3>
<ul>
<li>Đăng, quản lý tin đăng; sử dụng các công cụ miễn phí và dịch vụ có phí theo quy định.</li>
<li>Nhận thông tin khách hàng quan tâm, thống kê hiệu quả tin đăng.</li>
<li>Được giải thích lý do khi tin bị từ chối hoặc gỡ bỏ; được khiếu nại theo quy trình.</li>
</ul>
<h3>Nghĩa vụ</h3>
<ul>
<li>Cung cấp thông tin <strong>trung thực, chính xác, đầy đủ</strong> về bất động sản: vị trí, diện tích, giá, tình trạng pháp lý, hiện trạng, các hạn chế (quy hoạch, tranh chấp, thế chấp…) nếu có.</li>
<li>Chỉ đăng bất động sản mà mình là chủ sở hữu, người sử dụng hợp pháp, hoặc được chủ sở hữu ủy quyền/đồng ý giới thiệu.</li>
<li>Đối với môi giới bất động sản: tuân thủ điều kiện hành nghề môi giới theo Luật Kinh doanh bất động sản và văn bản hướng dẫn; không thu tiền đặt cọc, tiền thanh toán thay chủ nhà khi không được ủy quyền hợp pháp.</li>
<li>Đối với chủ đầu tư, đơn vị phân phối dự án: chỉ giới thiệu, nhận đặt chỗ/đặt cọc đối với dự án đủ điều kiện kinh doanh theo quy định; công khai thông tin dự án theo Luật Kinh doanh bất động sản.</li>
<li>Che các thông tin cá nhân (số CCCD, ngày sinh, địa chỉ thường trú, mã vạch) khi đăng ảnh giấy tờ pháp lý.</li>
<li>Tự chịu trách nhiệm trước pháp luật về nội dung tin đăng và các giao dịch phát sinh.</li>
</ul>

<h2>6. Quyền và nghĩa vụ của Khách hàng</h2>
<ul>
<li>Được xem miễn phí tin đăng, liên hệ người đăng tin, sử dụng công cụ tìm kiếm, bản đồ, giá tham khảo.</li>
<li>Được phản ánh tin sai sự thật, có dấu hiệu lừa đảo bằng nút <strong>Báo cáo tin</strong> hoặc qua các kênh liên hệ.</li>
<li>Có trách nhiệm tự thẩm định thông tin, pháp lý và hiện trạng trước khi giao dịch; chỉ đặt cọc, thanh toán khi đã xác minh rõ người nhận tiền là chủ sở hữu hoặc người được ủy quyền hợp pháp, có văn bản thỏa thuận rõ ràng.</li>
<li>Không sử dụng thông tin liên hệ thu thập từ Website để quấy rối, gửi tin nhắn rác hoặc mục đích trái pháp luật.</li>
</ul>

<h2>7. Các hành vi bị cấm</h2>
<ul>
<li>Đăng tin giả, tin ảo, giá ảo, sai vị trí, dùng ảnh không phải của bất động sản được giới thiệu nhằm thu hút khách.</li>
<li>Đăng bất động sản không đủ điều kiện đưa vào kinh doanh, đất thuộc diện cấm chuyển nhượng, dự án chưa đủ điều kiện huy động vốn nhưng quảng cáo nhận cọc.</li>
<li>Lừa đảo, chiếm đoạt tiền đặt cọc, giả mạo danh nghĩa chủ nhà, cơ quan nhà nước, ngân hàng hoặc Ban quản lý.</li>
<li>Đăng nội dung vi phạm thuần phong mỹ tục, xâm phạm quyền sở hữu trí tuệ, quyền riêng tư, danh dự của người khác.</li>
<li>Thu thập dữ liệu tự động (cào dữ liệu), can thiệp, tấn công hệ thống, tạo tài khoản ảo, spam tin trùng lặp.</li>
</ul>

<h2>8. Xử lý vi phạm</h2>
<p>Tùy mức độ, Ban quản lý áp dụng một hoặc nhiều biện pháp: nhắc nhở; yêu cầu chỉnh sửa; tạm ẩn hoặc gỡ tin; tạm khóa tài khoản từ 7 đến 30 ngày; khóa vĩnh viễn tài khoản; không hoàn phí dịch vụ đã sử dụng cho tin vi phạm; cung cấp thông tin cho cơ quan có thẩm quyền đối với hành vi có dấu hiệu vi phạm pháp luật.</p>

<h2>9. Cơ chế kiểm duyệt và an toàn giao dịch</h2>
<ul>
<li>Mọi tin đăng mới và tin đã sửa đều qua kiểm duyệt trước khi hiển thị: hệ thống kiểm duyệt tự động theo <a href="/quy-che-dang-tin/">Quy chế đăng tin</a> (mục 6), tin có dấu hiệu bất thường được Ban quản lý duyệt thủ công; tất cả tin vẫn được hậu kiểm.</li>
<li>Hệ thống tự phát hiện tin trùng lặp, số điện thoại bị báo cáo nhiều lần và nội dung có dấu hiệu bất thường.</li>
<li>Khuyến cáo khách hàng: <strong>không chuyển tiền đặt cọc khi chưa xem trực tiếp bất động sản và giấy tờ gốc</strong>; công chứng, chứng thực hợp đồng theo quy định; cảnh giác với yêu cầu chuyển khoản gấp, giá rẻ bất thường.</li>
</ul>

<h2>10. Giải quyết tranh chấp</h2>
<p>Tranh chấp giữa Người đăng tin và Khách hàng do các bên tự thương lượng, hòa giải. Ban quản lý hỗ trợ cung cấp thông tin tin đăng, lịch sử liên hệ trong phạm vi pháp luật cho phép. Tranh chấp không tự giải quyết được sẽ được đưa ra cơ quan có thẩm quyền theo quy định. Chi tiết tại <a href="/giai-quyet-khieu-nai/">Giải quyết khiếu nại</a>.</p>

<h2>11. Hiệu lực</h2>
<p>Quy chế có hiệu lực từ ngày {NGAY}. Ban quản lý có thể sửa đổi Quy chế; phiên bản mới được đăng tải trên trang này và có hiệu lực kể từ ngày đăng. Việc thành viên tiếp tục sử dụng Website sau thời điểm đó được hiểu là đồng ý với nội dung sửa đổi.</p>
HTML],

/* ===================================================================== */
'quy-che-dang-tin'=>['Quy chế đăng tin',<<<'HTML'
<p class="ndlg-lead">Để tin đăng được duyệt nhanh và tiếp cận đúng khách hàng, vui lòng đọc kỹ các quy định dưới đây trước khi đăng tin trên NHADATVN.VN.</p>

<h2>1. Ai được đăng tin</h2>
<ul>
<li><strong>Chủ nhà (chính chủ):</strong> chủ sở hữu, người sử dụng hợp pháp hoặc người được chủ sở hữu ủy quyền.</li>
<li><strong>Môi giới bất động sản:</strong> đăng tin khi được chủ nhà đồng ý giới thiệu; chịu trách nhiệm về điều kiện hành nghề theo quy định.</li>
<li><strong>Chủ đầu tư, đơn vị phân phối:</strong> đăng dự án đủ điều kiện kinh doanh theo Luật Kinh doanh bất động sản.</li>
</ul>

<h2>2. Yêu cầu bắt buộc của một tin đăng</h2>
<table class="ndlg-table">
<thead><tr><th>Thông tin</th><th>Yêu cầu</th></tr></thead>
<tbody>
<tr><td>Tiêu đề</td><td>Từ 15 đến 150 ký tự, nêu rõ loại bất động sản, khu vực; viết hoa đúng quy tắc, không viết hoa toàn bộ, không chèn ký tự đặc biệt, biểu tượng quá mức (!!!, ***), không ghi số điện thoại trong tiêu đề.</td></tr>
<tr><td>Nhu cầu &amp; loại BĐS</td><td>Chọn đúng: Bán / Cho thuê; nhà riêng, căn hộ, đất thổ cư, đất nông nghiệp, phòng trọ…</td></tr>
<tr><td>Khu vực</td><td>Bắt buộc chọn tỉnh/thành phố <strong>và phường/xã</strong> theo đơn vị hành chính hiện hành; địa chỉ cụ thể nếu có.</td></tr>
<tr><td>Diện tích</td><td>Diện tích thực tế hoặc theo giấy tờ (m²); ghi rõ chiều ngang, chiều dài nếu biết.</td></tr>
<tr><td>Giá</td><td>Giá thật mong muốn giao dịch. Cho thuê ghi giá theo tháng. Có thể chọn “Thỏa thuận” nhưng không được ghi giá ảo (ví dụ 1 đồng, 1 tỷ cho mọi tin) để thu hút lượt xem.</td></tr>
<tr><td>Pháp lý</td><td>Ghi đúng loại giấy tờ: sổ hồng/sổ đỏ riêng, sổ chung, hợp đồng mua bán, giấy tay, đang chờ sổ… Không ghi “sổ hồng riêng” nếu chưa có.</td></tr>
<tr><td>Mô tả</td><td>Từ 80 ký tự trở lên, không trùng tiêu đề, mô tả đúng hiện trạng: kết cấu, hướng, đường vào, tiện ích, các hạn chế nếu có (quy hoạch, lộ giới, thế chấp).</td></tr>
<tr><td>Hình ảnh</td><td>Ít nhất 1 ảnh (khuyến khích từ 5 ảnh) chụp thực tế của chính bất động sản; không dùng ảnh mạng, ảnh phối cảnh cho nhà có sẵn mà không ghi chú.</td></tr>
<tr><td>Liên hệ</td><td>Số điện thoại liên lạc được; tên người liên hệ.</td></tr>
<tr><td>Lời lẽ &amp; đường link</td><td>Ngôn ngữ lịch sự; không dùng từ ngữ thô tục, xúc phạm cá nhân, tổ chức. Được dẫn link sang website khác (video, tài liệu dự án…) nhưng không dùng link rút gọn (bit.ly, tinyurl…) và không chèn quá 5 link trong một tin.</td></tr>
</tbody>
</table>

<h2>3. Quy định về hình ảnh và giấy tờ</h2>
<ul>
<li>Ảnh rõ nét, đúng bất động sản; ưu tiên ảnh ngang; tối đa theo giới hạn của gói tin.</li>
<li>Không chèn số điện thoại, logo, đường link, chữ quảng cáo khác lên ảnh. Khi chọn ảnh, hệ thống <strong>tự nhận diện và làm mờ</strong> số điện thoại, tên website khác in trên ảnh ngay trên máy của bạn (ảnh không gửi cho bên thứ ba); bạn có thể bấm vào ảnh để xem lại hoặc che thêm. Ảnh mang logo, watermark của website khác có thể bị Ban quản lý làm mờ hoặc gỡ.</li>
<li><strong>Khi đăng ảnh sổ đỏ/sổ hồng hoặc giấy tờ:</strong> bắt buộc che <strong>họ tên, số CCCD/CMND, ngày sinh, địa chỉ thường trú</strong> của chủ sở hữu và mã QR/mã vạch (nếu có). Không dùng ảnh giấy tờ làm ảnh đại diện của tin. Khi chọn ảnh, bấm nút <strong>🛡 Che thông tin</strong> để kéo khung làm mờ ngay trên điện thoại/máy tính – ảnh gốc chưa che không được gửi lên máy chủ; với ảnh đã đăng, dùng mục “Che thông tin trên ảnh đã đăng” trong trang sửa tin. Ảnh đánh dấu là giấy tờ không được dùng làm ảnh bìa. Ban quản lý có quyền làm mờ hoặc gỡ ảnh giấy tờ chưa che thông tin cá nhân để bảo vệ chủ nhà.</li>
<li>Không đăng ảnh có người không đồng ý xuất hiện, ảnh có nội dung phản cảm.</li>
</ul>

<h2>4. Vị trí trên bản đồ</h2>
<ul>
<li>Nên ghim vị trí bằng đường link Google Maps hoặc chạm trên bản đồ. Tin có vị trí sẽ xuất hiện trên bản đồ, trong tính năng “Gần tôi” và có danh sách địa điểm xung quanh.</li>
<li>Vị trí phải đúng khu vực của bất động sản. Nếu không muốn công khai chính xác, có thể ghim ở đầu hẻm/đường gần nhất.</li>
<li>Số tờ, số thửa chỉ dùng để Ban quản lý đối chiếu nội bộ, không hiển thị công khai.</li>
</ul>

<h2>5. Các trường hợp tin bị từ chối hoặc gỡ bỏ</h2>
<ul>
<li>Sai loại, sai khu vực, sai giá, sai diện tích, sai pháp lý so với thực tế.</li>
<li>Tin trùng: cùng một bất động sản đăng nhiều lần (kể cả từ nhiều tài khoản) – chỉ giữ một tin; muốn tin lên đầu, hãy dùng chức năng đẩy tin.</li>
<li>Bất động sản đã bán/đã cho thuê nhưng không cập nhật trạng thái.</li>
<li>Nội dung sao chép từ website khác mà không có quyền sử dụng.</li>
<li>Tin quảng cáo dịch vụ không liên quan, tuyển dụng, cho vay, hoặc nội dung vi phạm pháp luật.</li>
<li>Có dấu hiệu lừa đảo, giá rẻ bất thường kèm yêu cầu đặt cọc gấp, giả danh chính chủ.</li>
</ul>

<h2>6. Duyệt tin tự động</h2>
<p>Ngay khi tin được gửi (đăng mới, sửa tin hoặc đăng nhiều tin một lần), hệ thống tự kiểm tra theo các yêu cầu tại mục 2 và mục 5:</p>
<ul>
<li><strong>Đạt yêu cầu:</strong> tin được công khai ngay, người đăng nhận thông báo “Tin đã được duyệt tự động”.</li>
<li><strong>Thiếu hoặc sai thông tin</strong> (thiếu ảnh, thiếu phường/xã, giá thiếu đơn vị, mô tả quá ngắn, tiêu đề viết hoa toàn bộ, tin trùng, từ ngữ thô tục…): tin chuyển về trạng thái “Cần chỉnh sửa” kèm danh sách từng điểm cần sửa. Sửa và gửi lại, tin được kiểm tra lại ngay. Tin đang “Cần chỉnh sửa” không tính vào hạn mức tin của gói.</li>
<li><strong>Cần người kiểm tra</strong> (giá trên m² bất thường, link rút gọn, nội dung có dấu hiệu không liên quan bất động sản…): tin được giữ ở trạng thái “Chờ duyệt” để Ban quản lý xem xét, thường trong giờ làm việc.</li>
</ul>
<p>Duyệt tự động không thay thế trách nhiệm của người đăng về tính chính xác của thông tin. Ban quản lý vẫn hậu kiểm và có quyền ẩn, gỡ tin vi phạm phát hiện sau khi đã duyệt, kể cả hình ảnh giấy tờ chưa che thông tin cá nhân.</p>

<h2>7. Thứ tự hiển thị và tin chất lượng</h2>
<ul>
<li>Khi sắp xếp “Mới nhất”, thứ tự là: tin đang được đẩy, tin VIP, sau đó theo thời gian đăng/làm mới có cộng điểm chất lượng.</li>
<li>Mỗi tin có <strong>điểm chất lượng từ 0 đến 100</strong> dựa trên: số ảnh thực tế (đủ 5 ảnh), vị trí trên bản đồ, thông tin pháp lý, mô tả chi tiết (từ 300 ký tự), phường/xã, địa chỉ và kích thước/số phòng. Tin điểm cao được ưu tiên tương đương đăng mới hơn tối đa 7 ngày, không cần trả thêm phí.</li>
<li>Tin từ 70 điểm có nhãn <strong>“✓ Tin chất lượng”</strong>. Điểm và gợi ý cải thiện hiển thị trong mục <a href="/tin-cua-toi/">Tin của tôi</a>.</li>
<li>Nhãn “✓ Môi giới xác thực” và “★ Thành viên sáng lập” thể hiện quyền lợi của gói dịch vụ đang dùng, không phải xác nhận của Ban quản lý về bất động sản trong tin.</li>
</ul>

<h2>8. Đăng nhiều tin một lần</h2>
<p>Người đăng có thể <a href="/dang-nhieu-tin/">đăng tối đa 50 tin mỗi lần</a> bằng cách dán nội dung hoặc tải file CSV. Mỗi tin vẫn phải đáp ứng đầy đủ Quy chế này và được kiểm duyệt riêng; tin vượt hạn mức gói được lưu nháp. Người đăng chỉ đăng nội dung mình có quyền sử dụng và kiểm tra lại thông tin được hệ thống tự tách trước khi gửi.</p>

<h2>9. Thời gian hiển thị và gia hạn</h2>
<ul>
<li>Tin thường hiển thị trong thời hạn theo gói (mặc định được công bố tại trang đăng tin). Hết hạn, tin tự ẩn; người đăng có thể gia hạn hoặc đăng lại.</li>
<li>Tin VIP, tin được đẩy được ưu tiên hiển thị theo quyền lợi của gói đã mua.</li>
<li>Khi bất động sản đã giao dịch, người đăng cần chuyển tin sang trạng thái “Đã giao dịch” hoặc tạm ẩn trong vòng 3 ngày.</li>
</ul>

<h2>10. Tin cho thuê phòng trọ tự động</h2>
<p>Chủ nhà sử dụng chức năng <a href="/quan-ly-nha-tro/">Quản lý nhà trọ</a> có thể bật tự đăng tin: hệ thống tự hiển thị tin khi phòng trống hoặc sắp trống, và tự ẩn khi phòng đã có người thuê. Chủ nhà chịu trách nhiệm về giá, hình ảnh và mô tả phòng.</p>

<h2>11. Xử lý vi phạm</h2>
<p>Vi phạm lần đầu: nhắc nhở, yêu cầu sửa. Tái phạm: gỡ tin, tạm khóa chức năng đăng tin 7–30 ngày. Vi phạm nghiêm trọng (lừa đảo, giả mạo): khóa vĩnh viễn tài khoản, không hoàn phí, cung cấp thông tin cho cơ quan chức năng.</p>
HTML],

/* ===================================================================== */
'dieu-khoan-thoa-thuan'=>['Điều khoản thỏa thuận',<<<'HTML'
<p class="ndlg-lead">Khi truy cập, đăng ký tài khoản hoặc sử dụng bất kỳ dịch vụ nào trên NHADATVN.VN, bạn đồng ý với các điều khoản dưới đây. Nếu không đồng ý, vui lòng ngừng sử dụng Website.</p>

<h2>1. Phạm vi áp dụng</h2>
<p>Điều khoản này là thỏa thuận giữa <strong>{CTY}</strong> (mã số thuế {MST}) – đơn vị sở hữu và vận hành NHADATVN.VN – và người sử dụng Website. Điều khoản áp dụng cùng với <a href="/quy-che-hoat-dong/">Quy chế hoạt động</a>, <a href="/quy-che-dang-tin/">Quy chế đăng tin</a> và <a href="/chinh-sach-bao-mat/">Chính sách bảo mật</a>.</p>

<h2>2. Tài khoản</h2>
<ul>
<li>Bạn phải từ đủ 18 tuổi, có năng lực hành vi dân sự đầy đủ, hoặc là tổ chức được thành lập hợp pháp.</li>
<li>Thông tin đăng ký phải chính xác; bạn tự bảo mật mật khẩu và chịu trách nhiệm với mọi hoạt động phát sinh từ tài khoản của mình.</li>
<li>Thông báo ngay cho chúng tôi khi phát hiện tài khoản bị sử dụng trái phép.</li>
<li>Mỗi cá nhân/tổ chức nên sử dụng một tài khoản chính; không mua bán, chuyển nhượng tài khoản.</li>
</ul>

<h2>3. Nội dung do người dùng cung cấp</h2>
<ul>
<li>Bạn giữ quyền sở hữu đối với nội dung, hình ảnh do mình đăng tải, đồng thời cấp cho chúng tôi quyền không độc quyền, miễn phí để lưu trữ, hiển thị, định dạng lại (nén ảnh, tạo ảnh thu nhỏ, đóng dấu), giới thiệu nội dung đó trên Website, ứng dụng và các kênh truyền thông của NHADATVN.VN trong thời gian tin còn hiển thị.</li>
<li>Bạn cam kết có đầy đủ quyền đối với nội dung đăng tải và chịu trách nhiệm nếu xâm phạm quyền của bên thứ ba.</li>
<li>Chúng tôi có quyền chỉnh sửa định dạng (chính tả, viết hoa, phân loại) để tin dễ đọc hơn mà không làm thay đổi bản chất nội dung.</li>
</ul>

<h2>4. Thông tin tham khảo</h2>
<ul>
<li><strong>Giá thị trường tham khảo</strong> được tính tự động từ giá chào của các tin đang đăng trên Website (giá trung vị, đã loại dữ liệu bất thường). Đây <strong>không phải giá giao dịch thực tế</strong>, không phải chứng thư thẩm định giá và không dùng làm căn cứ pháp lý.</li>
<li><strong>Địa điểm xung quanh và bản đồ</strong> sử dụng dữ liệu © OpenStreetMap contributors; khoảng cách là đường chim bay, thời gian di chuyển là ước tính.</li>
<li>Thông tin tin đăng do người đăng cung cấp; chúng tôi kiểm duyệt nội dung nhưng không bảo đảm tuyệt đối tính chính xác về pháp lý, hiện trạng của từng bất động sản.</li>
</ul>

<h2>5. Dịch vụ có phí, thanh toán và hoàn tiền</h2>
<ul>
<li>Giá, thời hạn và quyền lợi của từng gói dịch vụ (tin VIP, đẩy tin, gói thành viên môi giới, quảng bá dự án, quảng cáo) được công bố tại trang <a href="/goi-thuong-mai/">Gói đăng tin &amp; quảng bá</a> và trên từng đơn hàng.</li>
<li>Thanh toán bằng chuyển khoản ngân hàng theo thông tin trên đơn hàng; vui lòng ghi đúng nội dung chuyển khoản để hệ thống đối soát.</li>
<li>Dịch vụ được kích hoạt sau khi xác nhận thanh toán, thông thường trong giờ làm việc cùng ngày.</li>
<li><strong>Hoàn tiền:</strong>
 <ul>
 <li>Hoàn 100% nếu dịch vụ không được kích hoạt do lỗi của chúng tôi, hoặc bạn chuyển khoản thừa, trùng.</li>
 <li>Hoàn phần thời gian chưa sử dụng nếu dịch vụ bị gián đoạn liên tục trên 24 giờ do lỗi hệ thống.</li>
 <li>Không hoàn tiền đối với dịch vụ đã kích hoạt và đang được sử dụng bình thường, hoặc tin bị gỡ do vi phạm Quy chế.</li>
 <li>Yêu cầu hoàn tiền gửi trong vòng 07 ngày kể từ ngày thanh toán; tiền hoàn được chuyển về tài khoản đã thanh toán trong 07 ngày làm việc sau khi yêu cầu được chấp thuận.</li>
 </ul></li>
<li>Hóa đơn điện tử được xuất theo yêu cầu, căn cứ thông tin bạn cung cấp và quy định về hóa đơn.</li>
</ul>

<h2>6. Công cụ quản lý nhà trọ</h2>
<ul>
<li>Chức năng <a href="/quan-ly-nha-tro/">Quản lý nhà trọ</a> được cung cấp miễn phí để chủ nhà tự quản lý phòng, khách thuê, điện nước, hóa đơn.</li>
<li>Chủ nhà là người quyết định mục đích và phạm vi xử lý dữ liệu của khách thuê (họ tên, số điện thoại, giấy tờ tùy thân, thông tin cư trú). Chủ nhà có trách nhiệm thông báo, xin sự đồng ý của khách thuê và chỉ sử dụng dữ liệu cho mục đích quản lý cho thuê, khai báo cư trú theo quy định.</li>
<li>Số liệu tiền phòng, hóa đơn trên hệ thống mang tính hỗ trợ; chủ nhà và khách thuê tự đối chiếu, chịu trách nhiệm về các khoản thanh toán giữa hai bên.</li>
</ul>

<h2>7. Giới hạn trách nhiệm</h2>
<ul>
<li>Chúng tôi không phải là bên mua, bán, cho thuê, môi giới hay nhận đặt cọc trong các giao dịch giữa người dùng, và không chịu trách nhiệm về thiệt hại phát sinh từ giao dịch đó.</li>
<li>Chúng tôi không chịu trách nhiệm về gián đoạn dịch vụ do sự kiện bất khả kháng: thiên tai, sự cố đường truyền, sự cố của nhà cung cấp hạ tầng, tấn công mạng mặc dù đã áp dụng biện pháp phòng ngừa hợp lý.</li>
<li>Trong mọi trường hợp, trách nhiệm bồi thường của chúng tôi (nếu có) không vượt quá số tiền bạn đã thanh toán cho dịch vụ liên quan trong 03 tháng gần nhất.</li>
</ul>

<h2>8. Sở hữu trí tuệ</h2>
<p>Tên miền, thương hiệu NHADATVN.VN, logo, giao diện, mã nguồn, cơ sở dữ liệu và các tính năng của Website thuộc quyền sở hữu của {CTY}. Nghiêm cấm sao chép, thu thập dữ liệu tự động, tái sử dụng cho mục đích thương mại khi chưa có sự đồng ý bằng văn bản.</p>

<h2>9. Tạm ngừng và chấm dứt</h2>
<p>Bạn có thể ngừng sử dụng và yêu cầu xóa tài khoản bất kỳ lúc nào. Chúng tôi có thể tạm ngừng hoặc chấm dứt tài khoản vi phạm Điều khoản, Quy chế hoặc pháp luật. Nghĩa vụ thanh toán phát sinh trước thời điểm chấm dứt vẫn còn hiệu lực.</p>

<h2>10. Luật áp dụng</h2>
<p>Điều khoản được điều chỉnh bởi pháp luật Việt Nam. Tranh chấp được ưu tiên giải quyết bằng thương lượng; nếu không thành, một trong các bên có quyền yêu cầu Tòa án nhân dân có thẩm quyền giải quyết.</p>

<h2>11. Sửa đổi</h2>
<p>Điều khoản có hiệu lực từ ngày {NGAY} và có thể được cập nhật. Phiên bản mới nhất luôn được đăng tại trang này.</p>
HTML],

/* ===================================================================== */
'chinh-sach-bao-mat'=>['Chính sách bảo mật',<<<'HTML'
<p class="ndlg-lead">Chính sách này giải thích dữ liệu cá nhân nào được NHADATVN.VN thu thập, mục đích sử dụng, cách chúng tôi bảo vệ dữ liệu và quyền của bạn, phù hợp với quy định của pháp luật Việt Nam về bảo vệ dữ liệu cá nhân và bảo vệ quyền lợi người tiêu dùng.</p>

<h2>1. Bên kiểm soát và xử lý dữ liệu</h2>
<p><strong>{CTY}</strong>, mã số thuế {MST}, địa chỉ {ADDR}, email <a href="mailto:{EMAIL}">{EMAIL}</a>, điện thoại {PHONE} – đơn vị vận hành NHADATVN.VN.</p>
<p>Đối với dữ liệu khách thuê do chủ nhà nhập vào công cụ Quản lý nhà trọ, <strong>chủ nhà là bên kiểm soát dữ liệu</strong>; chúng tôi là bên xử lý dữ liệu theo yêu cầu của chủ nhà.</p>

<h2>2. Dữ liệu chúng tôi thu thập</h2>
<table class="ndlg-table">
<thead><tr><th>Nhóm dữ liệu</th><th>Ví dụ</th><th>Khi nào</th></tr></thead>
<tbody>
<tr><td>Thông tin tài khoản</td><td>Họ tên, số điện thoại, email, mật khẩu (đã mã hóa), vai trò, ảnh đại diện</td><td>Khi đăng ký, cập nhật hồ sơ</td></tr>
<tr><td>Thông tin tin đăng</td><td>Nội dung, hình ảnh, giá, vị trí, số điện thoại liên hệ công khai</td><td>Khi đăng tin, đăng dự án</td></tr>
<tr><td>Ghi chú riêng của môi giới</td><td>Tên, số điện thoại chủ nhà, nguồn tin, số tờ/số thửa</td><td>Khi môi giới nhập; <strong>chỉ người nhập và Ban quản lý xem được</strong>, không hiển thị công khai</td></tr>
<tr><td>Liên hệ &amp; nhu cầu</td><td>Họ tên, số điện thoại, nội dung bạn gửi qua form liên hệ, đăng nhu cầu, góp ý</td><td>Khi bạn gửi form</td></tr>
<tr><td>Dữ liệu nhà trọ</td><td>Thông tin khách thuê, giấy tờ tùy thân, tình trạng khai báo tạm trú, chỉ số điện nước, hóa đơn</td><td>Khi chủ nhà nhập</td></tr>
<tr><td>Thanh toán</td><td>Mã đơn hàng, số tiền, thời gian, nội dung chuyển khoản</td><td>Khi mua dịch vụ. <strong>Không thu thập thông tin thẻ ngân hàng</strong></td></tr>
<tr><td>Thông báo đẩy</td><td>Mã đăng ký thông báo của trình duyệt, khu vực/loại tin bạn theo dõi</td><td>Khi bạn bấm “Bật thông báo”</td></tr>
<tr><td>Dữ liệu kỹ thuật</td><td>Địa chỉ IP, loại trình duyệt, thiết bị, cookie đăng nhập, lượt xem tin</td><td>Khi truy cập Website</td></tr>
</tbody>
</table>
<p><strong>Vị trí của bạn:</strong> khi dùng tính năng “Gần tôi”, tọa độ chỉ được gửi lên máy chủ để tìm tin trong bán kính đã chọn và <strong>không được lưu lại</strong>. Bạn có thể từ chối cấp quyền vị trí và chọn vị trí bằng cách chạm trên bản đồ.</p>

<h2>3. Mục đích sử dụng</h2>
<ul>
<li>Tạo và quản lý tài khoản; hiển thị tin đăng; kết nối người đăng tin với khách hàng.</li>
<li>Kiểm duyệt tin, phát hiện tin trùng lặp, lừa đảo, bảo đảm an toàn hệ thống.</li>
<li>Gửi thông báo về tin đăng, khách liên hệ, đơn hàng, nhu cầu phù hợp (qua thông báo trên Website, thông báo đẩy, email hoặc Zalo/điện thoại nếu bạn đồng ý).</li>
<li>Xử lý thanh toán, xuất hóa đơn, giải quyết khiếu nại.</li>
<li>Thống kê ẩn danh để cải thiện dịch vụ và tính giá thị trường tham khảo (chỉ dùng giá, diện tích, khu vực của tin, không dùng dữ liệu cá nhân).</li>
<li>Thực hiện nghĩa vụ theo yêu cầu của cơ quan nhà nước có thẩm quyền.</li>
</ul>
<p>Chúng tôi <strong>không bán, không cho thuê</strong> dữ liệu cá nhân của bạn cho bất kỳ bên nào.</p>

<h2>4. Chia sẻ dữ liệu</h2>
<ul>
<li><strong>Công khai theo ý bạn:</strong> nội dung tin đăng và số điện thoại liên hệ bạn chọn hiển thị.</li>
<li><strong>Người đăng tin:</strong> nhận thông tin liên hệ khi bạn gửi form quan tâm tới tin/dự án của họ.</li>
<li><strong>Nhà cung cấp hạ tầng:</strong> máy chủ lưu trữ, dịch vụ gửi email, dịch vụ thông báo đẩy của trình duyệt (Google, Apple, Mozilla, Microsoft) – chỉ ở mức cần thiết để vận hành dịch vụ.</li>
<li><strong>Dịch vụ bản đồ:</strong> ảnh bản đồ từ OpenStreetMap; tạo mã QR chuyển khoản qua VietQR. Các dịch vụ này có thể nhận địa chỉ IP của bạn khi tải ảnh.</li>
<li><strong>Cơ quan nhà nước</strong> có thẩm quyền khi có yêu cầu hợp pháp.</li>
</ul>

<h2>5. Lưu trữ và bảo vệ</h2>
<ul>
<li>Dữ liệu được lưu trên máy chủ có kiểm soát truy cập; kết nối được mã hóa HTTPS; mật khẩu được mã hóa một chiều.</li>
<li>Chỉ nhân sự có thẩm quyền mới được truy cập dữ liệu cần cho công việc.</li>
<li>Thời gian lưu trữ: trong suốt thời gian tài khoản hoạt động; sau khi xóa tài khoản, dữ liệu được xóa hoặc ẩn danh trong vòng 30 ngày, trừ dữ liệu phải lưu theo quy định (chứng từ thanh toán, hóa đơn, nhật ký phục vụ điều tra).</li>
<li>Khi xảy ra sự cố lộ lọt dữ liệu, chúng tôi sẽ thông báo cho người bị ảnh hưởng và cơ quan có thẩm quyền theo quy định.</li>
</ul>

<h2>6. Cookie</h2>
<p>Website dùng cookie để duy trì đăng nhập, ghi nhớ tùy chọn (khu vực, bộ lọc) và thống kê lượt xem. Bạn có thể xóa hoặc chặn cookie trong cài đặt trình duyệt; khi đó một số chức năng (đăng nhập, lưu tin) có thể không hoạt động.</p>

<h2>7. Quyền của bạn</h2>
<ul>
<li>Được biết, truy cập, chỉnh sửa dữ liệu cá nhân của mình (trong trang Tài khoản).</li>
<li>Rút lại sự đồng ý, phản đối hoặc yêu cầu hạn chế xử lý; tắt thông báo đẩy bất kỳ lúc nào.</li>
<li>Yêu cầu xóa tài khoản và dữ liệu, yêu cầu cung cấp bản sao dữ liệu.</li>
<li>Khiếu nại, tố cáo hoặc khởi kiện theo quy định của pháp luật.</li>
</ul>
<p>Gửi yêu cầu qua email <a href="mailto:{EMAIL}">{EMAIL}</a> hoặc trang <a href="/gop-y-bao-loi/">Góp ý / Báo lỗi</a>. Chúng tôi phản hồi trong vòng 72 giờ làm việc.</p>

<h2>8. Trẻ em</h2>
<p>Website không dành cho người dưới 18 tuổi. Chúng tôi không chủ đích thu thập dữ liệu của trẻ em; nếu phát hiện, dữ liệu sẽ được xóa.</p>

<h2>9. Cập nhật chính sách</h2>
<p>Chính sách có hiệu lực từ ngày {NGAY}. Khi có thay đổi quan trọng, chúng tôi thông báo trên Website trước khi áp dụng.</p>
HTML],

/* ===================================================================== */
'giai-quyet-khieu-nai'=>['Giải quyết khiếu nại',<<<'HTML'
<p class="ndlg-lead">NHADATVN.VN tiếp nhận mọi phản ánh về tin đăng sai sự thật, dấu hiệu lừa đảo, dịch vụ có phí, bảo mật dữ liệu và chất lượng dịch vụ. Chúng tôi cam kết xử lý khách quan, kịp thời và bảo mật thông tin người khiếu nại.</p>

<h2>1. Kênh tiếp nhận</h2>
<div class="ndlg-contact">
<a href="tel:{PHONE_RAW}"><strong>Điện thoại / Zalo</strong><span>{PHONE}</span><small>8:00 – 17:30, thứ Hai – thứ Bảy</small></a>
<a href="mailto:{EMAIL}"><strong>Email</strong><span>{EMAIL}</span><small>Tiếp nhận 24/7</small></a>
<a href="/gop-y-bao-loi/"><strong>Form trực tuyến</strong><span>Góp ý / Báo lỗi</span><small>Chọn mục “Khiếu nại”</small></a>
</div>
<p>Gửi văn bản trực tiếp hoặc qua bưu điện: <strong>{CTY}</strong>, {ADDR}.</p>
<p>Đối với một tin đăng cụ thể, bạn có thể bấm nút <strong>Báo cáo tin</strong> ngay trong trang chi tiết tin.</p>

<h2>2. Nội dung cần cung cấp</h2>
<ul>
<li>Họ tên, số điện thoại hoặc email để liên hệ lại.</li>
<li>Đường link hoặc mã tin đăng, mã đơn hàng (nếu có).</li>
<li>Mô tả sự việc, thời gian xảy ra; hình ảnh, tin nhắn, chứng từ liên quan.</li>
<li>Yêu cầu cụ thể của bạn (gỡ tin, hoàn tiền, cung cấp thông tin…).</li>
</ul>

<h2>3. Quy trình xử lý</h2>
<ol class="ndlg-steps">
<li><strong>Tiếp nhận</strong> – xác nhận đã nhận khiếu nại trong vòng 24 giờ làm việc.</li>
<li><strong>Xử lý khẩn cấp</strong> – với tin có dấu hiệu lừa đảo, giả mạo, lộ thông tin cá nhân: tạm ẩn tin ngay trong thời gian xác minh.</li>
<li><strong>Xác minh</strong> – liên hệ người đăng tin và các bên liên quan; yêu cầu cung cấp giấy tờ, chứng cứ (trong vòng 3 ngày làm việc).</li>
<li><strong>Kết luận và thông báo</strong> – thông báo kết quả cho người khiếu nại trong vòng 7 ngày làm việc kể từ ngày tiếp nhận; trường hợp phức tạp có thể kéo dài nhưng không quá 15 ngày làm việc và được thông báo lý do.</li>
<li><strong>Thực hiện</strong> – gỡ tin, khóa tài khoản vi phạm, hoàn tiền (nếu thuộc trường hợp được hoàn) theo kết luận.</li>
</ol>

<h2>4. Các trường hợp thường gặp</h2>
<h3>Tin đăng sai sự thật hoặc có dấu hiệu lừa đảo</h3>
<p>Chúng tôi tạm ẩn tin, xác minh với người đăng. Nếu vi phạm: gỡ tin, khóa tài khoản và lưu số điện thoại vào danh sách cảnh báo. Với hành vi chiếm đoạt tài sản, bạn nên trình báo ngay với cơ quan công an nơi gần nhất; chúng tôi phối hợp cung cấp thông tin theo yêu cầu của cơ quan điều tra.</p>
<h3>Ảnh hoặc thông tin cá nhân bị đăng không được phép</h3>
<p>Chủ sở hữu có quyền yêu cầu gỡ ảnh giấy tờ, ảnh nhà, số điện thoại bị đăng khi chưa đồng ý. Chúng tôi xử lý trong vòng 24 giờ làm việc sau khi xác minh.</p>
<h3>Dịch vụ có phí</h3>
<p>Khiếu nại về kích hoạt, hiệu lực, hoàn tiền của gói dịch vụ được xử lý theo mục Hoàn tiền tại <a href="/dieu-khoan-thoa-thuan/">Điều khoản thỏa thuận</a>.</p>
<h3>Tranh chấp giao dịch giữa các bên</h3>
<p>NHADATVN.VN không phải là một bên trong giao dịch. Các bên tự thương lượng; chúng tôi hỗ trợ cung cấp thông tin tin đăng, lịch sử chỉnh sửa trong phạm vi pháp luật cho phép.</p>

<h2>5. Nếu chưa đồng ý với kết quả</h2>
<p>Bạn có quyền đề nghị xem xét lại trong vòng 15 ngày kể từ khi nhận kết quả, hoặc gửi yêu cầu đến cơ quan quản lý nhà nước về bảo vệ quyền lợi người tiêu dùng, cơ quan quản lý thương mại điện tử, hoặc khởi kiện tại Tòa án có thẩm quyền theo quy định của pháp luật.</p>

<h2>6. Khuyến cáo an toàn giao dịch</h2>
<ul class="ndlg-warn">
<li>Xem trực tiếp bất động sản và <strong>giấy tờ gốc</strong> trước khi đặt cọc.</li>
<li>Kiểm tra thông tin quy hoạch, tình trạng thế chấp, tranh chấp tại cơ quan có thẩm quyền.</li>
<li>Chỉ chuyển tiền cho chủ sở hữu hoặc người được ủy quyền hợp pháp (có văn bản ủy quyền công chứng); lập văn bản đặt cọc rõ ràng.</li>
<li>Cảnh giác với giá rẻ bất thường, yêu cầu chuyển khoản gấp “để giữ chỗ”, người tự xưng nhân viên NHADATVN.VN yêu cầu chuyển tiền. <strong>Chúng tôi không bao giờ yêu cầu chuyển tiền đặt cọc qua tài khoản của Website.</strong></li>
</ul>
HTML],

];
