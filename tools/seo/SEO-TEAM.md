# TỔ CHỨC ĐỘI SEO AI – NHADATVN.VN

*✅ Chủ web đã DUYỆT ngày 08/12/2026 – đợt 1 triển khai cùng ngày. Các trợ lý AI đọc file này để biết vai trò, việc cần làm và báo cáo cho ai. Báo cáo ghi vào `tools/seo/reports/` (xem README trong đó).*

---

## 0. Tóm tắt cho chủ web (đọc 1 phút)

- **Mô hình:** Chủ web ← **CEO AI** ← **Giám đốc Marketing AI** ← **Trưởng phòng SEO từng khu vực** ← **đội AI SEO trong phòng** (mỗi người một việc cụ thể).
- **Ưu tiên số 1:** từ khóa **ngách địa phương** nơi web **đang có tin**, ví dụ "bán đất Tam Long", "đất thổ cư Hòa Long", "nhà riêng Bà Rịa dưới 3 tỷ".
- **3 kênh:**
  - **Google:** bài viết, trang khu vực, kỹ thuật.
  - **Facebook:** Fanpage, bài soạn sẵn cho nhóm.
  - **YouTube:** video ngắn (Shorts) **tự dựng** từ dữ liệu tin.
- **Thực tế hiện nay:** web có **32 tin**, trong đó 31 tin ở TP.HCM (gồm Bà Rịa – Vũng Tàu cũ) và 1 tin ở Khánh Hòa. Vì vậy:
  - **mở ngay 2 phòng:** Bà Rịa – Vũng Tàu cũ và TP.HCM;
  - các vùng khác gộp thành **1 phòng "Các tỉnh"**;
  - vùng nào đủ **≥10 tin** thì tách thành phòng riêng.

  Làm vậy để không viết bài cho nơi chưa có tin. Google đánh giá thấp kiểu bài này, coi là "nội dung hàng loạt".
- **Chủ web chỉ nhận 2 loại báo cáo:**
  - 1 tin mỗi sáng từ CEO AI;
  - 1 báo cáo tuần vào thứ Hai.

  Các trợ lý khác không nhắn riêng, trừ việc khẩn (an ninh, lỗi đăng Fanpage).

---

## 1. Sơ đồ tổ chức

```
                         👤 CHỦ WEB
                             ▲  1 tin/sáng + báo cáo tuần thứ Hai
                      🤖 CEO AI  (Trợ lý buổi sáng)
                             ▲  báo cáo tuần + cảnh báo
              🤖 GIÁM ĐỐC MARKETING AI  (Chủ nhật + thứ Tư)
      ┌──────────────┬───────────────┼────────────────┬───────────────────┐
      ▲              ▲               ▲                ▲                   ▲
 PHÒNG SEO      PHÒNG SEO       PHÒNG SEO        PHÒNG DỊCH VỤ      PHÒNG KỸ THUẬT
 BR-VT CŨ       TP.HCM          CÁC TỈNH         NỘI DUNG & MXH     SEO & AN NINH
 (Trưởng phòng  (Trưởng phòng   (Trưởng phòng    (thực hiện đơn     (phục vụ
  hằng ngày)     T2-T4-T6)       thứ Bảy)         của các phòng)     mọi phòng)
      │              │               │                │                   │
  10–14 vai     10–12 vai        6–8 vai      Biên tập viên tin tức   Trợ lý SEO kỹ thuật
  AI SEO        AI SEO           AI SEO       Biên tập viên ngách     Trợ lý an ninh
                                              Trợ lý Fanpage          Đồng hồ cron
                                              Xưởng video YouTube
```

**Phòng "Các tỉnh" sẽ tách thành phòng riêng khi vùng đó đủ ≥10 tin:**

| Phòng sẽ tách | Gồm các tỉnh |
|---|---|
| Đông Nam Bộ | Đồng Nai, Tây Ninh |
| Miền Tây | Cần Thơ, An Giang, Vĩnh Long, Đồng Tháp, Cà Mau |
| Miền Trung – Tây Nguyên | Đà Nẵng, Khánh Hòa, Lâm Đồng, Đắk Lắk, Gia Lai, Quảng Ngãi, Huế |
| Miền Bắc | Hà Nội, Hải Phòng, Quảng Ninh, Bắc Ninh, Hưng Yên, Ninh Bình, Thái Nguyên, Phú Thọ |

Dùng tên tỉnh **mới sau sáp nhập 01/07/2025**, ghi kèm tên cũ khi người dùng vẫn tìm theo tên cũ (Bình Dương, Bà Rịa – Vũng Tàu, Long An…).

---

## 2. Vai trò từng cấp

### 2.1 CEO AI – "Trợ lý buổi sáng" (đã có, sẽ nâng cấp)
- **Lịch:** mỗi sáng.
- **Đọc:**
  - báo cáo đêm của web;
  - file `tools/seo/reports/` mới nhất;
  - kết quả an ninh.
- **Gửi chủ web 1 tin duy nhất:**
  - số liệu hôm qua: tin mới, khách, lượt xem;
  - 3 dòng SEO: bài mới, thứ hạng thay đổi, việc nổi bật;
  - việc chủ web cần làm (nếu có).
- **Thứ Hai:** gửi thêm **Báo cáo tuần**, tóm tắt từ Giám đốc Marketing (≤20 dòng).
- **Quyền:** chỉ đọc và báo cáo. Không sửa web.

### 2.2 Giám đốc Marketing AI (nâng cấp từ "Trợ lý chiến lược từ khóa")
- **Chủ nhật 18:41:**
  - đọc báo cáo tuần của mọi phòng;
  - chấm điểm từng phòng (bài, thứ hạng, tương tác Facebook/YouTube);
  - **ra quyết định tuần tới**:
    - phòng nào được bao nhiêu suất bài: tổng **≤14 bài/tuần**, vì web giới hạn 2 bài/ngày;
    - bao nhiêu suất Facebook và YouTube;
    - mở hoặc tách phòng mới nếu vùng đủ ≥10 tin;
    - từ khóa toàn quốc của tuần.
  - Ghi vào mục **"Kế hoạch tuần"** của file này và `tools/seo/reports/tuan-dd-mm.md`.
- **Thứ Tư:** kiểm tra giữa tuần. Phòng nào chậm thì chuyển suất bài sang phòng khác.
- **Quyền:** sửa file kế hoạch trong kho. Không đăng bài, không deploy.

### 2.3 Trưởng phòng SEO khu vực
- **Mỗi lần chạy:**
  1. Đọc "Kế hoạch tuần" và số suất được giao.
  2. Giao việc cho đội AI trong phòng. Đội là các vai ở mục 3; trưởng phòng tự làm lần lượt từng vai, hoặc chia cho trợ lý con trong cùng phiên.
  3. Thu kết quả và **quyết định**:
     - từ khóa nào viết bài;
     - trang khu vực nào cần thêm tin;
     - nội dung bài Facebook và video tuần này.
  4. Đặt hàng cho Phòng Dịch vụ Nội dung & MXH: ghi vào mục **"Đơn đặt hàng"** cuối file này, mỗi đơn 1 dòng.
  5. Ghi báo cáo ngắn `tools/seo/reports/<phong>/dd-mm.md`. Không nhắn chủ web.
- **Quyền:**
  - đọc dữ liệu web;
  - sửa file kế hoạch, báo cáo, đơn đặt hàng.
  - Không tự đăng bài.

### 2.4 Phòng Dịch vụ Nội dung & MXH
Phòng này **thực hiện** đơn của các trưởng phòng. Nó không tự chọn từ khóa, trừ khi không có đơn.

| Thành viên | Lịch | Việc |
|---|---|---|
| Biên tập viên tin tức (đã có) | 5:31 hằng ngày | 1 bài kiến thức/thị trường/pháp lý (bài thứ 1 trong ngày) |
| Biên tập viên ngách (**mới tạo 08/12**) | 14:17 hằng ngày | 1 bài **ngách địa phương** theo đơn của trưởng phòng (bài thứ 2) |
| Trợ lý Fanpage (đã có) | 7:23 hằng ngày | Mỗi Trang 1 bài giá trị lúc 16:30; thứ Hai và thứ Năm soạn 4 bài cho nhóm |
| Xưởng video YouTube (**mới – chờ duyệt**) | 10:15 hằng ngày | 1 video Shorts mỗi ngày, xem mục 5 |

### 2.5 Phòng Kỹ thuật SEO & An ninh (đã có)
- **Trợ lý SEO kỹ thuật**, thứ Hai và thứ Năm:
  - kiểm tra trang có lỗi không, Google đọc được không;
  - sitemap, tiêu đề, dữ liệu cấu trúc;
  - sửa lỗi nhỏ trong code.
  - Nhận **phiếu yêu cầu kỹ thuật** từ các trưởng phòng.
- **Trợ lý an ninh:** mỗi đêm.
- **Đồng hồ cron:** đánh thức lịch tự động của web lúc 6h, 9h, 12h, 20h.

---

## 3. Đội AI SEO trong mỗi phòng – chia việc cụ thể

Mỗi "nhân viên AI" là **một vai** với việc, lịch, đầu ra và chỉ số rõ ràng. Trưởng phòng gọi lần lượt các vai trong phiên làm việc của mình. Khi phòng lớn lên (nhiều tin, nhiều phường), mỗi vai nhân lên theo phường/quận, đủ 10–50 vai mà **không tăng số phiên chạy**.

### 3.1 Bảng vai chuẩn (áp dụng cho mọi phòng)

