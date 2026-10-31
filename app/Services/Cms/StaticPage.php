<?php

namespace App\Services\Cms;

use App\Models\Cms\Page;

final class StaticPage
{
    public static function safeUrl(string $url): bool
    {
        return ! preg_match('/[\x00-\x20\x7f\\\\]/', $url) && ! str_starts_with($url, '//') && (! preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) || preg_match('/^(?:https?:|mailto:|tel:)/i', $url));
    }

    public function render(Page $page, array $preview): string
    {
        $allowed = explode(' ', 'div section article main header footer nav aside span p h1 h2 h3 h4 h5 h6 a button ul ol li dl dt dd strong em b i small label input select option textarea form table thead tbody tfoot tr td th img figure figcaption hr br pre code blockquote');
        $pseudo = []; $index = 0;
        $walk = function ($node) use (&$walk, $allowed, &$pseudo, &$index) {
            if (is_string($node)) return e($node);
            if (! in_array($node['type'] ?? '', $allowed, true)) return '';
            $tag = $node['type'];
            $attrs = array_merge($node, $node['attributes'] ?? []); $html = '';
            if (! empty($attrs['style_rules'])) {
                $scope = 'wa-element-'.++$index;
                $attrs['class'] = trim(($attrs['class'] ?? '').' '.$scope);
                if (!empty($attrs['style'])) { $pseudo[] = '.'.$scope.'{'.$attrs['style'].'}'; unset($attrs['style']); }
                foreach (app(ComponentStyleRows::class)->normalizeRows($attrs['style_rules'], true) as $row) $pseudo[] = implode(',',array_map(fn ($state) => '.'.$scope.$state,$row['pseudos'])).'{'.$row['name'].':'.$row['value'].';}';
            }
            foreach ($attrs as $name => $value) {
                if (! is_scalar($value) || ! preg_match('/^(?:id|class|style|title|role|name|value|placeholder|type|alt|href|src|target|rel|width|height|colspan|rowspan|aria-[a-z-]+)$/', $name) || $name === 'type' && ! isset($node['attributes']['type'])) continue;
                if (in_array($name,['href','src']) && ! self::safeUrl((string)$value)) continue;
                $html .= ' '.$name.'="'.e((string)$value).'"';
            }
            if ($tag === 'form') $html .= ' action="#"';
            if ($tag === 'button') $html .= ' type="button"';
            $children = $node['content'] ?? []; if (! is_array($children) || ! array_is_list($children)) $children = [$children];
            return '<'.$tag.$html.'>'.(in_array($tag,['input','img','hr','br']) ? '' : implode('',array_map($walk,$children)).'</'.$tag.'>');
        };
        $nodes = $preview['objects']; if (! array_is_list($nodes)) $nodes = [$nodes];
        $body = implode('',array_map($walk,$nodes));
        $css = str_replace('<','\\3c ', file_get_contents(public_path('css/bootstrap.min.css'))."\n".$preview['css']."\n".implode("\n",$pseudo));
        return '<!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="Content-Security-Policy" content="default-src &apos;none&apos;; style-src &apos;unsafe-inline&apos;; img-src https: data:; font-src data:; form-action &apos;none&apos;; base-uri &apos;none&apos;"><title>'.e($page->name).'</title><style>'.$css.'</style></head><body>'.$body.'</body></html>';
    }
}
