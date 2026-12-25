<?php
namespace App\Cms\Content;
use App\Models\Term;
use Illuminate\Validation\ValidationException;
final class TaxonomyService {
 public function validate(array $data,?Term $record=null):array {
    $seen=$record?[$record->id]:[];$parent=$data['parent_id']??null;
    while($parent){
        if(in_array((int)$parent,$seen,true)||count($seen)>20)throw ValidationException::withMessages(['parent_id'=>'Danh mục bị vòng lặp hoặc quá sâu.']);
        $seen[]=(int)$parent;$term=Term::findOrFail($parent);
        if($term->taxonomy!==$data['taxonomy'])throw ValidationException::withMessages(['parent_id'=>'Danh mục cha phải cùng taxonomy.']);
        $parent=$term->parent_id;
    }
    if($record && $record->taxonomy!==$data['taxonomy']&&Term::where('parent_id',$record->id)->exists())throw ValidationException::withMessages(['taxonomy'=>'Không thay taxonomy khi còn danh mục con.']);
    return $data;
 }
}
