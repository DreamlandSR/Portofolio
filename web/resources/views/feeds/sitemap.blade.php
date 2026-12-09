{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($statis as $nama)
    <url><loc>{{ route($nama) }}</loc></url>
@endforeach
@foreach ($proyek as $item)
    <url><loc>{{ route('proyek.show', $item) }}</loc><lastmod>{{ $item->updated_at?->toAtomString() }}</lastmod></url>
@endforeach
@foreach ($artikel as $item)
    <url><loc>{{ route('blog.show', $item) }}</loc><lastmod>{{ $item->updated_at?->toAtomString() }}</lastmod></url>
@endforeach
@foreach ($kategori as $item)
    <url><loc>{{ route('blog.kategori', $item) }}</loc></url>
@endforeach
@foreach ($tag as $item)
    <url><loc>{{ route('blog.tag', $item) }}</loc></url>
@endforeach
</urlset>
