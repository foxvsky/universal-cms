<?php
use App\Cms\Rendering\HtmlSanitizer;
it('removes script event handlers and javascript links',function(){
 $html=app(HtmlSanitizer::class)->clean('<p onclick="alert(1)">Safe</p><script>alert(1)</script><a href="javascript:alert(1)">Link</a>');
 expect($html)->toContain('Safe')->not->toContain('onclick')->not->toContain('<script')->not->toContain('javascript:');
});
