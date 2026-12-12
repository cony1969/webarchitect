<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UI\ComponentImportController;
use App\Http\Controllers\UI\ProjectConfigController;
use App\Models\UserSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/cookies', 'pages.cookies')->name('cookies');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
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
        $request->validate([
            'width' => ['sometimes', 'integer', 'between:200,600'],
            'top_height' => ['sometimes', 'integer', 'between:80,800'],
            'middle_height' => ['sometimes', 'integer', 'between:80,800'],
            'right_width' => ['sometimes', 'integer', 'between:240,700'],
            'right_top_height' => ['sometimes', 'integer', 'between:80,800'],
        ]);
        $map = [
            'sidebar_width' => $request->json('width'),
            'block_top_height' => $request->json('top_height'),
            'block_middle_height' => $request->json('middle_height'),
            'sidebar_right_width' => $request->json('right_width'),
            'block_right_top_height' => $request->json('right_top_height'),
        ];

        $sessionUpdates = [];
        foreach ($map as $key => $value) {
            if ($value !== null) {
                $sessionUpdates[$key] = $value;
                UserSetting::set($key, $value);
            }
        }

        if (! empty($sessionUpdates)) {
            session($sessionUpdates);
        }

        return response()->json(['status' => 'saved']);
    });

    Route::post('/sidebar/save-setting', function (Request $request) {
        $validated = $request->validate([
            'name' => ['required', 'in:sidebar_active_tab,sidebar_open_category,sidebar_projects_tree_position,sidebar_components_import_context'],
            'value' => ['present'],
        ]);
        if (in_array($validated['name'], ['sidebar_projects_tree_position', 'sidebar_components_import_context'], true)) {
            $request->validate(['value' => ['array'], 'value.*' => ['nullable', 'string', 'max:160']]);
        } else {
            $request->validate(['value' => ['nullable', 'string', 'max:160']]);
        }
        $value = $validated['value'];
        UserSetting::set($validated['name'], is_array($value) ? json_encode($value) : $value);

        return response()->json(['status' => 'saved']);
    });

    Route::post('/ui/components/import-html', [ComponentImportController::class, 'import'])
        ->name('ui.components.import-html');

    Route::post('/ui/components/archive', [ComponentImportController::class, 'archive'])->name('ui.components.archive');

    Route::post('/ui/components/load', [ComponentImportController::class, 'load'])
        ->name('ui.components.load');
});

Route::middleware('auth')->group(function () {
    Route::post('/api/ui/save-projects', [ProjectConfigController::class, 'saveProjects']);
    Route::post('/api/ui/save-layouts', [ProjectConfigController::class, 'saveLayouts']);
    Route::post('/profile/save-tabs', [ProfileController::class, 'saveTabs'])->name('profile.save-tabs');
});

require __DIR__.'/auth.php';
