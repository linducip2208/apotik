<?php echo '<?xml version="1.0" encoding="UTF-8"?>'."\n"; ?>
<rss version="2.0">
<channel>
    <title>{{ $settings['site_name'] ?? 'Pharma POS' }}</title>
    <link>{{ url('/') }}</link>
    <description>{{ $settings['meta_description'] ?? '' }}</description>
    @foreach($articles as $article)
    <item>
        <title>{{ $article->title }}</title>
        <link>{{ route('articles.show', $article->slug) }}</link>
        <guid>{{ route('articles.show', $article->slug) }}</guid>
        <pubDate>{{ $article->published_at?->toRfc2822String() }}</pubDate>
        <description>{{ $article->excerpt }}</description>
    </item>
    @endforeach
</channel>
</rss>
