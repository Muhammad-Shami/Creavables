<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Services\EmailNotifications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = ProductReview::with(['user', 'product'])->latest();
        if (in_array($status, ['pending', 'approved'], true)) {
            $query->where('status', $status);
        }

        return view('admin.reviews.index', [
            'adminTitle' => 'Product Reviews',
            'reviews' => $query->paginate(15)->withQueryString(),
            'status' => $status,
            'pendingCount' => ProductReview::where('status', 'pending')->count(),
        ]);
    }

    public function approve(int $id, EmailNotifications $emails): RedirectResponse
    {
        $review = ProductReview::findOrFail($id);

        if ($review->status === 'approved') {
            return back()->with('info', 'This review is already approved.');
        }

        $review->update(['status' => 'approved']);

        $emails->reviewApproved($review);

        return back()->with('success', 'Review approved and published on the product page.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $review = ProductReview::findOrFail($id);

        foreach ($review->photos ?? [] as $photo) {
            Storage::disk('public')->delete($photo);
        }

        $review->delete();

        return back()->with('success', 'Review deleted.');
    }
}
