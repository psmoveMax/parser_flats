<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = Listing::query()->orderByDesc('last_seen_at')->orderByDesc('first_seen_at');
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($w) use ($like) {
                $w->where('id', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('url', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('district', 'like', $like)
                    ->orWhere('payload', 'like', $like);
            });
        }
        $page = $query->paginate(30)->withQueryString();
        $rows = collect($page->items())->map(fn (Listing $row) => $row->viewData());

        return view('admin.listings', [
            'rows' => $rows,
            'total' => $page->total(),
            'q' => $q,
            'page' => $page->currentPage(),
            'pages' => $page->lastPage(),
        ]);
    }

    public function show(string $listing)
    {
        $item = Listing::query()->find($listing);
        if (! $item) {
            return redirect()->route('listings')->with('error', 'Объявление не найдено');
        }

        return view('admin.listing', ['item' => $item->viewData()]);
    }

    public function destroy(Request $request, string $listing)
    {
        $deleted = Listing::query()->where('id', $listing)->delete();
        if ($deleted) {
            $request->session()->flash('ok', 'Удалено из базы (если снова попадёт в выдачу — придёт как новое)');
        } else {
            $request->session()->flash('error', 'Объявление не найдено');
        }
        $params = [];
        if ($request->input('q')) {
            $params['q'] = $request->input('q');
        }
        if ($request->input('page') && $request->input('page') !== '1') {
            $params['page'] = $request->input('page');
        }

        return redirect()->route('listings', $params);
    }
}
