<section class="widget cms-form">
<h2>{{ $form->name }}</h2>
@if(session('cms_success'))<p class="cms-form-success" role="status">{{ session('cms_success') }}</p>@endif
@if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form method="POST" action="{{ route('cms.form.submit',$form->key) }}" data-cms-form>@csrf
@foreach($form->fields??[] as $field)
@php($fieldId='cms-field-'.$field['key'])
@php($errorId=$fieldId.'-error')
@php($errorKey=$field['key'])
@php($oldKey='fields.'.$field['key'])
@php($hasError=$errors->has($errorKey))
<label class="cms-form-field"><span>{{ $field['label'] }} {{ ($field['required']??false)?'*':'' }}</span>
@if($field['type']==='textarea')<textarea id="{{ $fieldId }}" name="fields[{{ $field['key'] }}]" maxlength="2000" @required($field['required']??false) @if($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif>{{ old($oldKey) }}</textarea>
@elseif($field['type']==='select')<select id="{{ $fieldId }}" name="fields[{{ $field['key'] }}]" @required($field['required']??false) @if($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif><option value="">Chọn</option>@foreach($field['choices']??[] as $value=>$label)<option value="{{ $value }}" @selected((string)old($oldKey)===(string)$value)>{{ $label }}</option>@endforeach</select>
@else<input id="{{ $fieldId }}" name="fields[{{ $field['key'] }}]" type="{{ match($field['type']){'email'=>'email','phone'=>'tel','number'=>'number',default=>'text'} }}" value="{{ old($oldKey) }}" @if($field['type']==='email') autocomplete="email" @elseif($field['type']==='phone') autocomplete="tel" @else autocomplete="off" @endif @required($field['required']??false) @if($hasError) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif>
@endif
@if($hasError)<span id="{{ $errorId }}" class="cms-field-error">{{ $errors->first($errorKey) }}</span>@endif
</label>
@endforeach
<div hidden aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
<label><input type="checkbox" name="consent" value="1" required> {{ $form->consent_label }}</label>
<p class="muted">Thời hạn lưu: {{ $form->retention_days }} ngày.</p>
<button class="button-link" type="submit" data-form-submit>Gửi thông tin</button>
<span class="sr-only" role="status" aria-live="polite" data-form-submit-status></span>
</form>
</section>
