<?php
namespace App\Cms\Rendering;
final class ShortcodeRenderer {
 public function __construct(private HtmlSanitizer $sanitizer,private ComponentRegistry $components){}
 /** Starter grammar: an entire paragraph or standalone text shortcode, no nesting or attribute substitution. */
 public function render(string $html): string {
    if(strlen($html)>2_000_000)return '';
    $clean=$this->sanitizer->clean($html);
    return $this->renderNodes($clean);
 }
 private function renderNodes(string $html): string {
    $dom=new \DOMDocument('1.0','UTF-8');
    $previous=libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="cms-root">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);
    libxml_clear_errors();libxml_use_internal_errors($previous);
    $xpath=new \DOMXPath($dom);
    $nodes=iterator_to_array($xpath->query('//div[@id="cms-root"]//p[not(*)]'));
    $count=0;
    foreach($nodes as $node){
        if(++$count>200)break;
        $text=trim($node->textContent);
        if(strlen($text)>4096)continue;
        if(!preg_match('~^\[(products|latest_posts|slider|menu|image|site_setting|form|listing)((?:\s+[a-z_]+="[^"<>\[\]]{0,200}")*)\]$~D',$text,$m))continue;
        preg_match_all('/([a-z_]+)="([^"]*)"/',$m[2],$matches,PREG_SET_ORDER);
        $props=[];foreach($matches as $match)$props[$match[1]]=$match[2];
        $rendered=$this->components->render($m[1],$props);
        // Import trusted component output as HTML, not as executable PHP or template source.
        $fragment=new \DOMDocument('1.0','UTF-8');$prev=libxml_use_internal_errors(true);
        $fragment->loadHTML('<?xml encoding="UTF-8"><div id="fragment">'.$rendered.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);
        libxml_clear_errors();libxml_use_internal_errors($prev);
        $wrapper=(new \DOMXPath($fragment))->query('//div[@id="fragment"]')->item(0);
        if($wrapper){foreach(iterator_to_array($wrapper->childNodes) as $child)$node->parentNode->insertBefore($dom->importNode($child,true),$node);}
        $node->parentNode->removeChild($node);
    }
    $root=$xpath->query('//div[@id="cms-root"]')->item(0);$out='';
    if($root)foreach($root->childNodes as $child)$out.=$dom->saveHTML($child);
    return $out;
 }
}
