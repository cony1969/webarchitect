<?php

use App\Models\Cms\Component;
use App\Models\Cms\Page;
use App\Models\Cms\Section;
use App\Models\User;
use App\Services\Cms\DocumentData;
use App\Services\Cms\DocumentStore;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user=User::factory()->create();
    $this->store=app(DocumentStore::class);
    $this->project=$this->store->create('projects',$this->user,['name'=>'Web']);
    $this->page=$this->store->create('pages',$this->user,['name'=>'Úvod','slug'=>'uvod','project_id'=>$this->project->id]);
    $this->artisan('cms:install-layouts',['--user'=>$this->user->email])->assertSuccessful();
    $this->layout=Section::where('user_id',$this->user->id)->where('name','topbar')->sole();
    $this->url='/api/cms/page-designer/'.$this->page->id;
    $this->actingAs($this->user);
});

it('creates a page draft from a layout and persists reusable project settings without changing the template',function(){
    $original=$this->layout->document;
    $this->getJson($this->url)->assertOk()->assertJsonPath('data.document.nodes',[]);
    $draft=$this->postJson($this->url.'/layout',['layout_id'=>$this->layout->id])->assertOk()->json('data.document');
    expect($draft['nodes'][0]['id'])->not->toBe($original['nodes'][0]['id'])
        ->and(Component::where('project_id',$this->project->id)->count())->toBe(0)->and($this->page->fresh()->revision)->toBe(1);
    $saved=$this->putJson($this->url,['name'=>'Prvá stránka','revision'=>1,'document'=>$draft,'layout_id'=>$this->layout->id])->assertOk()->assertJsonPath('data.name','Prvá stránka')->json('data');
    expect(Component::where('project_id',$this->project->id)->count())->toBeGreaterThan(0)
        ->and($this->layout->fresh()->document)->toBe($original)->and($this->layout->fresh()->revision)->toBe(1);
    foreach(Component::where('project_id',$this->project->id)->get() as $component) expect(json_decode($component->getRawOriginal('document'),true)['nodes'])->toBe([]);
    $count=Component::count();
    $this->putJson($this->url,['name'=>'Stará verzia','revision'=>1,'document'=>$draft])->assertConflict();
    expect(Component::count())->toBe($count);
    $this->getJson($this->url)->assertOk()->assertJsonPath('data.document',$saved['document']);
});

it('inserts the selected saved variant when personal and shared layouts have the same identity in the library', function () {
    $personal = app(\App\Services\Cms\LayoutEditor::class)->save($this->user, [
        'name' => 'blank', 'document' => DocumentData::empty(),
    ]);
    $shared = $personal->replicate(['revision']);
    $shared->fill(['user_id' => null, 'owner_key' => 'library', 'document' => DocumentData::empty()]);
    $this->store->save($shared, null);

    $updated = DocumentData::fromLegacy([
        'type' => 'div', 'style' => 'background-color: #48b602;', 'content' => 'Text layoutu',
    ]);
    $this->putJson('/api/cms/layouts/'.$personal->id, [
        'name' => 'blank', 'revision' => $personal->revision, 'document' => $updated,
    ])->assertOk();

    $variants = collect($this->getJson($this->url)->assertOk()->json('catalog.layouts'))
        ->where('legacy_id', $personal->legacy_id)->values();
    expect($variants->pluck('id')->all())->toBe([$personal->id, $shared->id])
        ->and($variants->pluck('shared')->all())->toBe([false, true]);

    $this->postJson($this->url.'/layout', ['layout_id' => $personal->id])->assertOk()
        ->assertJsonPath('data.layout_id', $personal->id)
        ->assertJsonPath('data.layout_revision', $personal->revision + 1)
        ->assertJsonPath('data.document.nodes.0.children.0', 'Text layoutu')
        ->assertJsonPath('data.document.nodes.0.attributes.style', 'background-color: #48b602;');
    $this->postJson($this->url.'/layout', ['layout_id' => $shared->id])->assertOk()
        ->assertJsonPath('data.layout_id', $shared->id)
        ->assertJsonPath('data.document.nodes', []);
    expect($shared->fresh()->document)->toEqual(DocumentData::empty())
        ->and($this->page->fresh()->document)->toEqual(DocumentData::empty());
});

it('saves nested content and instance styles and exports usable HTML without editor helpers or user scripts',function(){
    $source=Component::where('user_id',$this->user->id)->where('slug','bootstrap-container')->sole();
    $document=DocumentData::empty();
    $document['nodes'][]=['id'=>(string)Str::uuid(),'type'=>'cms-component','attributes'=>['component_id'=>$source->id,'content_target'=>'root','instance_style'=>['color'=>'red','padding'=>'20px'],'instance_classes'=>'shadow'],'children'=>[
        ['id'=>(string)Str::uuid(),'type'=>'h1','attributes'=>['id'=>'uvod'],'children'=>['Môj prvý web']],
        ['id'=>(string)Str::uuid(),'type'=>'a','attributes'=>['href'=>'#uvod'],'children'=>['Na začiatok']],
    ]];
    $document['js']='alert("NEVER-RUN")';
    $this->postJson($this->url.'/preview',['document'=>$document])->assertOk()->assertJsonPath('data.preview.objects.class','container shadow');
    $this->putJson($this->url,['name'=>'Môj web','revision'=>1,'document'=>$document])->assertOk();
    $html=$this->get($this->url.'/html?download=1')->assertOk()->assertHeader('Content-Type','text/html; charset=UTF-8');
    $html->assertSee('Môj prvý web',false)->assertSee('href="#uvod"',false)->assertSee('padding:20px !important',false)
        ->assertDontSee('data-wa-layout-node',false)->assertDontSee('editor_id',false)->assertDontSee('<script',false)->assertDontSee('NEVER-RUN',false);
    expect($html->headers->get('Content-Disposition'))->toContain('uvod.html');
});

