<?php

namespace App\Http\Controllers;

use App\Models\ItemReport;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemReportPhotoController extends Controller
{
    public function show(ItemReport $itemReport): StreamedResponse
    {
        $this->authorize('view', $itemReport);
        abort_unless(is_string($itemReport->photo_path) && Storage::disk('local')->exists($itemReport->photo_path), 404);

        return Storage::disk('local')->response($itemReport->photo_path);
    }
}
