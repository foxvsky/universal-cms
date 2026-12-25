@foreach(\App\Models\Widget::where('active',true)->where('area',$area)->orderBy('sort')->orderBy('id')->get() as $widget)
@if(app(\App\Cms\Appearance\WidgetConditions::class)->matches($widget->conditions??[],$record->type??null))
<section class="widget"><h3>{{ $widget->name }}</h3>{!! app(\App\Cms\Rendering\ComponentRegistry::class)->render($widget->type,$widget->config??[]) !!}</section>
@endif
@endforeach
