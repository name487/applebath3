{{-- Project or news cards, managed in the admin panel. Expects $posts. --}}
<div class="info-grid">
    @foreach ($posts as $post)
        <article class="info-card">
            <img src="{{ asset($post->image) }}" alt="{{ $post->title }}" loading="lazy">
            <div>
                @if ($post->type === \App\Enums\PostType::News && $post->published_on)
                    <small class="post-meta">{{ $post->published_on->format('j M Y') }}</small>
                @elseif (filled($post->location))
                    <small class="post-meta">{{ $post->location }}</small>
                @endif
                <h3>{{ $post->title }}</h3>
                @if (filled($post->summary))
                    <p>{{ $post->summary }}</p>
                @endif
                @if ($post->linkUrl())
                    <p><a class="post-link" href="{{ $post->linkUrl() }}" @if (! str_starts_with((string) $post->link, '/')) target="_blank" rel="noopener" @endif>Read more ›</a></p>
                @endif
            </div>
        </article>
    @endforeach
</div>
