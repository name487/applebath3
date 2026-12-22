<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificates | AVIVO</title>
    <meta name="description" content="Our certifications and approvals.">
    <link rel="icon" href="{{ asset('images/brand/avivo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@300;400;500;600&family=Marcellus&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body>
    @include('partials.header')
    <main>
        <div class="banner">
            <div class="wrap">
                <h1>Certificates</h1>
                <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Certificates</div>
            </div>
        </div>
        <section class="block">
            <div class="wrap">
                <div class="info-grid cert-grid">
                    @foreach (range(1, 4) as $certificate)
                        <article class="info-card contain">
                            <a href="{{ asset('images/certificates/iso-9001-certificate.pdf') }}" target="_blank" rel="noopener"
                                title="Open the certificate (PDF)"><img src="{{ asset('images/certificates/iso-9001.jpg') }}"
                                    alt="ISO 9001:2015 Quality Management System" loading="lazy"></a>
                            <div>
                                <h3>ISO 9001:2015 Quality Management System</h3>
                                <p>Certified by Toris Management Pvt. Ltd. Certificate No. 1128Q706826, valid until 27
                                    November 2027. Click the certificate to open the PDF.</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('js/config.js') }}"></script>
    @include('partials.catalogue-script')
    <script src="{{ asset('js/app.js') }}"></script>
</body>

</html>