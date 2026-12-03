@php
    $formKey = 'message-'.($variant?->id ?? 'new-'.$phase);
    $restore = old('form_key') === $formKey;
@endphp
<form method="post" action="{{ $variant ? route('admin.event.appearances.messages.update', [$event, $variant]) : route('admin.event.appearances.messages.store', $event) }}">
@csrf
<input type="hidden" name="form_key" value="{{ $formKey }}">
<input type="hidden" name="phase" value="{{ $phase }}">
@foreach(['ru'=>'Русский', 'uk'=>'Українська'] as $locale => $language)
<div class="form-group"><label for="{{ $formKey }}-{{ $locale }}">{{ $language }} *</label>
<textarea class="form-control" id="{{ $formKey }}-{{ $locale }}" name="text[{{ $locale }}]" rows="4" required maxlength="12000">{{ $restore ? old('text.'.$locale) : ($variant?->text[$locale] ?? '') }}</textarea></div>
@endforeach
<button type="submit" class="btn btn-primary">{{ $variant ? 'Сохранить вариант' : 'Добавить вариант' }}</button>
@if($variant)<button type="submit" form="{{ $formKey }}-delete" class="btn btn-danger">Удалить вариант</button>@endif
</form>
@if($variant)
<form id="{{ $formKey }}-delete" method="post" action="{{ route('admin.event.appearances.messages.destroy', [$event, $variant]) }}">@csrf @method('DELETE')</form>
@endif