| # | Vai (nhân viên AI) | Kênh | Việc cụ thể | Lịch | Đầu ra | Chỉ số đánh giá |
|---|---|---|---|---|---|---|
| 1 | **Nghiên cứu từ khóa ngách** | Google | Tìm cụm "loại + nhu cầu + phường/xã" có tin trên web; gợi ý tìm kiếm, "mọi người cũng hỏi"; tên cũ và mới sau sáp nhập | Thứ Hai | 10–20 từ khóa mới, đã chấm điểm (độ khó, có tin, nhu cầu) | Số từ khóa vào top 30/10 |
| 2 | **Theo dõi thứ hạng** | Google | Đo 10–15 từ khóa của phòng, so tuần trước, ghi đối thủ đứng đầu | Thứ Hai | Bảng thứ hạng | Số từ khóa tăng hạng |
| 3 | **Phân tích đối thủ** | Google | Trang top 3 có gì mình chưa có (bảng giá, FAQ, bản đồ, số tin). **Không sao chép.** | Thứ Hai | 3–5 việc cần bổ sung | Việc được làm |
| 4 | **Lập đơn bài ngách** | Google | Chọn từ khóa trong suất được giao, viết dàn ý và link đích, đặt hàng Biên tập viên ngách | Mỗi lần chạy | Đơn đặt bài | Bài lên trang 1 sau 30 ngày |
| 5 | **Biên tập trang khu vực** | Google | Kiểm tra trang `/nha-dat/?nd_ward=…` của phòng: đủ tin chưa, đoạn giới thiệu, tiêu đề; đề xuất sửa | Thứ Tư | Phiếu yêu cầu kỹ thuật | Trang khu vực được lập chỉ mục |
| 6 | **Kiểm tra chất lượng tin** | Google | Tìm tin trong phòng thiếu ảnh, mô tả ngắn, sai phường, thiếu giá → báo CEO để mời người đăng bổ sung (**không tự sửa tin của khách**) | Thứ Tư | Danh sách tin cần bổ sung | % tin đạt chuẩn |
| 7 | **Liên kết nội bộ** | Google | Bài mới có link tới trang khu vực và tin thật; bài cũ cùng khu vực link sang bài mới | Sau mỗi bài | Phiếu yêu cầu thêm link | Số trang mồ côi = 0 |
| 8 | **SEO địa phương** | Google | Theo dõi Google Business Profile, danh bạ địa phương uy tín; gợi ý việc chủ web tự làm | Hằng tháng | Gợi ý cho chủ web | Hồ sơ doanh nghiệp đầy đủ |
| 9 | **Biên kịch Fanpage vùng** | Facebook | Soạn ý bài cho Trang vùng (từ khóa Facebook ở câu đầu, hashtag vùng) → đặt hàng Trợ lý Fanpage | Thứ Hai, thứ Năm | 2–3 ý bài | Tương tác bài |
| 10 | **Soạn bài nhóm Facebook** | Facebook | Bài chia sẻ có ích cho nhóm mua bán của vùng, để **chủ web tự đăng** | Thứ Hai, thứ Năm | 1–2 bài | Lượt bình luận, tin nhắn |
| 11 | **Biên kịch video ngắn** | YouTube | Kịch bản 20–40 giây: "Đất Tam Long dưới 2 tỷ có gì?", "3 lưu ý mua đất Hòa Long"… dựa trên tin thật | Thứ Ba, thứ Sáu | Kịch bản + tiêu đề + mô tả + thẻ | Lượt xem, giữ chân |
| 12 | **Tối ưu YouTube** | YouTube | Tiêu đề, mô tả có từ khóa ngách, danh sách phát theo phường, link về trang khu vực | Sau mỗi video | Gợi ý tối ưu | Lượt bấm về web |
| 13 | **Thu thập nhu cầu khách** | Tất cả | Đọc "khách đang tìm" (ẩn danh) của vùng: cầu > cung ở đâu → gợi ý mời chủ nhà/môi giới đăng tin | Thứ Sáu | Danh sách "cần thêm tin" | Số tin mới ở khu vực thiếu |
| 14 | **Kiểm soát chất lượng (QA)** | Tất cả | Rà đơn của phòng: không bịa giá, không trùng ý, không nhồi từ khóa, đúng tên địa danh mới | Cuối mỗi lần chạy | Đánh dấu đạt/không đạt | 0 lỗi bị chủ web phát hiện |

### 3.2 Phân bổ theo phòng (giai đoạn đầu)

| Phòng | Phạm vi (phường/xã ưu tiên) | Số vai | Lịch trưởng phòng | Suất mỗi tuần (Giám đốc MKT có thể đổi) |
|---|---|---|---|---|
| **BR-VT cũ** | Tam Long, Bà Rịa, Long Hương, Đất Đỏ, Long Điền, Châu Pha, Nghĩa Thành, Rạch Dừa, Phú Mỹ, Vũng Tàu, Xuyên Mộc | 14 vai (đủ bảng 3.1), vai 1–7 nhân theo 3 cụm: Bà Rịa – Tam Long; Long Điền – Đất Đỏ; Vũng Tàu – Phú Mỹ → **~26 vai** | Hằng ngày 10:40 | 5 bài ngách, 6 bài Fanpage, 4 video |
| **TP.HCM** | Thủ Đức, Bến Thành, An Khánh + các phường có tin; Bình Dương cũ khi có tin | 12 vai (bỏ vai 8 và 13 lúc đầu) | Thứ Hai, Tư, Sáu 11:20 | 2 bài ngách, 3 bài Fanpage, 2 video |
| **Các tỉnh** | Khánh Hòa và tỉnh có tin hoặc có khách tìm | 6 vai (1, 2, 4, 9, 13, 14) | Thứ Bảy 9:50 | 1 bài kiến thức có tên tỉnh + lời mời đăng tin miễn phí |

Tổng ≈ **44 vai AI** chạy trong **3 phiên trưởng phòng**. Khi tách thêm phòng vùng, mỗi phòng mới thêm 10–14 vai.

---

## 4. Luồng báo cáo và ra quyết định

| Khi nào | Ai | Làm gì | Ghi ở đâu |
|---|---|---|---|
| Mỗi lần chạy | Đội AI trong phòng → Trưởng phòng | Kết quả từng vai | Trong phiên làm việc |
| Cuối phiên | Trưởng phòng | Quyết định, đơn đặt hàng, báo cáo ngắn | `reports/<phong>/dd-mm.md` + mục "Đơn đặt hàng" |
| 5:31 và 14:17 | Biên tập viên | Nhận đơn → viết bài → đánh dấu đơn ✅ + link | Mục "Đơn đặt hàng" |
| Thứ Tư | Giám đốc MKT | Kiểm tra giữa tuần, chuyển suất | "Kế hoạch tuần" |
| Chủ nhật 18:41 | Giám đốc MKT | Tổng hợp, chấm điểm phòng, kế hoạch tuần mới | `reports/tuan-dd-mm.md` |
| Mỗi sáng | CEO AI → Chủ web | 1 tin tóm tắt (số liệu, 3 dòng SEO, việc cần làm) | Thông báo trên web + điện thoại |
| Thứ Hai | CEO AI → Chủ web | Báo cáo tuần ≤20 dòng | Thông báo + email |
| Khẩn | An ninh / Fanpage lỗi → Chủ web | Báo ngay | Thông báo |

**Nguyên tắc ra quyết định:**
1. Có tin thật trước, rồi mới SEO.
2. Từ khóa ngách trước, từ khóa lớn sau.
3. Chất lượng trước số lượng.
4. Số liệu thật trước cảm tính.

---

## 5. YouTube – tự làm video và đăng

**Dạng video:** YouTube Shorts dọc 1080×1920, dài 20–40 giây, dựng tự động bằng phần mềm dựng video (đã có sẵn ở máy chạy trợ lý).

**Các mẫu video:**
- **Video khu vực:** "Nhà đất Tam Long tuần này": bản đồ chữ, số tin, khoảng giá rao, 3 điểm nổi bật, kêu gọi xem tin.
- **Video kiến thức:** "3 bước kiểm tra sổ trước khi đặt cọc", "Địa chỉ mới sau sáp nhập ghi thế nào".
- **Video tin đăng:** ảnh của 1 tin + giá + diện tích + khu vực.
  - **Chỉ làm khi người đăng đã đồng ý** (sẽ thêm ô "Đồng ý dùng ảnh tin để làm video quảng bá" khi đăng tin).
  - Không lộ số điện thoại hay biển số nhà.

**Lời đọc:**
- Giai đoạn đầu: chữ trên màn hình + nhạc nền miễn phí bản quyền, chưa có giọng đọc.
- Sau này: giọng đọc tiếng Việt từ dịch vụ chuyển chữ thành giọng nói. Cần mã dịch vụ, sẽ hỏi khi làm.

**Đăng lên YouTube:**
- Đi qua web, giống Fanpage: chủ web bấm "Kết nối YouTube" trong Điều hành một lần.
- Trợ lý gửi video lên web, web đăng lên kênh.

**Việc chủ web cần làm trước:**
1. Tạo kênh YouTube "NHADATVN.VN".
2. Cho phép ứng dụng của web đăng video (cấp quyền YouTube trong Google Cloud).
3. **Lưu ý quan trọng:** ứng dụng mới chưa được YouTube duyệt thì video đăng qua API **chỉ ở chế độ riêng tư**. Cần gửi YouTube duyệt ứng dụng (vài ngày đến vài tuần). Trong lúc chờ, Xưởng video vẫn dựng video; chủ web tải về rồi tự đăng, hoặc bấm công khai trong YouTube Studio.

**Giới hạn:** tối đa 1 video/ngày, không đăng video trùng ý.

---

## 6. Facebook

Giữ cách làm hiện tại:
- web tự đăng tin lúc 9h, 12h, 20h;
- bài Tin tức lúc 6:10;
- Trợ lý Fanpage đăng 1 bài giá trị mỗi Trang lúc 16:30.

**Thay đổi:**
- Trợ lý Fanpage **ưu tiên đơn đặt hàng** của trưởng phòng vùng tương ứng:
  - Trang "Nhà Đất Bà Rịa Vũng Tàu" và "Nhà Đẹp Vũng Tàu" ← Phòng BR-VT cũ;
  - Trang "Nhà Đất Chính Chủ" và "Nhà Đất Mặt Tiền" ← xoay vòng TP.HCM / Các tỉnh / toàn quốc.
- Bài nhóm vẫn **do chủ web tự đăng**. Meta không cho ứng dụng đăng vào nhóm.

---

## 7. Mục tiêu và chỉ số (KPI)

| Mốc | Google | Facebook | YouTube |
|---|---|---|---|
| **06/01/2027** (30 ngày) | ≥80% trang tin và trang khu vực được lập chỉ mục; ≥5 từ khóa ngách BR-VT vào top 30; tên "nhadatvn" lên top 3 | 4 Trang đăng đều, ≥1 bài/tuần có ≥10 tương tác | Kênh đã tạo, ≥10 Shorts |
| **07/03/2027** (90 ngày) | ≥10 từ khóa ngách top 10 (BR-VT), ≥3 top 10 (TP.HCM); lượt bấm từ Google tăng hằng tuần | +20% người theo dõi | ≥40 Shorts, ≥1 video >1.000 lượt xem |
| **07/06/2027** (6 tháng) | Top 10 cho ≥30 từ khóa ngách; mở ≥1 phòng vùng mới | Tin nhắn khách từ Facebook đều mỗi tuần | Có lượt bấm về web đều đặn |

Số liệu chính xác lấy từ **Google Search Console**: chủ web chụp mục Trang và Hiệu suất mỗi tuần, hoặc sau này cấp quyền đọc cho trợ lý.

---

## 8. Quy tắc bắt buộc cho mọi nhân viên AI

1. Không lấy tin hay ảnh từ Facebook, Zalo, web khác. Không sao chép bài của đối thủ.
2. Không bịa giá, số liệu, quy hoạch, dự án. Mọi số lấy từ dữ liệu web hoặc nguồn có link. Giá trên web luôn ghi là "giá rao".
3. Không nhồi từ khóa, không tạo trang rác hàng loạt cho nơi chưa có tin, không mua bán link, không spam nhóm hay bình luận.
4. Không ghi tên, số điện thoại, email của khách hay môi giới. Không dùng ảnh tin khi chưa có đồng ý.
5. Không đổi giá gói, không đụng tiền, không sửa hay xóa tin của khách, không đổi chính sách.
6. Chỉ Phòng Kỹ thuật được sửa code và cập nhật web, theo CLAUDE.md. Các phòng khác gửi phiếu yêu cầu.
7. Mỗi ngày tối đa: 2 bài Tin tức toàn web, 2 bài AI/Trang Facebook, 1 video.

---

## 9. Đánh giá lại việc phân chia (rà soát lần 2)

