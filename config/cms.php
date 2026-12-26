<?php
return [
    'version' => '0.1.0-dev',
    'extensions'=>[], // Trusted developer classes deployed with code; never accept PHP from database.
    'modules'=>['users'=>['name'=>'Users','dependencies'=>[],'enabled'=>true],'settings'=>['name'=>'Settings','dependencies'=>['users'],'enabled'=>true]],
    'features'=>[],
    'media_disk' => env('CMS_MEDIA_DISK', 'local'),
    'assignable_permissions'=>['content.read','content.write','content.publish','media.read','media.write','appearance.read','appearance.write','lead.read','lead.write','settings.read','seo.read'],
    'reserved' => ['admin','api','storage','build','media','up','health','login','logout','install','livewire','filament','robots.txt','sitemap.xml','.well-known','search','forms','catalog','preview','favicon.ico'],
    'types' => ['product' => 'Sản phẩm','post' => 'Bài viết','page' => 'Trang'],
    'patterns' => ['product' => '/san-pham/{slug}','post' => '/tin-tuc/{slug}','page' => '/{slug}'],
    'layouts' => ['full' => 'Full width','boxed' => 'Boxed','left' => 'Left sidebar','right' => 'Right sidebar','both' => 'Both sidebars','blank' => 'Blank'],
    'presets' => ['admin-thumb'=>[150,150],'product-thumb'=>[300,300],'product-card'=>[600,600],'product-detail'=>[1200,1200],'blog-cover'=>[1200,630],'og-image'=>[1200,630],'banner-desktop'=>[1920,700],'banner-mobile'=>[768,960]],
];
