<?php
namespace App\Cms\Rendering;
final class HtmlSanitizer {
    public function clean(?string $html): string {
        $config=\HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed','p[style],br,strong,b,em,i,u,s,h2,h3,h4,h5,h6,ul,ol,li,blockquote,pre,code,table,thead,tbody,tr,th,td,a[href|title],img[src|alt|title|width|height|data-id],hr');
        $config->set('CSS.AllowedProperties',['text-align']);
        $config->set('HTML.DefinitionID', 'universal-cms-content-media');
        $config->set('HTML.DefinitionRev', 1);
        $config->set('URI.AllowedSchemes',['http'=>true,'https'=>true,'mailto'=>true,'tel'=>true]);
        $config->set('Cache.DefinitionImpl',null);
        $definition = $config->maybeGetRawHTMLDefinition();
        $definition?->addAttribute('img', 'data-id', 'Number');
        return (new \HTMLPurifier($config))->purify($html ?? '');
    }
}
