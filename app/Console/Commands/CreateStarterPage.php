<?php

namespace App\Console\Commands;

use App\Models\Cms\Component;
use App\Models\Cms\Page;
use App\Models\Cms\Section;
use App\Models\User;
use App\Services\Cms\DocumentStore;
use App\Services\Cms\DomainStore;
use App\Services\Cms\PageDesigner;
use App\Services\Cms\StarterLayouts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateStarterPage extends Command
{
    protected $signature = 'cms:create-starter-page {--user= : Email vlastníka}';
    protected $description = 'Vytvorí samostatný ukážkový web s jednou stránkou bez publikovania alebo DNS zmien.';

    public function handle(DocumentStore $store, DomainStore $domains, PageDesigner $designer, StarterLayouts $layouts): int
    {
        $user=User::where('email',$this->option('user'))->firstOrFail();
        $page=DB::transaction(function()use($user,$store,$domains,$designer,$layouts){
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $existing=Page::where('user_id',$user->id)->where('settings->starter_page_version',1)->first();
            if($existing)return $existing;
            $layouts->install($user);
            $project=$store->create('projects',$user,['name'=>'Prvý web – ukážka']);
            $domain=$domains->save($user,['project_id'=>$project->id,'name'=>'prvy-web.local','settings'=>['description'=>'Pracovná ukážka jednej stránky; doména sa nevytvára v DNS.','site_type'=>'static']]);
            $page=$store->create('pages',$user,['name'=>'Úvod','slug'=>'uvod','project_id'=>$project->id,'domain_id'=>$domain->id]);
            $layout=Section::where('user_id',$user->id)->where('kind','layout_template')->where('name','topbar')->firstOrFail();
            $document=$designer->layout($user,$page,$layout->id)['document'];
            $node=fn($type,$attributes=[],$children=[])=>['id'=>(string)Str::uuid(),'type'=>$type,'attributes'=>$attributes,'children'=>$children];
            $sections=[
                $node('section',['id'=>'uvod','class'=>'wa-demo-hero p-4 p-md-5 rounded-3 my-4','editor_label'=>'Úvodná sekcia'],[
                    $node('p',['class'=>'text-uppercase fw-bold mb-3'],['MÔJ PRVÝ WEB']),$node('h1',['class'=>'display-4 fw-bold'],['Váš nápad. Váš priestor.']),
                    $node('p',['class'=>'lead col-lg-8'],['Jednoduchá stránka postavená z opakovane použiteľných komponentov. Vyberte text alebo oblasť a prispôsobte si ju.']),
                    $node('a',['class'=>'btn btn-primary btn-lg','href'=>'#kontakt'],['Spojme sa']),
                ]),
                $node('section',['id'=>'o-nas','class'=>'py-5','editor_label'=>'O nás'],[
                    $node('h2',['class'=>'h1 mb-4'],['Čo ponúkame']),$node('div',['class'=>'row g-4'],[
                        $node('article',['class'=>'col-md-4'],[$node('h3',['class'=>'h4'],['Prehľadnosť']),$node('p',[],['Jasné informácie a obsah, ktorý návštevník ľahko nájde.'])]),
                        $node('article',['class'=>'col-md-4'],[$node('h3',['class'=>'h4'],['Vlastný vzhľad']),$node('p',[],['Farby, medzery a písmo si nastavíte priamo pri vybranom objekte.'])]),
                        $node('article',['class'=>'col-md-4'],[$node('h3',['class'=>'h4'],['Jednoduché úpravy']),$node('p',[],['Spoločné nastavenia upravíte naraz označením viacerých objektov.'])]),
                    ]),
                ]),
                $node('section',['id'=>'kontakt','class'=>'border-top py-5','editor_label'=>'Kontakt'],[$node('h2',['class'=>'h1'],['Porozprávajme sa']),$node('p',['class'=>'lead'],['Sem napíšte svoj kontakt alebo pozvanie k spolupráci.'])]),
            ];
            $content=Component::where('user_id',$user->id)->whereNull('project_id')->where('slug','bootstrap-content')->first();
            $replaced=false;
            $replace=function($nodes)use(&$replace,$content,$sections,&$replaced){$out=[];foreach($nodes as $item){if(is_array($item)&&$item['type']==='cms-component'&&($item['attributes']['component_id']??null)===$content?->id){array_push($out,...$sections);$replaced=true;}else{if(is_array($item))$item['children']=$replace($item['children']);$out[]=$item;}}return $out;};
            $document['nodes']=$replace($document['nodes']);if(!$replaced)array_push($document['nodes'],...$sections);
            $document['css'].="\n.wa-demo-hero{background:linear-gradient(120deg,#e9f7f6,#f4f8fc);color:#173b42}html{scroll-behavior:smooth}";
            $page=$designer->save($user,$page,['name'=>'Úvod','revision'=>1,'document'=>$document,'layout_id'=>$layout->id]);
            $settings=$page->settings;$settings['starter_page_version']=1;$store->update('pages',$user,$page->id,['revision'=>$page->revision,'settings'=>$settings]);
            $navbar=Component::where('user_id',$user->id)->where('project_id',$project->id)->where('slug','bootstrap-navbar')->first();
            if($navbar){$doc=$navbar->document;$linkIndex=0;$links=[['Úvod','#uvod'],['O nás','#o-nas'],['Kontakt','#kontakt']];
                $walk=function(&$nodes)use(&$walk,&$linkIndex,$links){foreach($nodes as &$item){if(!is_array($item))continue;$class=$item['attributes']['class']??'';
                    if($item['type']==='a'&&str_contains($class,'navbar-brand')){$item['children']=['Prvý web'];$item['attributes']['href']='#uvod';}
                    elseif($item['type']==='a'&&str_contains($class,'nav-link')&&isset($links[$linkIndex])){[$label,$href]=$links[$linkIndex++];$item['children']=[$label];$item['attributes']['href']=$href;}
                    elseif($item['type']==='a'&&str_contains($class,'btn')){$item['children']=['Kontakt'];$item['attributes']['href']='#kontakt';}
                    $walk($item['children']);}};
                $walk($doc['nodes']);$store->update('components',$user,$navbar->id,['revision'=>$navbar->revision,'document'=>$doc]);}
            return $page->fresh();
        });
        $this->info('Ukážková stránka pripravená: '.$page->name.' ('.$page->id.').');
        return self::SUCCESS;
    }
}
