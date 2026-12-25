<?php
namespace App\Cms\Rendering;
final class HtmlSanitizer {
    public function clean(?string $html): string {
        $config=\HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed','p,br,strong,b,em,i,u,s,h2,h3,h4,h5,h6,ul,ol,li,blockquote,pre,code,table,thead,tbody,tr,th,td,a[href|title],hr');
        $config->set('URI.AllowedSchemes',['http'=>true,'https'=>true,'mailto'=>true,'tel'=>true]);
        $config->set('Cache.DefinitionImpl',null);
        return (new \HTMLPurifier($config))->purify($html ?? '');
    }
}
