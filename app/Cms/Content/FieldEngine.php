<?php
namespace App\Cms\Content;
use App\Models\{FieldDefinition,PublishedContent};
use Illuminate\Support\Facades\{Validator,DB};
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
final class FieldEngine {
 public function validate(string $type,array $input):array {
    $defs = FieldDefinition::where('content_type',$type)->get()->keyBy('key');
    $unknown = array_diff(array_keys($input), $defs->keys()->all());
    if ($unknown !== []) {
        throw ValidationException::withMessages(['custom_fields' => 'Trường tùy chỉnh không hợp lệ: '.implode(', ', array_values($unknown))]);
    }
    // Apply defaults for missing keys (F19). Explicit null/value in input is preserved.
    foreach ($defs as $key => $def) {
        if (!array_key_exists($key, $input) && $def->default_value !== null && $def->default_value !== '') {
            $input[$key] = match ($def->field_type) {
                'number' => is_numeric($def->default_value) ? 0 + $def->default_value : $def->default_value,
                'boolean' => filter_var($def->default_value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false,
                default => $def->default_value,
            };
        }
    }
    $rules=[];
    foreach($defs as $key => $d){
        $base = ($d->required || $this->isConditionallyRequired($d, $input, $defs)) ? 'required' : 'nullable';
        $rules[$key]=[$base,...match($d->field_type){
            'number'=>['numeric','between:-999999999999,999999999999'],
            'boolean'=>['boolean'],
            'date'=>['date_format:Y-m-d'],
            'select'=>[Rule::in(array_keys($d->choices??[]))],
            'media'=>['integer',Rule::exists('media','id')->where('is_private',0)],
            'textarea'=>['string','max:2000'],
            'url'=>['string','max:500','url:http,https'],
            'email'=>['string','max:191','email:rfc'],
            default=>['string','max:191'],
        }];
    }
    return Validator::make($input,$rules)->validate();
 }

 private function isConditionallyRequired(FieldDefinition $def, array $input, $defs): bool
 {
    $conditions = $def->conditions ?? [];
    $rule = $conditions['required_when'] ?? null;
    if (!is_array($rule)) return false;

    $field = $rule['field'] ?? null;
    $operator = $rule['operator'] ?? 'equals';
    if (!is_string($field) || $field === '' || !is_string($operator)) return false;
    // Condition can only reference a known field definition for the same type.
    if (!$defs->has($field)) return false;

    $actual = $input[$field] ?? null;
    $expected = $rule['value'] ?? null;
    if (in_array($operator, ['in','not_in'], true) && is_string($expected)) {
        $decoded = json_decode($expected, true);
        $expected = is_array($decoded) ? $decoded : $expected;
    }

    return match ($operator) {
        'equals' => $actual == $expected,
        'not_equals' => $actual != $expected,
        'in' => is_array($expected) && in_array($actual, $expected, false),
        'not_in' => is_array($expected) && !in_array($actual, $expected, false),
        'filled' => $actual !== null && $actual !== '',
        'empty' => $actual === null || $actual === '',
        default => false, // unknown operator => fail closed (do not force-require)
    };
 }
 public function publicValues(string $type,array $values):array {
    $keys=FieldDefinition::where('content_type',$type)->where('is_public',true)->pluck('key')->all();
    return array_intersect_key($values,array_flip($keys));
 }
 public function project(PublishedContent $record,array $values):void {
    DB::table('published_field_values')->where('published_content_id',$record->id)->delete();
    foreach(FieldDefinition::where('content_type',$record->type)->where('is_public',true)->get() as $d){
        $v=$values[$d->key]??null;if($v===null||is_array($v))continue;
        DB::table('published_field_values')->insert(['published_content_id'=>$record->id,'field_key'=>$d->key,'value_text'=>mb_substr((string)$v,0,191),'value_number'=>$d->field_type==='number'?$v:null]);
    }
 }
}
