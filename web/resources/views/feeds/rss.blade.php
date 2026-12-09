{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $xml(config('app.name')) }} — Blog</title>
        <link>{{ route('blog.index') }}</link>
        <description>{{ $xml(config('portofolio.deskripsi_default')) }}</description>
        <language>id</language>
        <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml" />
        @if ($artikel->isNotEmpty())
            <lastBuildDate>{{ $artikel->first()->published_at?->toRssString() }}</lastBuildDate>
        @endif
        @foreach ($artikel as $item)
            <item>
                <title>{{ $xml($item->title) }}</title>
                <link>{{ route('blog.show', $item) }}</link>
                <guid isPermaLink="true">{{ route('blog.show', $item) }}</guid>
                <pubDate>{{ $item->published_at?->toRssString() }}</pubDate>
                <category>{{ $xml($item->category->name) }}</category>
                <description>{{ $xml($item->excerpt) }}</description>
            </item>
        @endforeach
    </channel>
</rss>
