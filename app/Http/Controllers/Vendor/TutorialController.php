<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorTutorial;
use Illuminate\Http\Request;

/**
 * Vendor Learning Centre (read-only). Routes sit behind `vendor.approved`.
 * Every query starts from VendorTutorial::published(), which excludes drafts and soft-deleted rows, so a
 * guessed or manipulated id can never reveal an unpublished tutorial: it is a plain 404.
 */
class TutorialController extends Controller
{
    private const PER_PAGE = 12;

    private const RELATED_LIMIT = 4;

    public function index(Request $request)
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $category = $request->query('category');
        $category = is_string($category) && in_array($category, VendorTutorial::CATEGORIES, true) ? $category : '';

        $filtered = $q !== '' || $category !== '';

        $base = fn () => VendorTutorial::query()
            ->published()
            ->searchTitle($q)
            ->when($category !== '', fn ($query) => $query->where('category', $category));

        // Unfiltered view: one prominent tutorial on top (an admin-featured one, otherwise the newest), and the
        // grid below excludes it on every page so nothing is listed twice.
        $hero = null;
        if (! $filtered) {
            $hero = VendorTutorial::query()->published()->where('is_featured', true)->displayOrder()->first()
                ?? VendorTutorial::query()->published()->orderByDesc('published_at')->orderByDesc('id')->first();
        }

        $tutorials = $base()
            ->when($hero, fn ($query) => $query->where('id', '!=', $hero->id))
            ->displayOrder()
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $categories = VendorTutorial::query()->published()->distinct()->orderBy('category')->pluck('category');

        return view('vendor.tutorials.index', [
            'vendor' => auth('vendor')->user(),
            'hero' => (int) $request->query('page', 1) <= 1 ? $hero : null,
            'tutorials' => $tutorials,
            'categories' => $categories,
            'filters' => ['q' => $q, 'category' => $category],
            'filtered' => $filtered,
            'totalCount' => VendorTutorial::query()->published()->count(),
        ]);
    }

    public function show(int $tutorial)
    {
        $video = VendorTutorial::query()->published()->findOrFail($tutorial);

        $related = VendorTutorial::query()->published()
            ->where('id', '!=', $video->id)
            ->where('category', $video->category)
            ->displayOrder()
            ->limit(self::RELATED_LIMIT)
            ->get();

        return view('vendor.tutorials.show', [
            'vendor' => auth('vendor')->user(),
            'tutorial' => $video,
            'related' => $related,
        ]);
    }
}
