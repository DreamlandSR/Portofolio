<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;

class CategoryRequest extends TaxonomyRequest
{
    protected function modelClass(): string
    {
        return Category::class;
    }

    protected function routeParameter(): string
    {
        return 'category';
    }

    protected function maksNama(): int
    {
        return 60;
    }
}
