<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\VendorTutorial;
use Illuminate\Http\Request;

/**
 * Vendor Learning Center (read-only). Routes sit behind `vendor.approved`.
 * Every query starts from VendorTutorial::published(), which excludes drafts and soft-deleted rows, so a
 * guessed or manipulated id can never reveal an unpublished tutorial: it is a plain 404.
 */
class TutorialController extends Controller
{
    private const PER_PAGE = 12;

    private const FEATURED_LIMIT = 6;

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

        // Unfiltered first page: a Featured strip, and the paginated list below it excludes those so nothing repeats.
        $showFeatured = ! $filtered && (int) $request->query('page', 1) <= 1;
        $featured = $showFeatured
            ? $base()->where('is_featured', true)->displayOrder()->limit(self::FEATURED_LIMIT)->get()
            : collect();

        $listQuery = $base();
        if (! $filtered) {
            $listQuery->where('is_featured', false);
        }

        $tutorials = $listQuery->displayOrder()->paginate(self::PER_PAGE)->withQueryString();

        $categories = VendorTutorial::query()->published()->distinct()->orderBy('category')->pluck('category');

        return view('vendor.tutorials.index', [
            'vendor' => auth('vendor')->user(),
            'tutorials' => $tutorials,
            'featured' => $featured,
            'categories' => $categories,
            'filters' => ['q' => $q, 'category' => $category],
            'filtered' => $filtered,
            'hasAny' => $filtered || $featured->isNotEmpty() || $tutorials->total() > 0
                || VendorTutorial::query()->published()->exists(),
        ]);
    }

    public function show(int $tutorial)
    {
        $video = VendorTutorial::query()->published()->findOrFail($tutorial);

        $more = VendorTutorial::query()->published()
            ->where('id', '!=', $video->id)
            ->where('category', $video->category)
            ->displayOrder()
            ->limit(3)
            ->get();

        return view('vendor.tutorials.show', [
            'vendor' => auth('vendor')->user(),
            'tutorial' => $video,
            'more' => $more,
        ]);
    }
}
