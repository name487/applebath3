{{-- Certificate cards, managed under Certificates in the admin panel. Expects $certificates. --}}
<div class="info-grid cert-grid">
    @foreach ($certificates as $certificate)
        <article class="info-card contain">
            @if ($certificate->pdf)
                <a href="{{ asset($certificate->pdf) }}" target="_blank" rel="noopener" title="Open the certificate (PDF)"><img
                        src="{{ asset($certificate->image) }}" alt="{{ $certificate->title }}" loading="lazy"></a>
            @else
                <a href="{{ asset($certificate->image) }}" target="_blank" rel="noopener" title="Open the certificate"><img
                        src="{{ asset($certificate->image) }}" alt="{{ $certificate->title }}" loading="lazy"></a>
            @endif
            <div>
                <h3>{{ $certificate->title }}</h3>
                @if (filled($certificate->description))
                    <p>{{ $certificate->description }}</p>
                @endif
                @if ($certificate->pdf)
                    <p><a href="{{ asset($certificate->pdf) }}" target="_blank" rel="noopener">Open the PDF</a></p>
                @endif
            </div>
        </article>
    @endforeach
</div>
