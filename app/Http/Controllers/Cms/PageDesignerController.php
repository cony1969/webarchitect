<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Services\Cms\PageDesigner;
use Illuminate\Http\Request;

final class PageDesignerController extends Controller
{
    public function __construct(private PageDesigner $designer) {}

    public function show(Request $request, string $id)
    {
        $page = $this->designer->find($request->user(), $id);
        return response()->json(['data' => $this->designer->data($request->user(), $page), 'catalog' => $this->designer->catalog($request->user(), $page)]);
    }

    public function preview(Request $request, string $id)
    {
        $data = $request->validate(['document' => ['required', 'array']]);
        return response()->json(['data' => $this->designer->preview($request->user(), $this->designer->find($request->user(), $id), $data['document'])]);
    }

    public function layout(Request $request, string $id)
    {
        $data = $request->validate(['layout_id' => ['required', 'uuid']]);
        return response()->json(['data' => $this->designer->layout($request->user(), $this->designer->find($request->user(), $id), $data['layout_id'])]);
    }

    public function component(Request $request, string $id)
    {
        $data = $request->validate(['component_id' => ['required', 'uuid'], 'revision' => ['required', 'integer', 'min:1']]);
        $page = $this->designer->find($request->user(), $id);
        $component = $this->designer->settings($request->user(), $page, $data['component_id'], $data['revision']);
        return response()->json(['data' => app(\App\Services\Cms\ComponentLibrary::class)->editorData($component), 'catalog' => $this->designer->catalog($request->user(), $page)]);
    }

    public function save(Request $request, string $id)
    {
        $data = $request->validate(['name' => ['required','string','max:160'], 'document' => ['required','array'], 'revision' => ['required','integer','min:1'], 'layout_id' => ['nullable','uuid']]);
        $page = $this->designer->save($request->user(), $this->designer->find($request->user(), $id), $data);
        return response()->json(['data' => $this->designer->data($request->user(), $page), 'catalog' => $this->designer->catalog($request->user(), $page), 'project_tree' => ProjectTreeController::snapshot($request->user())]);
    }

    public function html(Request $request, string $id)
    {
        $page = $this->designer->find($request->user(), $id);
        $html = app(\App\Services\Cms\StaticPage::class)->render($page, $this->designer->data($request->user(), $page)['preview']);
        $response = response($html)->header('Content-Type','text/html; charset=UTF-8')->header('X-Content-Type-Options','nosniff')->header('Cache-Control','no-store');
        if ($request->boolean('download')) $response->header('Content-Disposition','attachment; filename="'.$page->slug.'.html"');
        return $response;
    }
}
