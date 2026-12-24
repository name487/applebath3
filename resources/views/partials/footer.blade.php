{{-- Common footer (footer, side tabs). Product categories and contact details come from the admin panel. --}}
<footer id="site-footer">
    <div class="wrap cols">
        <div>
            <h4>AVIVO</h4>
            <p>Acrylic bathtubs, whirlpool systems and steam generators by {{ $site['company'] }}.</p>
            <p></p>
        </div>
        <div>
            <h4>Products</h4>
            <ul>
                @foreach ($catalogueCategories as $category)
                    <li><a href="{{ route('products', ['cat' => $category['id']]) }}">{{ $category['name'] }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h4>Useful Links</h4>
            <ul>
                <li><a href="{{ route('about') }}">About Company</a></li>
                <li><a href="{{ route('our-story') }}">Our Story</a></li>
                <li><a href="{{ route('projects') }}">Projects</a></li>
                <li><a href="{{ route('certificates') }}">Certificates</a></li>
                <li><a href="{{ route('news') }}">News</a></li>
                <li><a href="{{ route('find-your-fit') }}">Find Your Fit</a></li>
                <li><a href="{{ route('hydrotherapy') }}">Hydrotherapy</a></li>
                <li><a href="{{ route('steam') }}">Steam</a></li>
                <li><a href="{{ route('sauna') }}">Sauna</a></li>
                <li><a href="{{ route('professionals') }}">For Professionals</a></li>
                <li><a href="{{ route('video-demo') }}">Video Demo</a></li>
                <li><a href="{{ route('customize') }}">Customize Your Bathtub</a></li>
                <li><a href="{{ route('contact') }}">Contact Us</a></li>
                <li><a href="{{ route('warranty') }}">Warranty</a></li>
                <li><a href="{{ route('product-care') }}">Product Care</a></li>
                <li><a href="{{ route('privacy-policy') }}">Privacy Policy</a></li>
                <li><a href="{{ route('terms-and-conditions') }}">Terms &amp; Conditions</a></li>
            </ul>
        </div>
        <div>
            <h4>Contact Info</h4>
            @if ($site['salesOffice'])
                <p><b>Sales Office</b><br>{{ $site['salesOffice'] }}</p>
            @endif
            @if ($site['regdOffice'])
                <p><b>Registered Office</b><br>{{ $site['regdOffice'] }}</p>
            @endif
            @if ($site['phone'])
                <p><a href="tel:{{ preg_replace('/[^+\d]/', '', $site['phone']) }}">{{ $site['phone'] }}</a></p>
            @endif
            <p><br><a href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></p>
        </div>
    </div>
    <div class="copy">© {{ date('Y') }} {{ $site['company'] }}. All rights reserved.</div>
</footer>
<div>
    <div id="toast" role="status"></div>
    <div class="modal" id="modal">
        <div class="modal-box"><button class="icon-btn modal-x" data-close aria-label="Close"><svg viewBox="0 0 24 24"
                    aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18" />
                </svg></button>
            <div id="modalBody"></div>
        </div>
    </div>
    <div class="dock notranslate">
        <a href="{{ route('contact') }}" id="dockEnquiry" aria-label="Enquiry"><i><svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M21 3 3 10.5l7 2.5 2.5 7L21 3ZM10 13l5-5" />
                </svg></i><span>Enquiry</span></a>
        <a href="{{ $site['phone'] ? 'tel:'.preg_replace('/[^+\d]/', '', $site['phone']) : route('contact') }}" aria-label="Call"><i><svg viewBox="0 0 24 24" aria-hidden="true">
                    <path
                        d="M6 4h4l2 5-2.5 1.5a11 11 0 0 0 4 4L15 12l5 2v4a2 2 0 0 1-2 2A14 14 0 0 1 4 6a2 2 0 0 1 2-2Z" />
                </svg></i><span>Call</span></a>
        <a href="mailto:{{ $site['email'] }}" aria-label="Email"><i><svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 6h16v12H4V6Zm0 1 8 6 8-6" />
                </svg></i><span>Email</span></a>
        <a href="{{ $site['social']['facebook'] ?: route('contact') }}" aria-label="Facebook" @if ($site['social']['facebook']) target="_blank" rel="noopener" @endif><i><svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8Z" />
                </svg></i><span>Facebook</span></a>
        <a href="{{ $site['social']['instagram'] ?: route('contact') }}" aria-label="Instagram" @if ($site['social']['instagram']) target="_blank" rel="noopener" @endif><i><svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="4" y="4" width="16" height="16" rx="5" />
                    <circle cx="12" cy="12" r="3.5" />
                    <path d="M16.5 7.5h.01" />
                </svg></i><span>Instagram</span></a>
        <a href="{{ $site['social']['youtube'] ?: route('contact') }}" aria-label="YouTube" @if ($site['social']['youtube']) target="_blank" rel="noopener" @endif><i><svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="6" width="18" height="12" rx="4" />
                    <path d="m10 9 5 3-5 3V9Z" />
                </svg></i><span>YouTube</span></a>
        <a href="{{ $site['whatsapp'] ? 'https://wa.me/'.preg_replace('/\D/', '', $site['whatsapp']) : route('contact') }}" aria-label="WhatsApp" @if ($site['whatsapp']) target="_blank" rel="noopener" @endif><i><svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 20l1.5-4.5A8 8 0 1 1 8.5 18.5L4 20Z" />
                </svg></i><span>WhatsApp</span></a>
    </div>
    <script>
    /* on a product page the Enquiry tab opens that product's form */
    document.getElementById('dockEnquiry').onclick = function(e) {
        var form = document.getElementById('sideContact');
        if (form && !form.hidden) {
            e.preventDefault();
            form.click();
        }
    };

    function googleTranslateElementInit() {
        new google.translate.TranslateElement({
            pageLanguage: 'en',
            includedLanguages: 'en,hi,mr,gu,ta,te,kn,ml,bn,pa,ur,ar,fr,de,es'
        }, 'google_translate_element');
    }
    </script>
    <script src="https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit" async></script>
</div>
