<?php

namespace App\Http\Controllers\Admin;

use App\Support\CacheCleaner;
use Illuminate\Http\Request;

class SystemController extends AdminController
{
    public function postClearCache(Request $request)
    {
        $report = CacheCleaner::clear();
        $failed = array_values(array_filter($report, fn ($r) => !$r['ok']));

        return response()->json([
            'status' => $failed ? 'warning' : 'success',
            'message' => $failed
                ? 'تم مسح الكاش مع تعذّر بعض الخطوات: ' . implode('، ', array_column($failed, 'step'))
                : 'تم مسح الكاش بنجاح',
            'steps' => $report,
        ]);
    }
}
