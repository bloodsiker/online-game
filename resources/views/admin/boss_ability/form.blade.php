@extends('admin.layout.base')

@php
    $editing = $ability->exists;
    $configText = old('default_config', $ability->default_config ? json_encode($ability->default_config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '');
@endphp

@section('title')
    {{ $editing ? 'Способность: '.$ability->name : 'Новая способность босса' }}
@endsection

@section('body')
    <div class="row">
        <div class="col-md-8">
            <section class="card">
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <strong>Способность не сохранена:</strong>
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ $editing ? route('admin.boss_ability.update', $ability) : route('admin.boss_ability.store') }}" method="post" enctype="multipart/form-data">
                        {{ csrf_field() }}

                        <div class="row">
                            <div class="col-md-8">
                                @include('admin.partials.content-translations', ['prefix' => 'boss-ability-'.$ability->id, 'content' => $ability, 'fields' => [
                                    'name' => ['label' => 'Название'],
                                    'description' => ['label' => 'Описание для бестиария', 'multiline' => true],
                                ]])
                                <small class="text-muted d-block">Пустое описание — в бестиарии выводится автоматическое описание механики с числами из конфига.</small>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Slug</label>
                                    <input class="form-control" name="slug" maxlength="64" required pattern="[a-z0-9_]+" value="{{ old('slug', $ability->slug) }}" placeholder="witch_silence_curse">
                                    <small class="text-muted">Латиница, цифры и «_». Одинаковый на локалке и проде.</small>
                                </div>
                                <div class="form-group">
                                    <label>Тип механики (поведение)</label>
                                    <select class="form-control" name="mechanic_type" required>
                                        @foreach($types as $type)
                                            <option value="{{ $type->value }}" @selected(old('mechanic_type', $ability->mechanic_type?->value) === $type->value)>{{ $type->getIcon() }} {{ $type->getLabel() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Пресет конфига (JSON)</label>
                            <textarea class="form-control font-monospace" name="default_config" rows="5" placeholder='{"effect_type":"silence","duration":40,"cooldown_turns":28}'>{{ $configText }}</textarea>
                            <small class="text-muted">Значения по умолчанию. Ключи из конфига механики у босса перекрывают их.</small>
                        </div>

                        <div class="form-group">
                            <label>Иконка</label>
                            <div class="mb-2">
                                <img src="{{ $ability->mechanic_type ? $ability->iconUrl() : asset('main/images/effects-unavailable.png') }}" alt="" style="width:60px;height:60px;object-fit:contain;border:1px solid #ddd;padding:3px;background:#fff;">
                            </div>
                            <input type="file" class="form-control" name="icon" accept="image/*">
                            <small class="form-text text-muted">Квадратная, 200×200 px, максимум 4 МБ. Без иконки используется иконка типа механики.</small>
                            @if($ability->getRawOriginal('icon'))
                                <div class="checkbox-custom checkbox-default mt-2">
                                    <input type="checkbox" id="delete-ability-icon" name="delete_icon" value="1">
                                    <label for="delete-ability-icon">Удалить текущую иконку</label>
                                </div>
                            @endif
                        </div>

                        <button class="btn btn-primary">{{ $editing ? 'Сохранить' : 'Создать' }}</button>
                        <a href="{{ route('admin.boss_abilities') }}" class="btn btn-default">К списку</a>
                    </form>

                    @if($editing)
                        <form action="{{ route('admin.boss_ability.destroy', $ability) }}" method="post" class="mt-3"
                              onsubmit="return confirm('Удалить способность?');">
                            {{ csrf_field() }}
                            {{ method_field('DELETE') }}
                            <button class="btn btn-danger btn-sm" @disabled($ability->mechanics()->exists())>Удалить</button>
                            @if($ability->mechanics()->exists())
                                <small class="text-muted">Используется у боссов: {{ $ability->mechanics()->count() }}</small>
                            @endif
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
