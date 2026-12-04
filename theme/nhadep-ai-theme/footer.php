</main>
<footer class="nd-footer ndvn-footer" role="contentinfo">
 <div class="nd-container ndvn-footer-grid">
  <section class="ndvn-footer-company" aria-labelledby="ndvn-company-heading">
   <a href="<?php echo esc_url(home_url('/')); ?>" class="ndvn-footer-brand"><img src="<?php echo esc_url(get_template_directory_uri().'/nhadatvn-logo.png'); ?>" alt="NHADATVN.VN" width="270" height="75" loading="lazy"></a>
   <h2 id="ndvn-company-heading">Công ty TNHH Quảng Cáo Trực Tuyến SEO</h2>
   <p>Kênh thông tin mua bán và cho thuê bất động sản.</p>
   <p><strong>Mã số thuế:</strong> 3501846222</p>
   <p><strong>Địa chỉ:</strong> Số 317 Tỉnh lộ 52, Phường Tam Long, Thành phố Hồ Chí Minh</p>
   <p><strong>Website:</strong> <a href="https://nhadatvn.vn/">nhadatvn.vn</a></p>
   <p><strong>Email:</strong> <a href="mailto:nhadatvn@gmail.com">nhadatvn@gmail.com</a></p>
   <p><strong>Điện thoại:</strong> <a href="tel:0914117879">0914 117 879</a></p>
  </section>
  <nav aria-label="Quy định và chính sách" class="ndvn-footer-links"><h2>Quy định &amp; chính sách</h2>
   <?php foreach(['huong-dan'=>'Hướng dẫn sử dụng','quy-che-dang-tin'=>'Quy chế đăng tin','quy-che-hoat-dong'=>'Quy chế hoạt động','dieu-khoan-thoa-thuan'=>'Điều khoản thỏa thuận','chinh-sach-bao-mat'=>'Chính sách bảo mật','giai-quyet-khieu-nai'=>'Giải quyết khiếu nại'] as $slug=>$label): ?>
     <a href="<?php echo esc_url(home_url('/'.$slug.'/')); ?>"><?php echo esc_html($label); ?></a>
   <?php endforeach; ?>
  </nav>
  <nav aria-label="Về NHADATVN" class="ndvn-footer-links"><h2>Hỗ trợ &amp; thông tin</h2>
   <?php foreach(['ve-chung-toi'=>'Về chúng tôi','gop-y-bao-loi'=>'Góp ý / Báo lỗi','sitemap'=>'Sitemap','thi-truong-bat-dong-san'=>'Giá thị trường tham khảo','tin-tuc'=>'Tin tức nhà đất','goi-thuong-mai'=>'Gói đăng tin & quảng bá','dang-tin'=>'Đăng tin bất động sản'] as $slug=>$label): ?>
     <a href="<?php echo esc_url(home_url('/'.$slug.'/')); ?>"><?php echo esc_html($label); ?></a>
   <?php endforeach; ?>
  </nav>
 </div>
 <div class="nd-container nd-copyright ndvn-copyright"><span>© <?php echo esc_html(wp_date('Y')); ?> NHADATVN.VN. Đơn vị liên hệ: Công ty TNHH Quảng Cáo Trực Tuyến SEO. Dữ liệu địa giới: Địa Chỉ Việt (CC BY 4.0).</span><span>Thông tin bất động sản cần được kiểm chứng độc lập trước giao dịch.</span></div>
</footer>
<?php wp_footer(); ?>
</body></html>
