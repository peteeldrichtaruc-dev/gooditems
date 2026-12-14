<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Basket\SummarizeBasket;
use App\Http\Controllers\Controller;
use App\Support\Basket;
use App\Support\PageMeta;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The basket page: lines grouped by store, priced now, with shipping and the total. */
class BasketController extends Controller
{
    public function __invoke(Request $request, SummarizeBasket $summarize): Response
    {
        return Inertia::render('Storefront/Basket', [
            'meta' => PageMeta::make(
                description: 'Your basket: items from several stalls, one checkout.',
                canonical: route('basket'),
                index: false,
            ),
            ...$summarize(Basket::for($request)),
        ]);
    }
}
