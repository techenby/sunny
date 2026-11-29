<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Alternatives;
use Illuminate\View\View;
use Laravel\Head\Facades\Head;
use Laravel\Head\Facades\Schema;

class AlternativeController extends Controller
{
    public function __invoke(string $alternative): View
    {
        $page = Alternatives::find($alternative) ?? abort(404);

        Head::title($page['title'])
            ->description($page['description'])
            ->schema(Schema::faq()->questions($page['faq']));

        return view('alternatives.show', ['page' => $page]);
    }
}
