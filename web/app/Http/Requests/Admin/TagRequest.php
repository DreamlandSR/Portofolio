<?php

namespace App\Http\Requests\Admin;

use App\Models\Tag;

class TagRequest extends TaxonomyRequest
{
    protected function modelClass(): string
    {
        return Tag::class;
    }

    protected function routeParameter(): string
    {
        return 'tag';
    }

    protected function maksNama(): int
    {
        return 40;
    }
}