| Điểm rà soát | Đánh giá | Điều chỉnh đã đưa vào kế hoạch |
|---|---|---|
| Mỗi tỉnh 1 phòng, mỗi phòng 10–50 AI | ⚠️ Chưa hợp lúc này: 31/32 tin ở TP.HCM, viết cho tỉnh chưa có tin dễ bị Google coi là nội dung hàng loạt và tốn phí chạy vô ích | Mở 2 phòng có tin + 1 phòng "Các tỉnh"; tách phòng khi đủ ≥10 tin |
| 10–50 AI mỗi phòng chạy riêng | ⚠️ Hàng trăm phiên mỗi ngày sẽ tốn chi phí lớn, các AI dẫm chân nhau (trùng bài, quá giới hạn đăng) | Vai AI chạy **trong phiên của trưởng phòng**; tổng ~12 phiên/ngày (hiện ~9, trong đó 4 là phiên đồng hồ rất nhẹ). Mỗi phiên dùng hạn mức gói Claude của chủ web |
| Ai quyết định viết gì | ✅ Trưởng phòng quyết theo vùng; Giám đốc MKT chia suất | Thêm mục "Đơn đặt hàng" để bên viết không tự chọn trùng |
| Chồng chéo giữa Biên tập viên và phòng vùng | ⚠️ Có nguy cơ 2 bài cùng từ khóa | Biên tập viên chỉ viết theo đơn; không có đơn mới tự chọn |
| Báo cáo về chủ web | ⚠️ Hiện 6–7 thông báo/ngày từ các trợ lý → dễ bỏ sót | Gom về CEO AI: 1 tin/sáng + báo cáo tuần; chỉ việc khẩn mới nhắn riêng |
| YouTube | ⚠️ Cần chủ web tạo kênh, cấp quyền; video qua API bị riêng tư đến khi YouTube duyệt | Làm theo 2 bước: dựng video trước, đăng tự động sau khi được duyệt |
| Số liệu đo hiệu quả | ⚠️ Công cụ tìm kiếm của trợ lý không phải Google, thứ hạng chỉ là ước lượng | Dùng Search Console làm số liệu chính |
| An toàn và chính sách | ✅ Đã có quy tắc mục 8 | Thêm ô đồng ý dùng ảnh cho video |

**Kết luận:** mô hình **CEO → Giám đốc MKT → Trưởng phòng vùng → đội AI** là hợp lý và mở rộng được. Nhưng cần **khởi động gọn, đúng nơi có tin**, rồi mở phòng theo số tin thật.

---

## 10. Lộ trình triển khai (sau khi chủ web duyệt)

| Đợt | Thời gian | Việc |
|---|---|---|
| 1 | Ngay khi duyệt | Tạo 3 trợ lý Trưởng phòng (BR-VT cũ, TP.HCM, Các tỉnh); nâng cấp Giám đốc MKT (thêm thứ Tư) và CEO AI (gom báo cáo); Biên tập viên và Fanpage chuyển sang nhận đơn; giảm thông báo lẻ |
| 2 | 1–2 tuần | Xưởng video: mẫu Shorts + chức năng "Kết nối YouTube" trên web; ô đồng ý dùng ảnh tin; chủ web tạo kênh và cấp quyền |
| 3 | Sau khi YouTube duyệt | Đăng video tự động 1/ngày |
| 4 | Khi vùng mới đủ ≥10 tin | Tách phòng vùng mới (Đông Nam Bộ / Miền Tây / Miền Trung / Miền Bắc) |

---

## Kế hoạch tuần
*(Giám đốc Marketing AI ghi ở đây mỗi Chủ nhật)*

