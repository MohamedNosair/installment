{{-- Branch form fields, shared by the create and edit modals. $prefix keeps ids unique; $values holds old input after a failed submit. --}}
@php $err = fn ($f) => !empty($values) && $errors->has($f); @endphp
<div class="mb-3">
    <label for="{{ $prefix }}_name" class="form-label">اسم الفرع <span class="text-danger">*</span></label>
    <div class="input-group">
        <span class="input-group-text"><i class="bi bi-shop-window"></i></span>
        <input type="text" class="form-control {{ $err('name') ? 'is-invalid' : '' }}" id="{{ $prefix }}_name" name="name" value="{{ $values['name'] ?? '' }}" placeholder="مثلاً: فرع مدينة نصر" required maxlength="255">
        @if($err('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
    </div>
</div>
<div class="mb-3">
    <label for="{{ $prefix }}_phone" class="form-label">التليفون</label>
    <div class="input-group">
        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
        <input type="tel" class="form-control {{ $err('phone') ? 'is-invalid' : '' }}" id="{{ $prefix }}_phone" name="phone" value="{{ $values['phone'] ?? '' }}" dir="ltr" placeholder="01xxxxxxxxx" maxlength="20">
        @if($err('phone'))<div class="invalid-feedback">{{ $errors->first('phone') }}</div>@endif
    </div>
</div>
<div>
    <label for="{{ $prefix }}_address" class="form-label">العنوان</label>
    <div class="input-group">
        <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
        <input type="text" class="form-control {{ $err('address') ? 'is-invalid' : '' }}" id="{{ $prefix }}_address" name="address" value="{{ $values['address'] ?? '' }}" placeholder="المدينة - المنطقة" maxlength="500">
        @if($err('address'))<div class="invalid-feedback">{{ $errors->first('address') }}</div>@endif
    </div>
</div>