it('isolates pages layouts and component definitions by owner and rolls back invalid compositions',function(){
    $other=User::factory()->create();
    $foreign=$this->store->create('components',$other,['name'=>'Cudzí','slug'=>'cudzi','document'=>DocumentData::fromLegacy(['type'=>'div'])]);
    $document=DocumentData::empty();$document['nodes'][]=['id'=>(string)Str::uuid(),'type'=>'cms-component','attributes'=>['component_id'=>$foreign->id],'children'=>[]];
    $this->putJson($this->url,['name'=>'Úvod','revision'=>1,'document'=>$document])->assertNotFound();
    expect($this->page->fresh()->revision)->toBe(1)->and(Component::where('project_id',$this->project->id)->count())->toBe(0);
    $this->actingAs($other)->getJson($this->url)->assertNotFound();
    $this->postJson($this->url.'/layout',['layout_id'=>$this->layout->id])->assertNotFound();
    $this->get($this->url.'/html')->assertNotFound();
});

it('rejects unsafe menu links and invalid CSS without modifying the page',function(){
    $document=DocumentData::fromLegacy(['type'=>'a','href'=>'javascript:alert(1)','content'=>'Click']);
})->throws(\Illuminate\Validation\ValidationException::class);

it('opens one independent project settings record for component editing and reuses it',function(){
    $source=Component::where('user_id',$this->user->id)->where('slug','bootstrap-navbar')->sole();
    $a=$this->postJson($this->url.'/component',['component_id'=>$source->id,'revision'=>1])->assertOk()->json('data.id');
    $b=$this->postJson($this->url.'/component',['component_id'=>$source->id,'revision'=>1])->assertOk()->json('data.id');
    expect($a)->toBe($b)->and($a)->not->toBe($source->id)->and(Component::where('project_id',$this->project->id)->count())->toBe(1);
    $this->postJson($this->url.'/component',['component_id'=>$source->id,'revision'=>99])->assertConflict();
});

it('persists duplicated moved and removed instances while retaining one reusable component definition',function(){
    $source=Component::where('user_id',$this->user->id)->where('slug','bootstrap-container')->sole();
    $original=$source->document;
    $text=['id'=>(string)Str::uuid(),'type'=>'p','attributes'=>[],'children'=>['Vnorený obsah']];
    $placement=fn($children=[])=>['id'=>(string)Str::uuid(),'type'=>'cms-component','attributes'=>['component_id'=>$source->id,'content_target'=>'root'],'children'=>$children];
    $document=DocumentData::empty();$document['nodes']=[$placement([$text]),$placement()];
    $save=function($document,$revision){
        $this->putJson($this->url,['name'=>'Úvod','document'=>$document,'revision'=>$revision])->assertOk();
        return $this->getJson($this->url)->assertOk()->json('data.document');
    };
    $document=$save($document,1);
    $settingsId=$document['nodes'][0]['attributes']['component_id'];
    expect($settingsId)->not->toBe($source->id)
        ->and($document['nodes'][1]['attributes']['component_id'])->toBe($settingsId);
    $this->postJson($this->url.'/component',['component_id'=>$settingsId,'revision'=>2])->assertOk()->assertJsonPath('data.id',$settingsId);

    $copy=$document['nodes'][0];$copy['id']=(string)Str::uuid();$copy['children'][0]['id']=(string)Str::uuid();
    array_splice($document['nodes'],1,0,[$copy]);
    $document=$save($document,2);
    expect($document['nodes'][1])->toEqual($copy)
        ->and(Component::where('project_id',$this->project->id)->count())->toBe(1);

    array_splice($document['nodes'],1,1);
    $document['nodes'][1]['children'][]=$copy;
    $document=$save($document,3);
    expect($document['nodes'][1]['children'][0])->toEqual($copy)
        ->and($document['nodes'][0]['children'][0])->toEqual($text);
    $this->postJson($this->url.'/preview',['document'=>$document])->assertOk()
        ->assertJsonPath('data.preview.objects.1.content.0.data-wa-layout-node',$copy['id']);

    $document['nodes'][1]['children']=[];
    $document=$save($document,4);
    expect($document['nodes'][1]['children'])->toBe([])
        ->and($document['nodes'][0]['children'][0])->toEqual($text)
        ->and(Component::where('project_id',$this->project->id)->count())->toBe(1)
        ->and(Component::findOrFail($settingsId)->settings['base_component_id'])->toBe($source->id)
        ->and($source->fresh()->document)->toEqual($original);
});

it('creates a separate single-page starter web once with functioning local navigation',function(){
    $this->artisan('cms:create-starter-page',['--user'=>$this->user->email])->assertSuccessful();
    $page=Page::where('user_id',$this->user->id)->where('settings->starter_page_version',1)->sole();
    expect($page->project_id)->not->toBe($this->project->id)->and($page->domain->name)->toBe('prvy-web.local');
    $html=$this->get('/api/cms/page-designer/'.$page->id.'/html')->assertOk();
    $html->assertSee('Váš nápad. Váš priestor.',false)->assertSee('href="#kontakt"',false)->assertSee('id="kontakt"',false)->assertSee('Prvý web',false);
    $count=Page::where('user_id',$this->user->id)->count();
    $this->artisan('cms:create-starter-page',['--user'=>$this->user->email])->assertSuccessful();
    expect(Page::where('user_id',$this->user->id)->count())->toBe($count);
});
