<?php

use App\Http\Controllers\Cms\DocumentController;
use App\Http\Controllers\Cms\ComponentPlacementController;
use App\Http\Controllers\Cms\DomainController;
use App\Http\Controllers\Cms\LegacyTreeController;
use App\Http\Controllers\Cms\ProjectTreeController;
use App\Http\Controllers\Cms\SiteImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UI\ComponentImportController;
use App\Http\Controllers\UI\ComponentEditorController;
use App\Models\UserSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/cookies', 'pages.cookies')->name('cookies');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->block(10, 10)->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/api/ui/session-tab', \App\Http\Controllers\UI\SessionTabController::class)->block(10, 10);
    Route::get('/api/cms/layouts', [\App\Http\Controllers\Cms\LayoutEditorController::class, 'index']);
    Route::post('/api/cms/layouts/preview', [\App\Http\Controllers\Cms\LayoutEditorController::class, 'preview']);
    Route::get('/api/cms/layouts/{id}', [\App\Http\Controllers\Cms\LayoutEditorController::class, 'show'])->whereUuid('id');
    Route::post('/api/cms/layouts', [\App\Http\Controllers\Cms\LayoutEditorController::class, 'save']);
    Route::put('/api/cms/layouts/{id}', [\App\Http\Controllers\Cms\LayoutEditorController::class, 'save'])->whereUuid('id');
    Route::get('/api/cms/page-designer/{id}', [\App\Http\Controllers\Cms\PageDesignerController::class, 'show'])->whereUuid('id');
    Route::put('/api/cms/page-designer/{id}', [\App\Http\Controllers\Cms\PageDesignerController::class, 'save'])->whereUuid('id');
    Route::post('/api/cms/page-designer/{id}/preview', [\App\Http\Controllers\Cms\PageDesignerController::class, 'preview'])->whereUuid('id');
    Route::post('/api/cms/page-designer/{id}/layout', [\App\Http\Controllers\Cms\PageDesignerController::class, 'layout'])->whereUuid('id');
    Route::post('/api/cms/page-designer/{id}/component', [\App\Http\Controllers\Cms\PageDesignerController::class, 'component'])->whereUuid('id');
    Route::get('/api/cms/page-designer/{id}/html', [\App\Http\Controllers\Cms\PageDesignerController::class, 'html'])->whereUuid('id');
    Route::get('/api/cms/component-placement/options', [ComponentPlacementController::class, 'options']);
    Route::post('/api/cms/component-placement', [ComponentPlacementController::class, 'insert']);
    Route::get('/api/cms/page-composition/{id}', [ComponentPlacementController::class, 'show'])->whereUuid('id');
    Route::get('/api/cms/site-import/sources', [SiteImportController::class, 'sources']);
    Route::post('/api/cms/site-import/analyze', [SiteImportController::class, 'analyze'])->middleware('throttle:10,1');
    Route::get('/api/cms/domains', [DomainController::class, 'index']);
    Route::post('/api/cms/domains', [DomainController::class, 'store']);
    Route::get('/api/cms/domains/{id}', [DomainController::class, 'show'])->whereUuid('id');
    Route::put('/api/cms/domains/{id}', [DomainController::class, 'update'])->whereUuid('id');
    Route::post('/api/cms/domains/{id}/copy', [DomainController::class, 'copy'])->whereUuid('id');
    Route::get('/api/ui/project-tree', ProjectTreeController::class);
    Route::post('/profile/save-tabs', [ProfileController::class, 'saveTabs'])->name('profile.save-tabs');
    Route::post('/api/ui/save-projects', [LegacyTreeController::class, 'projects']);
    Route::post('/api/ui/save-layouts', [LegacyTreeController::class, 'layouts']);
    Route::prefix('api/cms/{kind}')->where(['kind' => 'projects|components|sections|pages'])->group(function () {
        Route::get('/', [DocumentController::class, 'index']);
        Route::post('/', [DocumentController::class, 'store']);
        Route::get('/{id}', [DocumentController::class, 'show'])->whereUuid('id');
        Route::put('/{id}', [DocumentController::class, 'update'])->whereUuid('id');
        Route::post('/{id}/copy', [DocumentController::class, 'copy'])->whereUuid('id');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/profile/reset-layout', [ProfileController::class, 'resetLayout'])->name('profile.reset-layout');

    Route::get('/sidebar/resizer-db-state', function () {
        $keys = [
            'sidebar_width',
            'block_top_height',
            'block_middle_height',
            'sidebar_right_width',
            'block_right_top_height',
        ];

        $state = [];
        if (auth()->check()) {
            $state = DB::table('user_settings')
                ->where('user_id', auth()->id())
                ->whereIn('name', $keys)
                ->pluck('value', 'name')
                ->toArray();
        }

        return response()->json([
            'status' => 'ok',
            'db_state' => $state,
        ]);
    });

    Route::post('/sidebar/resize', function (Request $request) {
        $data = $request->validate([
            'width' => ['sometimes', 'nullable', 'integer', 'between:0,10000'],
            'top_height' => ['sometimes', 'nullable', 'integer', 'between:0,10000'],
            'middle_height' => ['sometimes', 'nullable', 'integer', 'between:0,10000'],
            'right_width' => ['sometimes', 'nullable', 'integer', 'between:0,10000'],
            'right_top_height' => ['sometimes', 'nullable', 'integer', 'between:0,10000'],
            'user_id' => ['prohibited'],
        ]);
        $map = [
            'sidebar_width' => $data['width'] ?? null,
            'block_top_height' => $data['top_height'] ?? null,
            'block_middle_height' => $data['middle_height'] ?? null,
            'sidebar_right_width' => $data['right_width'] ?? null,
            'block_right_top_height' => $data['right_top_height'] ?? null,
        ];

        $sessionUpdates = [];
        foreach ($map as $key => $value) {
            if ($value !== null) {
                $sessionUpdates[$key] = (int) $value;
                UserSetting::set($key, (int) $value);
            }
        }

        if (! empty($sessionUpdates)) {
            session($sessionUpdates);
        }

        return response()->json(['status' => 'saved']);
    });

    Route::post('/sidebar/save-setting', function (Request $request) {
        $data = $request->validate([
            'name' => ['required', 'in:sidebar_active_tab,sidebar_open_category,sidebar_components_import_context,sidebar_projects_tree_position'],
            'value' => ['present'], 'user_id' => ['prohibited'],
        ]);
        $value = is_array($data['value']) ? json_encode($data['value'], JSON_THROW_ON_ERROR) : $data['value'];
        abort_unless(is_string($value) && strlen($value) <= 65536, 422);
        UserSetting::set($data['name'], $value);

        return response()->json(['status' => 'saved']);
    });

    Route::get('/ui/components/catalog', [ComponentEditorController::class, 'catalog']);
    Route::post('/ui/components/editor', [ComponentEditorController::class, 'save']);

    Route::post('/ui/components/import-html', [ComponentImportController::class, 'import'])
        ->name('ui.components.import-html');

    Route::post('/ui/components/load', [ComponentImportController::class, 'load'])
        ->name('ui.components.load');
});

require __DIR__.'/auth.php';
