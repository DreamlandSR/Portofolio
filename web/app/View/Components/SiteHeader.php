<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\Component;

final class SiteHeader extends Component
{
    /** @var list<array{label: string, url: string, aktif: bool}> */
    public array $items;

    public function __construct()
    {
        /** @var list<array{label: string, route: string}> $navigasi */
        $navigasi = config('portofolio.navigasi', []);

        $items = [];
        foreach ($navigasi as $item) {
            if (! Route::has($item['route'])) {
                continue;
            }

            $items[] = [
                'label' => $item['label'],
                'url' => route($item['route']),
                'aktif' => request()->routeIs($this->polaAktif($item['route'])),
            ];
        }

        $this->items = $items;
    }

    /**
     * `proyek.index` aktif juga di `proyek.show`, dst.; route tanpa titik hanya cocok dengan dirinya.
     */
    private function polaAktif(string $route): string
    {
        return str_contains($route, '.') ? Str::beforeLast($route, '.').'.*' : $route;
    }

    public function render(): View
    {
        return view('components.site-header');
    }
}
