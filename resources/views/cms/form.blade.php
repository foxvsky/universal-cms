<section class="widget cms-form">
<h2>{{ $form->name }}</h2>
@if(session('cms_success'))<p role="status">{{ session('cms_success') }}</p>@endif
@if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form method="POST" action="{{ route('cms.form.submit',$form->key) }}">@csrf
@foreach($form->fields??[] as $field)
<label class="cms-form-field"><span>{{ $field['label'] }} {{ ($field['required']??false)?'*':'' }}</span>
@if($field['type']==='textarea')<textarea name="fields[{{ $field['key'] }}]" maxlength="2000" @required($field['required']??false)></textarea>
@elseif($field['type']==='select')<select name="fields[{{ $field['key'] }}]" @required($field['required']??false)><option value="">Chọn</option>@foreach($field['choices']??[] as $value=>$label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
@else<input name="fields[{{ $field['key'] }}]" type="{{ match($field['type']){'email'=>'email','phone'=>'tel','number'=>'number',default=>'text'} }}" @required($field['required']??false)>
@endif</label>
@endforeach
<div hidden aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
<label><input type="checkbox" name="consent" value="1" required> {{ $form->consent_label }}</label>
<p class="muted">Thời hạn lưu: {{ $form->retention_days }} ngày.</p>
<button class="button-link" type="submit">Gửi thông tin</button>
</form>
</section>
