<?php
// footer.php — included at the bottom of every page
// Usage: <?php require_once 'footer.php'; ?>
?>
<footer id="site-footer">
  <div class="footer-top">
    <div class="footer-inner">
      <div class="footer-grid">

        <!-- Brand column -->
        <div class="footer-brand-col">
          <div class="footer-logo">
            <span class="fl-make">Journey</span>
            <span class="fl-box">F</span>
            <span class="fl-rest">inder</span>
          </div>
          <p class="footer-desc">
            India's smart travel companion — search &amp; book flights, hotels,
            cars, attractions and more at the best prices, guaranteed.
          </p>
          <div class="footer-socials">
            <a href="#" class="fsoc" title="Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="#" class="fsoc" title="Instagram"><i class="fab fa-instagram"></i></a>
            <a href="#" class="fsoc" title="Twitter"><i class="fab fa-twitter"></i></a>
            <a href="#" class="fsoc" title="YouTube"><i class="fab fa-youtube"></i></a>
            <a href="#" class="fsoc" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
          </div>
          <div class="footer-apps">
            <a href="#" class="app-badge"><i class="fab fa-apple"></i><span><small>Download on</small>App Store</span></a>
            <a href="#" class="app-badge"><i class="fab fa-google-play"></i><span><small>Get it on</small>Google Play</span></a>
          </div>
        </div>

        <!-- Travel links -->
        <div class="footer-col">
          <h4>Explore</h4>
          <ul>
            <li><a href="flights.php"><i class="fas fa-plane"></i> Flights</a></li>
            <li><a href="stay_results.php"><i class="fas fa-hotel"></i> Hotels</a></li>
            <li><a href="cars.php"><i class="fas fa-car"></i> Car Rentals</a></li>
            <li><a href="taxis.php"><i class="fas fa-taxi"></i> Airport Cabs</a></li>
            <li><a href="attraction.php"><i class="fas fa-map-marker-alt"></i> Attractions</a></li>
            <li><a href="vip_application.php"><i class="fas fa-crown"></i> VIP Access</a></li>
          </ul>
        </div>

        <!-- Popular destinations -->
        <div class="footer-col">
          <h4>Popular Destinations</h4>
          <ul>
            <li><a href="stay_results.php?city=goa">🏖 Goa</a></li>
            <li><a href="stay_results.php?city=mumbai">🌆 Mumbai</a></li>
            <li><a href="stay_results.php?city=delhi">🕌 Delhi</a></li>
            <li><a href="stay_results.php?city=kerala">🌴 Kerala</a></li>
            <li><a href="stay_results.php?city=manali">🏔 Manali</a></li>
            <li><a href="stay_results.php?city=jaipur">🏯 Jaipur</a></li>
          </ul>
        </div>

        <!-- Company -->
        <div class="footer-col">
          <h4>Company</h4>
          <ul>
            <li><a href="#">About Us</a></li>
            <li><a href="#">Careers</a></li>
            <li><a href="#">Press</a></li>
            <li><a href="partner_landing.php">Partner with Us</a></li>
            <li><a href="admin_dashboard.php">Admin</a></li>
          </ul>
        </div>

        <!-- Support -->
        <div class="footer-col">
          <h4>Support</h4>
          <ul>
            <li><a href="#">Help Center</a></li>
            <li><a href="dashboard.php">My Bookings</a></li>
            <li><a href="#">Cancellation Policy</a></li>
            <li><a href="#">Privacy Policy</a></li>
            <li><a href="#">Terms of Service</a></li>
          </ul>
        </div>

      </div><!-- /footer-grid -->
    </div>
  </div>

  <!-- Payment icons strip -->
  <div class="footer-pay-strip">
    <div class="footer-inner" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <span style="font-size:11px;font-weight:700;color:rgba(255,255,255,.4);text-transform:uppercase;letter-spacing:.5px">Secure Payments:</span>
        <?php foreach(['Visa','Mastercard','RuPay','UPI','Net Banking','Paytm'] as $p): ?>
        <span class="pay-pill"><?= $p ?></span>
        <?php endforeach; ?>
      </div>
      <div style="display:flex;align-items:center;gap:10px">
        <span class="sec-badge"><i class="fas fa-lock"></i> SSL Secured</span>
        <span class="sec-badge"><i class="fas fa-shield-alt"></i> PCI-DSS</span>
      </div>
    </div>
  </div>

  <!-- Bottom bar -->
  <div class="footer-bottom">
    <div class="footer-inner" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
      <span>© <?= date('Y') ?> JourneyFinder. All rights reserved. Made with ❤️ in India.</span>
      <div style="display:flex;gap:16px;flex-wrap:wrap">
        <a href="#">Privacy Policy</a>
        <a href="#">Terms of Service</a>
        <a href="#">Cookie Policy</a>
        <a href="#">Sitemap</a>
      </div>
    </div>
  </div>