- **Tuần 28/12–03/01/2027** (GĐ MKT ghi Chủ nhật 27/12):
  - **Tổng 14 bài Tin tức** (2 bài/ngày): Biên tập viên tin tức 7, Biên tập viên ngách 7.
  - **Suất từng phòng:**
    | Phòng | Bài Google | Bài Fanpage AI | Video | Từ khóa trọng tâm |
    |---|---|---|---|---|
    | BR-VT cũ | 3 (giảm 1: khu này đã nhiều bài, phòng chưa đặt đơn) | 14 (2 Trang × 7 ngày) | 0 | "mua đất Bà Rịa đi chung đường", "thuê mặt bằng Rạch Dừa Vũng Tàu", "mua nhà cũ Vũng Tàu gần biển", "đất Long Hương Bà Rịa" (Facebook) |
    | TP.HCM | 3 (thưởng 1: mọi đơn ✅ trong ≤2 ngày, tự sửa sai) | 5 | 0 | "bảng giá đất TP.HCM 2027, hệ số K", "địa chỉ mới nhà Bình Dương cũ trên sổ", "cho thuê nhà nguyên căn TP.HCM sau Tết" |
    | Các tỉnh | 3 (thưởng 1: ngoài TP.HCM tăng từ 3 lên 5 tin) | 5 | 0 | "biệt thự Nha Trang đất ở lâu dài", "mua nhà trong ngõ Hà Nội", "mua đất nền Cần Thơ" |
    | Toàn quốc | 5 (gồm Tin tuần 02/01) | 4 | 0 | "công chứng mua bán nhà đất từ 01/01/2027", "cho thuê nhà thông báo doanh thu trước 31/01/2027", "nhận biết tin chính chủ", "ký gửi nhà đất" |
  - **Lịch viết** (góc viết xem mục "(ưu tiên tuần 28/12)" trong SEO-KEYWORDS.md; có đơn chi tiết của phòng thì theo đơn):
    | Ngày | Biên tập viên tin tức | Biên tập viên ngách |
    |---|---|---|
    | 28/12 | Công chứng từ 01/01/2027 (Toàn quốc) | Đất Bà Rịa đi chung đường (BR-VT) |
    | 29/12 | Thông báo doanh thu cho thuê nhà (Toàn quốc) | Nhận biết tin chính chủ (Toàn quốc) |
    | 30/12 | Biệt thự Nha Trang (Các tỉnh) | Thuê mặt bằng Rạch Dừa (BR-VT) |
    | 31/12 | Bảng giá đất, hệ số K TP.HCM 2027 (TP.HCM) | Ký gửi nhà đất (Toàn quốc) |
    | 01/01 | Địa chỉ mới nhà Bình Dương cũ (TP.HCM) | Mua nhà cũ Vũng Tàu (BR-VT) |
    | 02/01 | Tin tuần (Toàn quốc) | Thuê nhà nguyên căn TP.HCM sau Tết (TP.HCM) |
    | 03/01 | Đất nền Cần Thơ (Các tỉnh, đơn thứ Bảy 02/01) | Nhà trong ngõ Hà Nội (Các tỉnh) |
  - Fanpage: hai Trang BR-VT ← BR-VT cũ; "Nhà Đất Chính Chủ" + "Nhà Đất Mặt Tiền" (14 bài) ← TP.HCM 5 / Các tỉnh 5 / toàn quốc 4. Dùng "Từ khóa Facebook tuần 28/12".
  - YouTube: chưa có kênh → 0 suất.
  - **Ghi chú cho Biên tập viên:**
    - **Tin Cần Thơ (KDC Thới Nhựt 2, 25/12) có dòng ghi nguồn từ web khác** → không dùng làm ví dụ, không dẫn link tới khi chủ web hỏi rõ người đăng. Bài lệ phí trước bạ 26/12 đã lỡ dùng tin này trong bảng tính thử.
    - **Công chứng:** các nguồn ghi khác nhau về ngày hiệu lực (01/01 hay 01/7/2027) và phạm vi → chỉ khẳng định điều có trong văn bản hoặc trang Bộ Tư pháp. Không viết "mua bán nhà đất hết phải công chứng".
    - **Hệ số K 2027:** chưa thấy văn bản ban hành tới 27/12 → kiểm tra lại ngày viết, chưa có thì nói rõ là chưa.
    - Bài ngách vẫn cần ≥3 tin công khai đúng phường/xã; các bài BR-VT tuần này là dạng kiến thức. Khu Đất Đỏ để sau 10/01/2027.
    - Mỗi bài mới link sang ≥1 bài cũ cùng chủ đề + trang khu vực. Giữ ≤1.300 chữ.
  - **Nhắc các phòng:** TP.HCM đặt đơn chi tiết cho bài 31/12, 01/01 ngay thứ Hai 28/12 (≤2 đơn mỗi lần). Các tỉnh đặt đơn thứ Bảy 02/01. BR-VT cũ: vẫn chưa có báo cáo hay đơn → GĐ giao thẳng. Trợ lý SEO kỹ thuật: xử lý 2 phiếu ⏳ (25/12, 26/12) thứ Hai 28/12 và **ghi báo cáo vào `reports/ky-thuat/`**.
  - Tách phòng: chưa vùng nào ngoài TP.HCM đủ ≥10 tin (Khánh Hòa, Đà Nẵng, Đồng Nai, Cần Thơ, Hà Nội mỗi nơi 1).
  - **Điều chỉnh giữa tuần (GĐ MKT 30/12):**
    - Đã dùng 6/14 bài Tin tức (28–30/12), đúng lịch: BR-VT cũ 2/3, TP.HCM 0/3, Các tỉnh 1/3, Toàn quốc 3/5. **Còn 8 suất 31/12–03/01: BR-VT cũ 1, TP.HCM 3, Các tỉnh 2, Toàn quốc 2** → giữ nguyên lịch viết ở trên. TP.HCM đã đặt đủ 3/3 đơn Google, không đặt thêm.
    - **Fanpage:** 12/28 bài. Hai Trang chung đã dùng 6/14: TP.HCM 1, Các tỉnh 4, toàn quốc 1. Chuyển 1 suất TP.HCM sang toàn quốc → còn 8 bài (31/12–03/01): **TP.HCM 3** (gồm đơn 30/12; thứ Sáu 01/01 đặt tối đa 2), **Các tỉnh 1, toàn quốc 4**.
    - **Bài 31/12 (hệ số K, bảng giá đất TP.HCM):** GĐ tìm lại 30/12 vẫn chỉ thấy tin đang xây dựng, chưa thấy văn bản ban hành. Theo các báo, đây là hai việc riêng: hệ số K 2027 do UBND quyết định; sửa bảng giá đất (NQ 87/2025/NQ-HĐND) do HĐND thông qua → bài đừng gộp làm một. Kiểm tra lại đúng ngày viết.
    - **Công chứng:** kết quả tìm kiếm 30/12 (Bộ Tư pháp, LuatVietnam, Thư Viện Pháp Luật) đều ghi Luật 04/2026/QH16 hiệu lực **01/01/2027**; phạm vi từng giao dịch nhà đất vẫn phải đối chiếu văn bản (GĐ mới đọc tóm tắt). Tài liệu nên mở: infographic "Từ ngày 01/01/2027 bỏ bắt buộc công chứng với 6 loại giao dịch" trên moj.gov.vn.
    - **Đất nền Cần Thơ (03/01):** tin Cần Thơ 25/12 chưa rõ nguồn → bài chỉ link /dang-tin/ và bài cũ, **tạm không link /nd_location/can-tho/** (trang này đang hiện đúng tin đó). Fanpage cũng tạm không dẫn trang này (bài 27/12 đã lỡ dẫn).
    - **Độ dài:** 3 trong 6 bài vượt 1.300 chữ, dài nhất 1.440 (biệt thự Nha Trang) → các bài còn lại giữ ≤1.300.
    - **Các tỉnh:** thứ Bảy 02/01 đặt đơn cho cả hai bài 03/01 (Cần Thơ, ngõ Hà Nội). **BR-VT cũ:** tới 30/12 vẫn chưa có báo cáo hay đơn → bài 01/01 "mua nhà cũ Vũng Tàu" viết theo SEO-KEYWORDS.md.
    - **Trợ lý SEO kỹ thuật (lượt thứ Năm 31/12):** (1) đưa mã giao diện 3.3.18 lên kho **trước** mọi lần cập nhật web; (2) xử lý phiếu 25/12; (3) kiểm tra H1 trang phường ngoài TP.HCM để đóng phiếu 26/12; (4) kiểm tra SSL có tự gia hạn không (TP.HCM ghi 30/12: còn 22 ngày); (5) ghi báo cáo `reports/ky-thuat/`.

- **Tuần 21/12–27/12** (đã kết thúc – kết quả xem `reports/giam-doc/tuan-2026-12-27.md`; GĐ MKT ghi Chủ nhật 20/12):
  - **Tổng 14 bài Tin tức** (2 bài/ngày): Biên tập viên tin tức 7 bài (gồm bài "Tin bất động sản tuần" thứ Bảy 26/12), Biên tập viên ngách 7 bài.
  - **Suất từng phòng:**
    | Phòng | Bài Google | Bài Fanpage AI | Video | Từ khóa trọng tâm |
    |---|---|---|---|---|
    | BR-VT cũ | 4 (2 ngách nếu đủ ≥3 tin + 2 kiến thức có link tin thật) | 14 (2 Trang × 7 ngày) | 0 | "tách thửa đất Bà Rịa 2026", "đất Nghĩa Thành Châu Đức", "mua đất sổ chung, giấy tay ở Bà Rịa", "kiểm tra quy hoạch thửa đất khu BR-VT cũ", "nhà đất Rạch Dừa Vũng Tàu" (Facebook) |
    | TP.HCM | 2 (kiến thức) | 5 | 0 | "sang tên nhà đất TP.HCM sau sáp nhập nộp ở đâu", "nhà ở xã hội Bình Dương cũ điều kiện mua", "nhà đất Thủ Dầu Một – Dĩ An chính chủ" (Facebook, mời đăng tin) |
    | Các tỉnh | 2 (kiến thức) | 4 | 0 | "biệt thự Nha Trang đất ở lâu dài hay có thời hạn", "nhà ở xã hội Cần Thơ 2027", "thủ tục mua nhà Hà Nội cho người ngoại tỉnh" |
    | Toàn quốc (BTV tin tức tự chọn trong Cụm 0) | 6 (gồm Tin tuần 26/12) | 5 | 0 | "mua nhà cuối năm hay sau Tết 2027" (viết trước 27/12), "Luật Đất đai sửa đổi 2026 điểm mới", "lệ phí trước bạ nhà đất 2026", "đất không sử dụng bị thu hồi khi nào", "cách chụp ảnh nhà đất để đăng tin bán nhanh" |
  - Fanpage: Trang BR-VT ("Nhà Đất Bà Rịa Vũng Tàu", "Nhà Đẹp Vũng Tàu") ← BR-VT cũ; "Nhà Đất Chính Chủ" + "Nhà Đất Mặt Tiền" (14 bài) ← TP.HCM 5 / Các tỉnh 4 / toàn quốc 5. Câu mở đầu + hashtag theo "Từ khóa Facebook tuần 21/12" trong SEO-KEYWORDS.md.
  - YouTube: chưa có kênh → 0 suất (giữ ý video mỗi Chủ nhật).
  - **Ghi chú cho Biên tập viên:**
    - Phòng BR-VT cũ **3 tuần chưa có báo cáo/đơn** → GĐ MKT giao thẳng: BTV ngách lấy lần lượt các mục "(ưu tiên tuần 21/12)" của Cụm 1 trong SEO-KEYWORDS.md. Bài ngách cần ≥3 tin công khai ở đúng xã/phường; chưa đủ thì viết dạng kiến thức, không nêu số tin.
    - Tránh lặp: P. Bà Rịa/Tam Long (đã 7 bài), Xã Đất Đỏ (bài 11/12 – để sau 10/01/2027), đặt cọc (20/12), thuế TNCN (18/12), quy hoạch Thủ Đức (19/12). Mỗi bài mới link sang ≥1 bài cũ cùng chủ đề + trang khu vực.
    - Đồng Nai là **thành phố trực thuộc TW từ 30/4/2026** → ghi "thành phố Đồng Nai" trong bài/bài Facebook mới.
    - Luật/nghị định 2026 (Luật 47/2026/QH16, NĐ 253/2026): chỉ viết điều đã có trong văn bản/nguồn báo chính thống, có link; điểm chưa có hướng dẫn thì ghi rõ "chưa có hướng dẫn".
    - Tuần có Giáng sinh, sát Tết dương lịch → bài thời điểm ("mua nhà trước Tết", "cho thuê dịp Tết") đăng trong 21–27/12.
  - **Nhắc các phòng:** TP.HCM, Các tỉnh đặt đơn như tuần trước (mỗi lần ≤2 đơn, có link đích). **BR-VT cũ** lần chạy tới phải ghi báo cáo `reports/brvt/` + đặt ít nhất 1 đơn Facebook; đến thứ Tư 23/12 vẫn chưa có → GĐ báo CEO để chủ web kiểm tra lịch chạy của trợ lý này.
  - Chưa vùng nào ngoài TP.HCM đủ ≥10 tin (Đà Nẵng 1, Khánh Hòa 1, Đồng Nai 1 – báo cáo Các tỉnh 19/12) → chưa tách phòng.
  - **Điều chỉnh giữa tuần (GĐ MKT 23/12):**
    - Đã dùng 6/14 bài Tin tức (21–23/12): BR-VT cũ **4/4** (giá đất theo m² 21/12, tách thửa 21/12, sổ chung – giấy tay 22/12, quy hoạch 23/12), TP.HCM 1/2 (sang tên 22/12), Các tỉnh 1/2 (nhà ở xã hội Cần Thơ 23/12), Toàn quốc 0/6. **Còn 8 suất 24–27/12: TP.HCM 1, Các tỉnh 1, Toàn quốc 6; BR-VT cũ hết suất.**
    - **Biên tập viên ngách** (24–27/12, suất Toàn quốc, có link tin thật, không viết thêm bài riêng về BR-VT): "cho thuê nhà dịp Tết ngắn hạn" → "cách chụp ảnh nhà đất để đăng tin bán nhanh" → "lệ phí trước bạ nhà đất 2026" → "đất không sử dụng bị thu hồi khi nào".
    - **Biên tập viên tin tức:** 24/12 "Luật Đất đai 2026: điểm mới"; 25/12 đơn TP.HCM "nhà ở xã hội Bình Dương cũ"; 26/12 Tin tuần; 27/12 đơn Các tỉnh (đặt thứ Bảy 26/12; chưa có đơn thì viết "biệt thự Nha Trang đất ở lâu dài hay có thời hạn").
    - **Luật 47/2026/QH16** là Luật Đất đai mới, hiệu lực chung **01/7/2027** (một số điều có mốc riêng); hiện vẫn theo Luật Đất đai 2024 → hai bài "điểm mới" và "đất không sử dụng" phải ghi rõ quy định nào đang áp dụng, quy định nào chưa.
    - Bỏ "mua nhà cuối năm hay sau Tết 2027": đã có bài 10/12, Fanpage đã dẫn link 23/12.
    - **Fanpage:** 12/28 bài, không lỗi. Hai Trang chung đã dùng 6/14: TP.HCM 2, Các tỉnh 3, toàn quốc 1; còn 8: TP.HCM 3 (gồm 1 đơn ⏳), Các tỉnh 1, toàn quốc 4. TP.HCM đặt tối đa 2 đơn thứ Sáu 25/12.
    - **BR-VT cũ:** tới 23/12 vẫn chưa có báo cáo `reports/brvt/` và chưa đặt đơn → GĐ **báo CEO** để chủ web kiểm tra lịch chạy. Trong lúc chờ, GĐ tiếp tục giao thẳng từ khóa.

- **Tuần 14/12–20/12** (đã kết thúc – kết quả xem `reports/giam-doc/tuan-2026-12-20.md`; GĐ MKT ghi Chủ nhật 13/12):
  - **Tổng 14 bài Tin tức** (2 bài/ngày): Biên tập viên tin tức 7 bài (kiến thức/pháp lý), Biên tập viên ngách 7 bài.
  - **Suất từng phòng:**
    | Phòng | Bài Google | Bài Fanpage AI | Video | Từ khóa trọng tâm |
    |---|---|---|---|---|
    | BR-VT cũ | 4 (3 ngách + 1 kiến thức) | 14 (2 Trang × 7 ngày) | 0 | "lộ giới chỉ giới xây dựng nhà mặt tiền", "chuyển đất vườn lên thổ cư", "nhà đất Rạch Dừa Vũng Tàu", "đất Phước Hải Đất Đỏ gần biển", "giá đất Bà Rịa 2026" (giá rao theo phường) |
    | TP.HCM | 2 | 5 | 0 | "nhà đất TP.HCM dưới 2 tỷ", "căn hộ Thủ Đức chính chủ", "kiểm tra quy hoạch thửa đất TP.HCM" |
    | Các tỉnh | 2 (tuần trước 1, +1 thưởng vì 2 đơn ✅ trong 1 ngày) | 4 | 0 | "hợp đồng thuê căn hộ Đà Nẵng", "Biên Hòa sau sáp nhập ghi địa chỉ", "biệt thự Nha Trang đất ở lâu dài hay có thời hạn" |
    | Toàn quốc (BTV tin tức tự chọn trong Cụm 0/4) | 6 | 5 | 0 | "đăng tin cho thuê nhà miễn phí", "thuế TNCN khi bán nhà đất 2026", "đặt cọc mua đất an toàn" |
  - Fanpage: Trang BR-VT ("Nhà Đất Bà Rịa Vũng Tàu", "Nhà Đẹp Vũng Tàu") ← BR-VT cũ; "Nhà Đất Chính Chủ" + "Nhà Đất Mặt Tiền" (14 bài) ← TP.HCM 5 / Các tỉnh 4 / toàn quốc 5.
  - YouTube: Xưởng video chưa chạy (chưa có kênh) → 0 suất; Trợ lý Fanpage cứ giữ 3 ý video mỗi Chủ nhật để dùng khi mở.
  - **Ghi chú cho Biên tập viên:**
    - Khu Bà Rịa/Tam Long đã 5 bài trong 9 ngày → tuần này **không** viết thêm bài ngách chỉ về P. Bà Rịa/Tam Long; bài ngách BR-VT phải ở khu khác (Phước Hải, Long Điền, Châu Pha, Vũng Tàu) khi đủ ≥3 tin, chưa đủ thì đổi sang bài kiến thức có link về tin thật.
    - Bài ngách cần ≥3 tin công khai; không đủ thì báo phòng đặt đơn, đừng ép.
    - Mỗi bài mới link sang ≥1 bài cũ cùng khu và trang khu vực.
  - **Nhắc các phòng:** tuần 08–14/12 **chưa có báo cáo nào của phòng BR-VT cũ và TP.HCM** trong `reports/brvt/`, `reports/hcm/`, chưa đặt đơn. Hai phòng phải ghi báo cáo + đặt đơn ngay lần chạy đầu tuần. Đến thứ Tư 16/12 TP.HCM vẫn chưa đặt đơn → GĐ MKT chuyển 2 suất sang Các tỉnh/toàn quốc.
  - Chưa vùng nào ngoài TP.HCM đủ ≥10 tin (Đà Nẵng 1, Khánh Hòa 1, Đồng Nai 1) → chưa tách phòng.
  - **Điều chỉnh giữa tuần (GĐ MKT 16/12):**
    - Đã dùng 6/14 bài Tin tức (14–16/12): BR-VT cũ 3/4 (đất vườn lên thổ cư 14/12, giá đất Bà Rịa 15/12, lộ giới 16/12), TP.HCM 1/2 (căn hộ Thủ Đức – đơn 14/12), Các tỉnh 1/2 (giá đất Đà Nẵng 16/12, BTV tự chọn), Toàn quốc 1/6 (nhà đất TP.HCM dưới 2 tỷ 14/12). **Còn 8 suất 17–20/12: BR-VT 1, TP.HCM 1, Các tỉnh 1, Toàn quốc 5.**
    - Không phòng nào vượt suất, không đơn ⏳ trong bảng Đơn đặt hàng → không hủy đơn nào.
    - **Biên tập viên ngách** còn 4 lượt nhưng BR-VT cũ chỉ còn 1 suất và khu khác chưa đủ ≥3 tin → 3 lượt còn lại viết bài **kiến thức có link về tin thật** lấy từ suất Toàn quốc: "đặt cọc mua đất an toàn", "thuế TNCN khi bán nhà đất 2026", "đăng tin cho thuê nhà miễn phí". **Biên tập viên tin tức** dùng 2 suất Toàn quốc còn lại + suất TP.HCM/Các tỉnh khi có đơn.
    - **TP.HCM:** đặt đơn suất 2/2 ("kiểm tra quy hoạch thửa đất TP.HCM") + 3 đơn Fanpage còn lại ngay hôm nay/lần chạy tới; quá thứ Sáu 18/12 chưa đặt → suất chuyển về Toàn quốc.
    - **Các tỉnh:** chưa có báo cáo/đơn tuần này; bài Đà Nẵng 16/12 đã tính 1 suất. Thứ Bảy 19/12 đặt đơn suất còn lại (gợi ý "hợp đồng thuê căn hộ Đà Nẵng" – không trùng bài giá đất Đà Nẵng 16/12) + 3 đơn Fanpage.
    - **BR-VT cũ:** vẫn **chưa có báo cáo nào** trong `reports/brvt/`, chưa đặt đơn; biên tập viên đang tự chọn từ khóa thay phòng. Lần chạy tới phải ghi báo cáo + đặt đơn suất ngách cuối (khu ngoài Bà Rịa/Tam Long, nếu không đủ tin thì đơn kiến thức "kiểm tra quy hoạch thửa đất khu BR-VT cũ").

- **Tuần 08/12–14/12** (đã kết thúc – kết quả xem `reports/giam-doc/tuan-2026-12-13.md`):
  - Suất bài ngách: BR-VT cũ 5 (ưu tiên Tam Long, Bà Rịa, Đất Đỏ, Long Điền), TP.HCM 1, Các tỉnh 1 (bài kiến thức Khánh Hòa + mời đăng tin).
  - Suất Fanpage AI: BR-VT cũ ≈ 2 Trang × 7 ngày; TP.HCM/toàn quốc ≈ 2 Trang × 7 ngày.
  - YouTube: chưa có kênh – Xưởng video chưa chạy (đợt 2).
  - Từ khóa toàn quốc của tuần: "đăng tin nhà đất miễn phí", "nhà đất chính chủ", "địa chỉ mới sau sáp nhập ghi sổ đỏ".
  - **Nhắc giữa tuần (GĐ MKT 09/12):** bảng "Đơn đặt hàng" còn trống – chưa phòng nào đặt đơn. Trưởng phòng BR-VT cũ (10:40) và TP.HCM (thứ Sáu 11/12) **đặt đơn ngay lần chạy tới** (mỗi đơn 1 dòng, có link đích). Phòng Các tỉnh đặt đơn thứ Bảy 12/12. Biên tập viên ngách: khi chưa có đơn, viết theo mục `[ ]` đầu Cụm 1 (BR-VT cũ) trong SEO-KEYWORDS.md và tự kiểm tra /tin-tuc/ tránh trùng.

## Phiếu yêu cầu kỹ thuật
*(Trưởng phòng ghi; Trợ lý SEO kỹ thuật xử lý thứ Hai/thứ Năm, đánh dấu ✅ dd/mm + phiên bản, hoặc ❌ + lý do)*

| Ngày | Phòng | Trang | Yêu cầu | Trạng thái |
|---|---|---|---|---|
| 12/12 | Các tỉnh | /nd_location/khanh-hoa/, /nd_location/da-nang/, /nd_location/dong-nai/ (trang tỉnh nói chung) | Tiêu đề chỉ là "Khánh Hòa \| NHADATVN.VN" → đề xuất mẫu "Nhà đất {Tỉnh} – mua bán, cho thuê chính chủ \| NHADATVN.VN" + 1 đoạn giới thiệu ngắn (tên cũ sau sáp nhập, số tin đang có, nút đăng tin miễn phí). Không tạo trang mới | ⏳ (GĐ 16/12: tồn 4 ngày, chưa có báo cáo `reports/ky-thuat/`; Trợ lý SEO kỹ thuật xử lý trong lượt thứ Năm 17/12 – trang phường đã đúng mẫu theo phòng TP.HCM 14/12, chỉ còn trang tỉnh); **Các tỉnh kiểm tra 19/12: 3 trang tỉnh đã có tiêu đề đúng mẫu "Nhà đất {Tỉnh} – mua bán, cho thuê chính chủ" – chờ kỹ thuật đánh dấu ✅**) → ✅ 20/12 (GĐ MKT đóng phiếu theo kiểm tra của Các tỉnh 19/12; phần "đoạn giới thiệu ngắn" nếu còn thiếu thì Các tỉnh mở phiếu mới) |
| 25/12 | TP.HCM | Cột bên trang chi tiết tin (khung "Tin nổi bật tại {phường}"), vd /nha-dat/ban-nha-moi-dep-mat-tien-duong-40-phuong-thu-duc-p/, /nha-dat/nha-pho-cho-thue/ (An Khánh) | Khung ghi "Tin nổi bật tại Phường Thủ Đức" nhưng cả 5 tin đều ở khu Bà Rịa – Vũng Tàu cũ; An Khánh cũng vậy (3 tin). Nguyên nhân: `plugin/nhadep-ai-core/includes/property-sidebar.php`, hàm `hot()` lấy bù tin toàn tỉnh khi phường thiếu tin, còn `render()` luôn in tên phường. Đề xuất: có tin lấy bù từ ngoài phường thì đổi tiêu đề thành "Tin nổi bật tại {tỉnh/thành}" (hoặc "Tin khác tại…") và thêm tên phường vào từng tin. Lưu ý danh sách được nhớ tạm 1 giờ | (TP.HCM kiểm tra 28/12: web thật vẫn còn lỗi ở cả 3 tin Thủ Đức, An Khánh, Bến Thành; kiểm tra lại 30/12: vẫn còn lỗi ở cả 3 tin; 01/01, web đã lên Core 3.48.1: vẫn còn lỗi ở cả 3 tin) ⏳ **GĐ 30/12: tồn 5 ngày, quá hạn** – làm lượt thứ Năm 31/12, sau khi đưa giao diện 3.3.18 lên kho |
| 26/12 | Các tỉnh | Trang phường/xã, vd /nd_location/phuong-tan-an-31147/ (Cần Thơ), /nd_location/phuong-ha-dong-09556/ (Hà Nội) | Tiêu đề, H1 và mô tả chỉ ghi "Nhà đất Phường Tân An", không có tên tỉnh/thành → người tìm (và Google) khó biết phường ở đâu, dễ lẫn với phường trùng tên ở tỉnh khác. Đề xuất: "Nhà đất Phường Tân An, Cần Thơ – mua bán, cho thuê chính chủ". Chỗ sửa: `theme/nhadep-ai-theme/seo.php`, bộ lọc `document_title_parts` (nhánh `is_tax('nd_location')`), cùng H1 và mô tả của trang khu vực. Không đổi đường dẫn, không tạo trang mới | (TP.HCM kiểm tra 28/12: trên web thật, tiêu đề và mô tả trang P. Thủ Đức, An Khánh, Bến Thành đã có "Hồ Chí Minh", tiêu đề trang P. Tân An đã có "Cần Thơ"; chưa xem H1. Web chạy giao diện 3.3.18 nhưng kho mới có 3.3.17 → chờ Trợ lý SEO kỹ thuật đưa mã lên kho rồi đánh dấu ✅) ⏳ **GĐ 30/12: tồn 4 ngày** – TP.HCM 30/12 xác nhận tiêu đề, H1, mô tả đã đúng ở 3 trang phường TP.HCM; còn kiểm tra H1 trang P. Tân An, P. Hà Đông và đưa mã lên kho. **TP.HCM 01/01: H1 hai trang này đã có "Cần Thơ", "Hà Nội"; kho đã có giao diện 3.3.21, trùng bản trên web → đủ điều kiện đóng, chờ kỹ thuật đánh dấu ✅**. **Các tỉnh (phòng mở phiếu) kiểm tra 02/01: tiêu đề, H1, mô tả đúng ở P. Tân An, P. Hà Đông, P. Hồng Ngự → đồng ý đóng** |
| 27/12 | GĐ MKT (chuyển từ Biên tập viên tin tức 25/12) | Bài /2026/12/23/nha-o-xa-hoi-can-tho-2027-them-1-234-can-dieu-kien-mua-the-nao/ | Bài viết nhà ở Sóc Trăng cũ "cũng là nhà tại Cần Thơ". Theo khoản 1 Điều 9 NQ 201/2025/QH15 (Biên tập viên đọc qua phần tóm tắt), điều kiện nhà ở xét theo tỉnh **trước** sắp xếp → câu này có khả năng sai. Cần đối chiếu văn bản gốc rồi sửa câu đó và phần "Nên chuẩn bị gì". Đây là sửa nội dung bài, không phải sửa code | ⏳ **chờ chủ web đồng ý** (CEO AI hỏi), chưa có thì không sửa |

## Đơn đặt hàng
*(Trưởng phòng ghi; bên thực hiện đánh dấu ✅ dd/mm + link)*

| Ngày | Phòng | Kênh | Từ khóa / chủ đề | Link đích | Ghi chú | Trạng thái |
|---|---|---|---|---|---|---|
| 12/12 | Các tỉnh | Google (bài ngách/kiến thức) | "mua đất Khánh Hòa cần kiểm tra gì" – Khánh Hòa (gồm Ninh Thuận cũ) sau sáp nhập: địa chỉ mới trên giấy tờ, kiểm tra quy hoạch ven biển, đất rừng/đất nông nghiệp, tách thửa; cuối bài mời đăng tin miễn phí | https://nhadatvn.vn/nd_location/khanh-hoa/ + https://nhadatvn.vn/dang-tin/ | Link nội bộ sang bài "Sổ đỏ sau sáp nhập tỉnh 2026" (08/12) và tin biệt thự Nha Trang đang có; không bịa giá/quy hoạch, nêu nguồn văn bản; không lặp ý bài 08/12 || ✅ 13/12 https://nhadatvn.vn/2026/12/13/mua-dat-khanh-hoa-sau-sap-nhap-can-kiem-tra-gi-truoc-khi-dat-coc/ (Biên tập viên tin tức viết dạng bài kiến thức; trước đó: BTV ngách 12/12: Khánh Hòa chỉ có 1 tin, chưa đủ ≥3 tin cho bài ngách → không nhận; đề nghị Biên tập viên tin tức viết dạng bài kiến thức) |
| 12/12 | Các tỉnh | Facebook (Trang "Nhà Đất Chính Chủ"/"Nhà Đất Mặt Tiền") | "nhà phố Biên Hòa Đồng Nai" – 4 điều cần xem trước khi mua shophouse khu đô thị (sổ riêng từng căn, phí quản lý, quy định kinh doanh, địa chỉ phường mới) | https://nhadatvn.vn/nd_location/dong-nai/ | Giá trên web ghi "giá rao"; không ghi tên/SĐT người đăng; hashtag #nhadatchinhchu #nhadatDongNai #dangtinmienphi; tránh trùng bài phòng trọ Đà Nẵng đã đăng 12/12 | ✅ 13/12 Trang Nhà Đất Chính Chủ 16:30 |
| 14/12 | TP.HCM | Google (bài kiến thức – suất 1/2 tuần 14/12) | "mua căn hộ chính chủ Thủ Đức cần kiểm tra gì" – phường Thủ Đức (TP Thủ Đức cũ) sau sáp nhập: sổ hồng riêng/đã ra sổ chưa, bên bán đúng chủ sở hữu, phí bảo trì 2% đã nộp chưa, phí quản lý, hợp đồng đặt cọc, ghi địa chỉ phường mới; cuối bài mời chủ căn hộ Thủ Đức đăng tin miễn phí | https://nhadatvn.vn/nd_location/phuong-thu-duc-26824/ + https://nhadatvn.vn/dang-tin/ | Web **chưa có tin căn hộ** ở Thủ Đức (cả khu chỉ 1 tin nhà mặt tiền) → viết dạng kiến thức, KHÔNG gọi là "bài ngách"/không nêu số tin; nêu nguồn văn bản (Luật Nhà ở 2023, Luật Kinh doanh BĐS 2023); không bịa giá căn hộ; link sang bài "Nhà đất TP.HCM dưới 2 tỷ…" (14/12) và trang khu vực TP.HCM | ✅ 15/12 https://nhadatvn.vn/2026/12/15/mua-can-ho-chinh-chu-thu-duc-6-diem-phap-ly-can-kiem-tra-truoc-khi-dat-coc/ |
| 14/12 | TP.HCM | Facebook (Trang "Nhà Đất Mặt Tiền" – suất 1/5 tuần 14/12) | "cho thuê nhà nguyên căn TP.HCM" – 5 điều cần ghi trong hợp đồng thuê nhà nguyên căn (cọc, thời hạn, tăng giá, sửa chữa, đăng ký tạm trú); câu đầu có từ khóa; ví dụ tin cho thuê nhà phố phường An Khánh (Thủ Thiêm cũ) đang có trên web | https://nhadatvn.vn/nd_location/phuong-an-khanh-27094/ | Giá ghi "giá rao"; không ghi tên/SĐT người đăng, không dùng ảnh tin; hashtag #nhadatHCM #chothuenha #dangtinmienphi; không trùng bài "khách đang tìm gì" 14/12 và bài cho thuê toàn quốc 14/12 – nên đăng từ thứ Tư 16/12 | ✅ 16/12 Trang Nhà Đất Mặt Tiền 16:30 |
| 18/12 | TP.HCM | Google (bài kiến thức – suất 2/2 tuần 14/12) | "kiểm tra quy hoạch nhà đất Thủ Đức, Thủ Thiêm (P. An Khánh) trước khi đặt cọc" – TP.HCM cũ sau sáp nhập: tra thông tin quy hoạch qua kênh chính thức của TP.HCM, xin thông tin tại UBND phường/văn phòng đăng ký đất đai, đọc lộ giới, đất dính quy hoạch/hành lang; ghi đúng tên phường mới; cuối bài mời chủ nhà Thủ Đức – An Khánh đăng tin miễn phí | https://nhadatvn.vn/nd_location/phuong-thu-duc-26824/ + https://nhadatvn.vn/nd_location/phuong-an-khanh-27094/ + https://nhadatvn.vn/dang-tin/ | Bài kiến thức (khu chỉ có 1–2 tin, không gọi "bài ngách", không nêu số tin); KHÔNG nói về khu BR-VT cũ (tránh trùng bài lộ giới Bà Rịa 16/12 – chỉ link sang); nêu nguồn văn bản (Luật Đất đai 2024), không bịa quy hoạch/giá; link sang bài căn hộ Thủ Đức 15/12. Viết 19–20/12 (BTV tin tức hoặc ngách) | ✅ 19/12 https://nhadatvn.vn/2026/12/19/kiem-tra-quy-hoach-nha-dat-thu-duc-an-khanh-truoc-khi-dat-coc/ (Biên tập viên ngách, bài kiến thức) |
| 18/12 | TP.HCM | Facebook (Trang "Nhà Đất Chính Chủ" – suất 2/5 tuần 14/12) | "nhà đất Bình Dương chính chủ" – Bình Dương cũ nay thuộc TP.HCM: 3 điều chủ nhà nên ghi khi rao (địa chỉ phường mới + tên cũ trong ngoặc, pháp lý sổ, giá rao rõ ràng); câu đầu có từ khóa; lời mời đăng tin miễn phí, không hết hạn | https://nhadatvn.vn/dang-tin/ + https://nhadatvn.vn/nd_location/ho-chi-minh/ | Web **chưa có tin ở Bình Dương cũ** → không nêu số tin/giá; không trùng bài Biên Hòa (18/12) và Long Hưng (Trang Mặt Tiền 18/12); hashtag #nhadatchinhchu #nhadatHCM #dangtinmienphi; đăng 19 hoặc 20/12 lúc 16:30 | ✅ 19/12 Trang Nhà Đất Chính Chủ 16:30 |
| 19/12 | Các tỉnh | Google (bài kiến thức – suất 2/2 tuần 14/12) | "hợp đồng thuê căn hộ Đà Nẵng cần lưu ý gì" – đặt cọc (mức, điều kiện trả), thời hạn và gia hạn, phí quản lý/điện nước, tình trạng nội thất bàn giao, đăng ký tạm trú, ghi địa chỉ phường mới (P. An Hải – Sơn Trà cũ); cuối bài mời chủ căn hộ Đà Nẵng đăng tin cho thuê miễn phí | https://nhadatvn.vn/nd_location/phuong-an-hai-20275/ + https://nhadatvn.vn/nd_location/da-nang/ + https://nhadatvn.vn/dang-tin/ | Đà Nẵng chỉ 1 tin (cho thuê căn hộ An Hải) → bài kiến thức, không gọi "các căn đang cho thuê", giá ghi "giá rao"; link nội bộ sang bài "Giá đất Đà Nẵng 2026" (16/12) và "Đăng tin cho thuê nhà miễn phí" (17/12), không lặp ý; nêu nguồn luật (Bộ luật Dân sự, Luật Nhà ở), không bịa số liệu; viết 19–20/12 | ✅ 20/12 https://nhadatvn.vn/2026/12/20/hop-dong-thue-can-ho-da-nang-6-dieu-can-ghi-ro-truoc-khi-dat-coc/ (Biên tập viên tin tức, bài kiến thức) |
| 19/12 | Các tỉnh | Facebook (Trang "Nhà Đất Chính Chủ" – suất Các tỉnh tuần 14/12) | "nhà đất Hà Nội chính chủ" – Hà Nội sau sáp nhập (bỏ cấp quận/huyện): 3 điều chủ nhà nên ghi khi rao (phường/xã mới + tên cũ trong ngoặc, pháp lý sổ, giá rao rõ ràng); câu đầu có từ khóa; lời mời đăng tin miễn phí, không hết hạn | https://nhadatvn.vn/dang-tin/ | Web **chưa có tin ở Hà Nội** → không nêu số tin/giá; không trùng bài Cần Thơ (Trang Mặt Tiền 19/12) và Bình Dương (Trang Chính Chủ 19/12); hashtag #nhadatchinhchu #nhadatHaNoi #dangtinmienphi; đăng 20/12 lúc 16:30 | ✅ 20/12 Trang Nhà Đất Chính Chủ 16:30 |
| 21/12 | TP.HCM | Google (bài kiến thức – suất 1/2 tuần 21/12) | "sang tên nhà đất TP.HCM sau sáp nhập nộp hồ sơ ở đâu" – ví dụ nhà riêng P. Bến Thành (Quận 1 cũ) và P. Thủ Đức: nơi nộp (chi nhánh văn phòng đăng ký đất đai / bộ phận một cửa phường, nộp trực tuyến), giấy tờ cần chuẩn bị, ghi đúng tên phường mới trên hợp đồng công chứng, thời gian xử lý; cuối bài mời chủ nhà TP.HCM đăng tin miễn phí | https://nhadatvn.vn/nd_location/phuong-ben-thanh-26743/ + https://nhadatvn.vn/nd_location/phuong-thu-duc-26824/ + https://nhadatvn.vn/dang-tin/ | Bài kiến thức (mỗi phường 1 tin – không gọi "bài ngách", không nêu số tin); thuế/phí chỉ tóm 1 câu và link sang bài "Thuế TNCN khi bán nhà đất 2026" (18/12) + bài lệ phí trước bạ nếu đã đăng, không lặp; link bài quy hoạch Thủ Đức – An Khánh (19/12); chỉ ghi thủ tục theo Luật Đất đai 2024/nguồn chính thức TP.HCM có link, điểm chưa có hướng dẫn thì ghi rõ; không liệt kê phường cũ gộp vào nếu chưa đối chiếu nguồn; viết 22–24/12 | ✅ 22/12 https://nhadatvn.vn/2026/12/22/sang-ten-nha-dat-tp-hcm-sau-sap-nhap-nop-ho-so-o-dau-can-giay-to-gi/ |
| 21/12 | TP.HCM | Facebook (Trang "Nhà Đất Chính Chủ" – suất 1/5 tuần 21/12) | "nhà riêng Bến Thành (Quận 1 cũ) chính chủ" – 3 điều người mua nhà hẻm trung tâm nên xem: sổ hồng và đúng chủ, hẻm rộng bao nhiêu (xe hơi vào được không), ghi địa chỉ phường mới trên giấy tờ; câu đầu có từ khóa; giới thiệu tin bán nhà riêng P. Bến Thành đang có trên web; lời mời chủ nhà trung tâm đăng tin miễn phí, không hết hạn | https://nhadatvn.vn/nd_location/phuong-ben-thanh-26743/ | Giá ghi "giá rao", không ghi tên/SĐT người đăng, không dùng ảnh tin; không trùng bài "Mua nhà đất TP.HCM cuối năm – khách đang tìm" (Trang Mặt Tiền 21/12) và bài Bình Dương (18/12); hashtag #nhadatchinhchu #nhadatHCM #dangtinmienphi; đăng 22 hoặc 23/12 lúc 16:30 | ✅ 22/12 Trang Nhà Đất Chính Chủ 16:30 |
| 23/12 | TP.HCM | Google (bài kiến thức – suất 2/2 tuần 21/12) | "nhà ở xã hội Bình Dương cũ (Dĩ An, Phú Lợi) điều kiện mua 2027" – góc: **lỡ đợt nhận hồ sơ tháng 12 thì chuẩn bị gì cho đợt sau**; cách tính "chưa có nhà tại tỉnh/thành có dự án" khi Bình Dương, BR-VT cũ đã thuộc TP.HCM; giấy tờ cần giữ; theo dõi thông báo Sở Xây dựng TP.HCM ở đâu; cuối bài mời chủ nhà Dĩ An – Thủ Dầu Một – Thuận An đăng tin bán/cho thuê miễn phí | https://nhadatvn.vn/nha-dat/?nd_location=ho-chi-minh + https://nhadatvn.vn/dang-tin/ | Theo báo: Phú Lợi hết hạn 20/12, Dĩ An hết hạn **23/12** → KHÔNG viết "đang nhận hồ sơ", kiểm tra lại có gia hạn không; giá bán dự án Dĩ An các nguồn ghi khác nhau (23,5 và 24,16 triệu/m²) → chỉ nêu nếu xác minh được, kèm nguồn. Khác bài Cần Thơ 23/12: điều kiện chung (NĐ 54/2026, NĐ 136/2026) chỉ tóm ngắn rồi link sang; nêu Luật Nhà ở sửa đổi hiệu lực 01/07/2027 (bán lại sau 5 năm). Phân biệt P. Phú Lợi TP.HCM với P. Phú Lợi Cần Thơ. Web chưa có tin ở Bình Dương cũ → không nêu số tin. Link bài tin tuần 19/12, vay mua nhà 17/12. Viết 25–27/12 | ✅ 25/12 https://nhadatvn.vn/2026/12/25/nha-o-xa-hoi-binh-duong-cu-2027-dieu-kien-mua-va-ho-so-can-chuan-bi/ |
| 23/12 | TP.HCM | Facebook (Trang "Nhà Đất Mặt Tiền" – suất 2/5 tuần 21/12) | "nhà đất Thủ Dầu Một – Dĩ An chính chủ" – góc: **3 câu người mua/người thuê hay hỏi chủ nhà** (sổ riêng hay sổ chung, đường trước nhà rộng bao nhiêu, đang ở hay đang cho thuê) – ghi sẵn trong tin để đỡ phải trả lời lại; câu đầu có từ khóa; mời đăng tin miễn phí, không hết hạn | https://nhadatvn.vn/dang-tin/ | Web **chưa có tin ở Bình Dương cũ** → không nêu số tin/giá; không lặp bài Bình Dương 19/12 (Trang Chính Chủ – địa chỉ, pháp lý, giá rao); không liệt kê phường cũ gộp vào phường mới nếu chưa đối chiếu NQ 1685/NQ-UBTVQH15; hashtag #nhadatchinhchu #nhadatHCM #dangtinmienphi; đăng 25 hoặc 26/12 lúc 16:30 | ✅ 25/12 Trang Nhà Đất Mặt Tiền 16:30 |
| 25/12 | TP.HCM | Facebook (Trang "Nhà Đất Mặt Tiền" – suất 5/5 tuần 21/12) | "cho thuê nhà Thảo Điền (P. An Khánh) làm lớp yoga, quán cà phê nhỏ" – góc: **4 câu hỏi chủ nhà trước khi thuê nhà ở để kinh doanh** (có cho kinh doanh và đăng ký địa chỉ kinh doanh không, được sửa chữa tới đâu và ai chịu chi phí, chỗ để xe và giờ hoạt động, thời hạn thuê và cách tăng giá); câu đầu có từ khóa; giới thiệu tin cho thuê nhà sân vườn 144 m² P. An Khánh đang có trên web | https://nhadatvn.vn/nd_location/phuong-an-khanh-27094/ | Đã mở tin ra đọc 25/12: 12 × 12 m, sân vườn nhỏ, giá rao 60 triệu/tháng, người đăng ghi hợp lớp học, yoga, cà phê, showroom → kiểm tra tin còn hiển thị trước khi đăng, giá ghi "giá rao"; không ghi số nhà, tên/SĐT, không dùng ảnh tin; không khẳng định nhà đã được phép kinh doanh; không nêu số tin; không lặp bài hợp đồng thuê 16/12 và bài thuê nhà trước Tết 24/12; hashtag #chothuenha #nhadatHCM #dangtinmienphi; đăng 27/12 lúc 16:30 (chậm nhất 28/12) | ✅ 27/12 Trang Nhà Đất Mặt Tiền 16:30 |
| 26/12 | Các tỉnh | Google (bài kiến thức – suất 2/2 tuần 21/12) | "thủ tục mua nhà Hà Nội cho người ngoại tỉnh" – các bước từ xem sổ, đặt cọc, công chứng, nộp thuế/lệ phí tới sang tên; người chưa có thường trú Hà Nội cần chuẩn bị giấy tờ gì; ghi địa chỉ phường mới (ví dụ P. Hà Đông) kèm tên cũ trong ngoặc vì không còn cấp quận/huyện; cuối bài mời chủ nhà Hà Nội đăng tin miễn phí | https://nhadatvn.vn/nd_location/ha-noi/ + https://nhadatvn.vn/nd_location/phuong-ha-dong-09556/ + https://nhadatvn.vn/dang-tin/ | Hà Nội mới có 1 tin (nhà riêng khu Mỗ Lao, P. Hà Đông, đăng 25/12) → bài kiến thức, không gọi "bài ngách"; chỉ link trang khu vực, **không trích diện tích/số tầng của tin** vì số liệu trong tin đang lệch nhau. Thuế và đặt cọc chỉ tóm 1 câu rồi link bài 18/12, 20/12; tính tiền vay link bài 17/12; không lặp bài Fanpage 24/12 (chọn chỗ làm hay số tiền trước). Căn cứ luật đang áp dụng (Luật Đất đai 2024), có link nguồn; Luật 47/2026/QH16 chưa hiệu lực chung tới 01/7/2027; điểm chưa kiểm chứng thì ghi rõ. Viết 27/12, thay cho gợi ý "biệt thự Nha Trang" (chuyển tuần sau) | ✅ 27/12 https://nhadatvn.vn/2026/12/27/thu-tuc-mua-nha-ha-noi-cho-nguoi-ngoai-tinh-5-buoc-va-giay-to-can-co/ |
| 28/12 | TP.HCM | Google (bài kiến thức – suất 1/3 tuần 28/12) | "bảng giá đất TP.HCM 2027, hệ số K" – góc: **sang tên, chuyển đất vườn lên thổ cư hoặc làm sổ quanh Tết dương lịch thì khoản nào tính theo bảng giá đất, khoản nào có thể dùng hệ số K**. Dàn ý: (1) tới ngày viết đã ban hành gì, chưa ban hành gì; (2) bảng giá đất khác giá rao và giá mua bán thật ra sao; (3) bảng "khoản tiền – căn cứ tính – hỏi ở đâu"; (4) hồ sơ nộp trước và sau 01/01/2027: hỏi rõ mốc tính áp dụng; (5) 3–4 câu hỏi thường gặp; cuối bài mời đăng tin miễn phí | https://nhadatvn.vn/nha-dat/?nd_location=ho-chi-minh + https://nhadatvn.vn/thi-truong-bat-dong-san/ + https://nhadatvn.vn/dang-tin/ | Phòng tìm lại 28/12: chỉ thấy tin TP.HCM **đang xây dựng** hệ số K 2027 và sửa bảng giá đất, dự kiến áp dụng 01/01/2027; **chưa thấy văn bản ban hành** (mới đọc tóm tắt tìm kiếm, chưa mở được bài gốc) → kiểm tra lại đúng ngày viết; chưa có thì ghi rõ "tới ngày 31/12 chưa thấy", tiêu đề không được làm người đọc tưởng đã có bảng giá mới, không đoán mức tăng. Văn bản đang áp dụng theo báo: NQ 87/2025/NQ-HĐND (bảng giá từ 01/01/2026), QĐ 45/2026/QĐ-UBND (hệ số K), NĐ 49/2026/NĐ-CP → đối chiếu trước khi trích. Không nêu giá từng đường nếu không có văn bản. Không lặp mục 1 bài tin tuần 12/12; lệ phí trước bạ, thuế TNCN chỉ tóm 1 câu rồi link bài 26/12, 18/12; link thêm bài sang tên 22/12. Viết 31/12, ≤1.300 chữ | ✅ 31/12 https://nhadatvn.vn/2026/12/31/bang-gia-dat-tp-hcm-2027-chua-ban-hanh-thue-phi-tinh-theo-moc-nao/ |
| 28/12 | TP.HCM | Google (bài kiến thức – suất 2/3 tuần 28/12) | "địa chỉ mới nhà Bình Dương cũ sau sáp nhập" – góc: **tra phường mới cho nhà ở Dĩ An, Thuận An, Thủ Dầu Một và ghi vào giấy đặt cọc**. Dàn ý: (1) bảng "phường cũ → phường mới" cho 3 thành phố cũ; (2) phường cũ bị **tách về nhiều phường mới** (vd Tân Đông Hiệp, Vĩnh Phú, Hiệp Thành) thì tra theo khu phố, số thửa, hỏi phường hoặc chi nhánh đăng ký đất đai; (3) mẫu câu ghi địa chỉ mới kèm địa chỉ cũ trong ngoặc; (4) nhầm tên: phường mới trùng tên phường hoặc thành phố cũ nhưng ranh giới khác; cuối bài mời chủ nhà Bình Dương cũ đăng tin miễn phí | https://nhadatvn.vn/nha-dat/?nd_location=ho-chi-minh + https://nhadatvn.vn/dang-tin/ | Bảng phường **chỉ lấy theo Điều 1 NQ 1685/NQ-UBTVQH15**; các trang tổng hợp ghi lệch nhau (phần Bình Hòa, Lái Thiêu, Thuận An) → phường nào chưa đối chiếu được thì bỏ khỏi bảng. Chuyện "có phải đổi sổ không" chỉ tóm 1–2 câu rồi link bài 08/12; nơi nộp hồ sơ link bài sang tên 22/12; link thêm bài nhà ở xã hội Bình Dương cũ 25/12. Cùng dạng bài Biên Hòa 18/12 → viết khác bố cục, không chép đoạn. Bình Dương cũ **chưa có tin** → không gọi "bài ngách", không nêu số tin/giá. Viết 01/01, ≤1.300 chữ | ✅ 01/01 https://nhadatvn.vn/2027/01/01/dia-chi-moi-nha-binh-duong-cu-tra-phuong-di-an-thuan-an-thu-dau-mot/ |
| 30/12 | TP.HCM | Google (bài kiến thức – suất 3/3 tuần 28/12) | "thuê nhà nguyên căn TP.HCM sau Tết 2027" – góc: **người đi thuê ở dài hạn cần hỏi gì khi xem nhà và ghi gì vào hợp đồng**. Dàn ý: (1) nên tìm trước hay sau Tết: xem nhà trước, hẹn ngày dọn vào, không khẳng định giá tăng hay giảm; (2) bảng "xem gì tại nhà" (điện nước, ngập, chỗ để xe, giờ giấc, hẻm); (3) người cho thuê là ai: chủ trên sổ, người được ủy quyền hay người thuê lại; (4) điều khoản nên có: tiền cọc và lúc nào hoàn, cách tăng giá, ai sửa gì, báo trước bao lâu khi nghỉ, biên bản bàn giao có ảnh; (5) tiền điện nước và khai báo cư trú; (6) 3 câu hỏi thường gặp; cuối bài mời chủ nhà TP.HCM có nhà trống đăng tin miễn phí | https://nhadatvn.vn/nha-dat/?nd_transaction=cho-thue&nd_location=ho-chi-minh + https://nhadatvn.vn/nd_location/phuong-an-khanh-27094/ + https://nhadatvn.vn/dang-tin/ | Trang lọc cho thuê 30/12 có 4 tin, 3 tin ở khu BR-VT cũ; TP.HCM cũ chỉ có 1 tin (An Khánh, hợp kinh doanh) → không gọi "bài ngách", không nêu số tin hay mức giá thuê chung. Không lặp bài thuê dịp Tết ngắn hạn 24/12 (chỉ link), bài thông báo doanh thu 29/12 (dành cho chủ nhà, tóm 1 câu rồi link), ý thuê nhà để kinh doanh (Fanpage 27/12). Tiền điện: theo tóm tắt tìm kiếm có NĐ 133/2026/NĐ-CP phạt thu cao hơn giá quy định, phòng **chưa mở văn bản gốc** → đối chiếu mức phạt, ngày hiệu lực và việc có áp dụng cho nhà nguyên căn không, chưa chắc thì bỏ. Viết 02/01 (Biên tập viên ngách), ≤1.300 chữ | ✅ 02/01 https://nhadatvn.vn/2027/01/02/thue-nha-nguyen-can-tp-hcm-sau-tet-2027-hoi-gi-ghi-gi-vao-hop-dong/ |
| 30/12 | TP.HCM | Facebook (Trang "Nhà Đất Mặt Tiền" – suất 2/5 tuần 28/12; suất 1 là bài cho thuê nguyên căn 29/12) | "bảng giá đất TP.HCM 2027" – góc: **giá trong bảng giá đất khác giá rao bán ở điểm nào, và 3 câu nên hỏi nơi nhận hồ sơ trước khi sang tên hoặc chuyển đất lên thổ cư** (khoản này tính theo bảng giá hay hệ số K; lấy mốc ngày nào; nếu có văn bản mới thì hồ sơ đã nộp tính ra sao); câu đầu có từ khóa; cuối bài hỏi mọi người đang vướng khoản nào | Bài "bảng giá đất TP.HCM 2027" của đơn 28/12 (lên 31/12); bài chưa lên thì dùng https://nhadatvn.vn/thi-truong-bat-dong-san/ | Nội dung phải khớp bài 31/12. Tới 30/12 phòng chỉ thấy tin TP.HCM **đang xây dựng** hệ số K 2027, chưa thấy văn bản ban hành → không viết "đã có bảng giá mới", không nêu hệ số dự kiến trên báo, không đoán tăng giảm. Hashtag #nhadatHCM #banggiadat #nhadatchinhchu; đăng 01/01 hoặc 02/01 lúc 16:30 | ✅ 01/01 Trang Nhà Đất Mặt Tiền 16:30 |
| 01/01 | TP.HCM | Facebook (Trang "Nhà Đất Chính Chủ" – suất 3 tuần 28/12) | "nhà đất Thuận An Bình Dương cũ" – góc: **tin rao ghi "nhà Thuận An" là phường Thuận An mới hay cả TP Thuận An cũ?** Ví dụ: phường Thuận An mới gồm Hưng Định, An Thạnh và xã An Sơn cũ, nên nhà ở Lái Thiêu không thuộc phường này. Gợi ý người mua hỏi lại tên phường cũ trên sổ, chủ nhà ghi cả phường mới lẫn tên cũ; câu đầu có từ khóa; cuối bài hỏi "nhà bạn trước ở phường nào?" và mời đăng tin miễn phí | https://nhadatvn.vn/2027/01/01/dia-chi-moi-nha-binh-duong-cu-tra-phuong-di-an-thuan-an-thu-dau-mot/ | Chỉ dùng ví dụ Thuận An – Lái Thiêu; **không nêu 6 phường bị tách** (Tân Đông Hiệp, Vĩnh Phú, Bình Chuẩn, Hiệp Thành, Chánh Mỹ, Hiệp An) vì chưa đối chiếu được văn bản gốc; có người hỏi thì hướng dẫn hỏi UBND phường theo số thửa. Bình Dương cũ **chưa có tin** → không nêu số tin/giá. Không lặp bài 19/12 (3 điều nên ghi khi rao), 25/12 (3 câu người mua hay hỏi). Hashtag #nhadatchinhchu #nhadatHCM #dangtinmienphi; đăng 02/01 lúc 16:30 | ✅ 02/01 Trang Nhà Đất Chính Chủ 16:30 |
| 01/01 | TP.HCM | Facebook (Trang "Nhà Đất Mặt Tiền" – suất 4 tuần 28/12, **hết suất TP.HCM tuần này**) | "nhà mặt tiền phường Thủ Đức dưới 10 tỷ" – góc: **nhà mặt tiền đường nội khu, vừa ở vừa mở văn phòng: bạn ưu tiên đường rộng, chỗ đậu xe hay khu yên tĩnh?** Giới thiệu tin đang có: 72,1 m², 1 trệt 3 lầu, đường 40, giá rao 8,3 tỷ; nhắc người mua xem sổ gốc, hoàn công và hỏi quy hoạch trước khi cọc; câu đầu có từ khóa; mời chủ nhà Thủ Đức đăng tin miễn phí | https://nhadatvn.vn/nd_location/phuong-thu-duc-26824/ | Cả phường chỉ có **1 tin** → viết "một căn đang rao", không nói mặt bằng giá. Mở lại tin trước khi hẹn; tin đã gỡ hoặc đổi giá thì sửa theo. Ghi "giá rao" và "theo người đăng"; không ghi tên/SĐT, không dùng ảnh tin, **không gọi là chính chủ**. Không lặp bài 25/12 (Thủ Đức là phường mới hay TP cũ). Hashtag #nhadatHCM #nhadatThuDuc #dangtinmienphi; đăng 03/01 lúc 16:30 | ⏳ |
| 02/01 | Các tỉnh | Google (bài kiến thức – suất 2/3 tuần 28/12) | "mua đất nền Cần Thơ cần kiểm tra gì" – góc: **mua một nền trong khu dân cư, hỏi gì trước khi cọc**. Dàn ý: (1) nền đã có sổ riêng hay còn đứng tên chủ đầu tư; (2) bảng "xem gì tại khu đất" (đường, điện, nước, thoát nước đã bàn giao chưa, ngập khi mưa lớn hoặc triều cường); (3) quy hoạch và điều kiện xây nhà, hỏi ở đâu; (4) ghi phường mới kèm tên cũ trong ngoặc; (5) bảng giá đất nhà nước khác giá rao ra sao, cách tra; (6) 3 câu hỏi thường gặp; cuối bài mời chủ đất Cần Thơ đăng tin miễn phí | https://nhadatvn.vn/bang-gia-dat/can-tho/ + https://nhadatvn.vn/dang-tin/ | **Không dẫn, không lấy ví dụ từ 2 tin:** nền KDC Thới Nhựt 2 (ghi nguồn web khác, chưa rõ quyền đăng) và nhà Hồng Loan 6A (đang ghi Đồng Tháp, có thể nhầm khu vực); **không link /nd_location/can-tho/** theo GĐ 30/12. Trang bảng giá (mở 02/01) theo NQ 41/2025/NQ-HĐND, có ghi NQ 57/2026/NQ-HĐND (hiệu lực 22/10/2026) đã sửa một số đoạn mà web chưa cập nhật → không trích giá từng đường, nhắc người đọc đối chiếu. Phòng tìm 02/01 chưa thấy nguồn luật rõ về điều kiện bán nền → đối chiếu văn bản, chưa chắc thì ghi "hỏi văn phòng đăng ký đất đai". Đặt cọc tóm 1 câu rồi link bài 20/12; không lặp bài nhà ở xã hội Cần Thơ 23/12. Viết 03/01 (Biên tập viên tin tức), ≤1.300 chữ | ⏳ |
| 02/01 | Các tỉnh | Google (bài kiến thức – suất 3/3 tuần 28/12, **hết suất Các tỉnh**) | "mua nhà trong ngõ Hà Nội cần kiểm tra gì" – góc: **đi xem nhà trong ngõ thì đo gì, hỏi gì, đọc chỗ nào trên sổ**. Dàn ý: (1) đo chỗ hẹp nhất từ đầu ngõ tới cửa, không chỉ trước nhà; "cách ô tô…" nghĩa là gì; (2) ngõ chung hay riêng: xem sơ đồ thửa đất, phần sử dụng chung trên sổ; (3) diện tích đất trên sổ so với thực tế, số tầng so với giấy phép; (4) lối thoát nạn, xe cứu hỏa vào được tới đâu; (5) bảng kiểm một trang mang theo khi xem nhà; (6) 3 câu hỏi thường gặp; cuối bài mời chủ nhà Hà Nội đăng tin miễn phí | https://nhadatvn.vn/nd_location/ha-noi/ + https://nhadatvn.vn/dang-tin/ | Hà Nội mới có 1 tin → không gọi "bài ngách", không nêu mặt bằng giá, **không trích số liệu tin Mỗ Lao** (đang lệch nhau). Thủ tục, phường mới đã có ở bài 27/12 → chỉ link, không lặp; lối đi chung link bài Bà Rịa 28/12, không chép đoạn. Phòng tìm 02/01 chưa thấy nguồn chính thức về bề rộng ngõ cho xe cứu hỏa hay yêu cầu phòng cháy nhà ở → không nêu con số nếu không mở được văn bản. Không lặp ý Fanpage 28/12 (cách ghi "cách ô tô 20 m", "ngõ rộng") quá một đoạn. Viết 03/01 (Biên tập viên ngách), ≤1.300 chữ | ⏳ |
