<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VendorTutorialRequest;
use App\Models\VendorTutorial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Admin management of the Vendor Learning Center ("Tutorials").
 * Routes sit behind `admin.only`; the form request re-checks authorization.
 */
class VendorTutorialController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request)
    {
        $q = $request->query('q');
        $category = $request->query('category');
        $status = $request->query('status');

        $tutorials = VendorTutorial::query()
            ->searchTitle(is_string($q) ? $q : null)
            ->when(is_string($category) && in_array($category, VendorTutorial::CATEGORIES, true), fn ($query) => $query->where('category', $category))
            ->when(in_array($status, [VendorTutorial::STATUS_DRAFT, VendorTutorial::STATUS_PUBLISHED], true), fn ($query) => $query->where('status', $status))
            ->orderBy('display_order')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $counts = VendorTutorial::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.tutorials.index', [
            'stats' => [
                'total' => (int) $counts->sum(),
                'published' => (int) ($counts[VendorTutorial::STATUS_PUBLISHED] ?? 0),
                'draft' => (int) ($counts[VendorTutorial::STATUS_DRAFT] ?? 0),
            ],
            'tutorials' => $tutorials,
            'categories' => VendorTutorial::CATEGORIES,
            'filters' => [
                'q' => is_string($q) ? $q : '',
                'category' => is_string($category) ? $category : '',
                'status' => is_string($status) ? $status : '',
            ],
        ]);
    }

    public function create()
    {
        return view('admin.tutorials.form', [
            'tutorial' => new VendorTutorial(['status' => VendorTutorial::STATUS_DRAFT, 'display_order' => 0, 'is_featured' => false]),
            'categories' => VendorTutorial::CATEGORIES,
        ]);
    }

    public function store(VendorTutorialRequest $request): RedirectResponse
    {
        $attributes = $request->tutorialAttributes();

        $tutorial = new VendorTutorial($attributes);
        $tutorial->youtube_video_id = $attributes['youtube_video_id'];
        $tutorial->published_at = $tutorial->isPublished() ? now() : null;
        $tutorial->save();

        return redirect()->route('admin.tutorials.index')
            ->with('success', $tutorial->isPublished()
                ? 'Tutorial created and published. Approved vendors can watch it now.'
                : 'Tutorial saved as a draft. Vendors cannot see it until you publish it.');
    }

    public function edit(VendorTutorial $tutorial)
    {
        return view('admin.tutorials.form', [
            'tutorial' => $tutorial,
            'categories' => VendorTutorial::CATEGORIES,
        ]);
    }

    public function update(VendorTutorialRequest $request, VendorTutorial $tutorial): RedirectResponse
    {
        $attributes = $request->tutorialAttributes();
        $wasPublished = $tutorial->isPublished();

        $tutorial->fill($attributes);
        $tutorial->youtube_video_id = $attributes['youtube_video_id'];

        if ($tutorial->isPublished() && ! $wasPublished) {
            $tutorial->published_at = now();
        } elseif (! $tutorial->isPublished()) {
            $tutorial->published_at = null;
        }

        $tutorial->save();

        return redirect()->route('admin.tutorials.index')->with('success', 'Tutorial updated.');
    }

    public function preview(VendorTutorial $tutorial)
    {
        return view('admin.tutorials.preview', ['tutorial' => $tutorial]);
    }

    public function publish(VendorTutorial $tutorial): RedirectResponse
    {
        if (! $tutorial->isPublished()) {
            $tutorial->status = VendorTutorial::STATUS_PUBLISHED;
            $tutorial->published_at = now();
            $tutorial->save();
        }

        return back()->with('success', '"'.$tutorial->title.'" is now published and visible to approved vendors.');
    }

    public function unpublish(VendorTutorial $tutorial): RedirectResponse
    {
        if ($tutorial->isPublished()) {
            $tutorial->status = VendorTutorial::STATUS_DRAFT;
            $tutorial->published_at = null;
            $tutorial->save();
        }

        return back()->with('success', '"'.$tutorial->title.'" is unpublished and hidden from vendors.');
    }

    /** Soft delete: vendors stop seeing it immediately and the row stays recoverable by a developer. */
    public function destroy(VendorTutorial $tutorial): RedirectResponse
    {
        $title = $tutorial->title;
        $tutorial->delete();

        return redirect()->route('admin.tutorials.index')->with('success', '"'.$title.'" was deleted.');
    }
}