</footer>

<style>
/* ── FOOTER STYLES ── */
#site-footer{background:#111827;color:rgba(255,255,255,.65);margin-top:60px}
.footer-top{padding:50px 0 36px}
.footer-inner{max-width:1400px;margin:0 auto;padding:0 24px}
.footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr;gap:32px}

/* Brand */
.footer-logo{font-size:22px;font-weight:700;margin-bottom:12px;display:flex;align-items:center;gap:0}
.fl-make,.fl-rest{color:#fff;font-weight:300}
.fl-box{background:var(--red);color:#fff;font-size:18px;font-weight:900;padding:2px 6px;border-radius:4px;margin:0 2px}
.footer-desc{font-size:12.5px;color:rgba(255,255,255,.45);line-height:1.8;margin-bottom:18px;max-width:280px}

.footer-socials{display:flex;gap:8px;margin-bottom:18px}
.fsoc{
  width:34px;height:34px;border-radius:8px;
  background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.1);
  display:flex;align-items:center;justify-content:center;
  color:rgba(255,255,255,.55);font-size:13px;transition:.18s;
}
.fsoc:hover{background:var(--blue);color:#fff;border-color:var(--blue)}

.footer-apps{display:flex;gap:10px;flex-wrap:wrap}
.app-badge{
  display:flex;align-items:center;gap:9px;
  background:rgba(255,255,255,.07);border:1px solid rgba(255,255,255,.15);
  border-radius:9px;padding:8px 14px;color:#fff;
  transition:.18s;text-decoration:none;
}
.app-badge:hover{background:rgba(255,255,255,.14)}
.app-badge i{font-size:20px}
.app-badge span{display:flex;flex-direction:column;line-height:1.2;font-size:13px;font-weight:700}
.app-badge small{font-size:9px;color:rgba(255,255,255,.5);font-weight:400}

/* Nav cols */
.footer-col h4{
  color:#fff;font-size:11.5px;font-weight:900;
  text-transform:uppercase;letter-spacing:.8px;
  margin-bottom:14px;
}
.footer-col ul{display:flex;flex-direction:column;gap:9px}
.footer-col a{
  color:rgba(255,255,255,.48);font-size:12.5px;transition:.15s;
  display:flex;align-items:center;gap:7px;
}
.footer-col a i{font-size:11px;width:14px;color:rgba(255,255,255,.3)}
.footer-col a:hover{color:#fff}
.footer-col a:hover i{color:var(--blue)}

/* Pay strip */
.footer-pay-strip{
  border-top:1px solid rgba(255,255,255,.07);
  border-bottom:1px solid rgba(255,255,255,.07);
  padding:12px 0;
}
.pay-pill{
  background:rgba(255,255,255,.07);
  border:1px solid rgba(255,255,255,.12);
  border-radius:6px;padding:3px 10px;
  font-size:10.5px;font-weight:700;color:rgba(255,255,255,.5);
}
.sec-badge{
  display:flex;align-items:center;gap:5px;
  font-size:11px;font-weight:700;color:rgba(44,168,76,.8);
}
.sec-badge i{font-size:11px}

/* Bottom bar */
.footer-bottom{padding:16px 0;font-size:11.5px;color:rgba(255,255,255,.3)}
.footer-bottom a{color:rgba(255,255,255,.3);transition:.15s}
.footer-bottom a:hover{color:#fff}

@media(max-width:1100px){.footer-grid{grid-template-columns:1fr 1fr 1fr}}
@media(max-width:700px){.footer-grid{grid-template-columns:1fr 1fr}.footer-brand-col{grid-column:span 2}}
@media(max-width:440px){.footer-grid{grid-template-columns:1fr}.footer-brand-col{grid-column:span 1}}
</style>
</body>
</html>