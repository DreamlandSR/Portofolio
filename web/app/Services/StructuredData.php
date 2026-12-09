<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Profile;

/**
 * Data terstruktur schema.org (JSON-LD) untuk halaman publik. Encoding & escaping
 * dilakukan di komponen `<x-seo>`.
 */
final class StructuredData
{
    /**
     * @return array<string, mixed>
     */
    public function person(Profile $profil): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $profil->name,
            'jobTitle' => $profil->headline,
            'description' => $profil->intro,
            'url' => route('beranda'),
            'image' => $profil->photo?->url(),
            'sameAs' => array_values(array_filter([$profil->linkedin_url, $profil->github_url])),
        ], fn (mixed $nilai): bool => $nilai !== null && $nilai !== '' && $nilai !== []);
    }

    /**
     * @return array<string, mixed>
     */
    public function blogPosting(Post $artikel, ?Profile $penulis): array
    {
        $url = route('blog.show', $artikel);

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $artikel->title,
            'description' => $artikel->excerpt,
            'datePublished' => $artikel->published_at?->toIso8601String(),
            'dateModified' => $artikel->updated_at?->toIso8601String(),
            'url' => $url,
            'mainEntityOfPage' => $url,
            'image' => $artikel->cover?->url(),
            'articleSection' => $artikel->category->name,
            'keywords' => $artikel->tags->pluck('name')->implode(', ') ?: null,
            'author' => [
                '@type' => 'Person',
                'name' => $penulis !== null ? $penulis->name : config('app.name'),
                'url' => route('tentang'),
            ],
        ], fn (mixed $nilai): bool => $nilai !== null && $nilai !== '');
    }
}
