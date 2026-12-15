<footer class="site-footer">
    <div class="container-site">
        <div class="footer-top">
            <div>
                <h2>{{ \App\Support\SiteProfile::name() }}</h2>
                <p>{{ __('เรื่องราวดี ๆ และช่วงเวลาสงบในบ้านสวน') }}</p>
            </div>
            <div class="footer-links">
                <a href="{{ route('lookup') }}">{{ __('การจองของฉัน') }}</a>
                <a href="{{ url('/admin') }}">{{ __('สำหรับเจ้าของสวน') }}</a>
            </div>
        </div>

        <div class="ownership">
            <div lang="en">
                <div class="ownership-kicker">WORDS, MEMORIES &amp; MOMENTS BY</div>
                <div class="ownership-name">Pannee Khon</div>
                <div class="ownership-kicker">CREATOR &amp; CONTENT OWNER</div>
            </div>
            <div class="ownership-rules" lang="en">
                <strong>READ FREELY · SHARE WITH CREDIT · DO NOT MODIFY</strong>
                <p>© {{ date('Y') }} Pannee Khon. All rights reserved.</p>
                <p>You are welcome to read and share this content with clear credit to Pannee Khon and a link to the original source. Reproduction, modification, or adaptation requires prior written permission.</p>
            </div>
        </div>

        <p class="footer-credits" lang="en">
            <span>Design, stories &amp; content by <strong>Pannee Khon</strong></span>
            <span aria-hidden="true">·</span>
            <span>Website developed by <a href="https://www.facebook.com/profile.php?id=61577989109328" target="_blank" rel="noopener noreferrer"><strong>PI_Worldwide</strong></a></span>
        </p>
    </div>
</footer>
