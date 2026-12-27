{{--
    The name of the stage, at the top of the first tab, in both languages. An empty box is the original name again.
    $stageName: ContentManagementController::stageName().
--}}
@foreach ($stageName['names'] as $locale => $name)
    @php
        $field = 'stage_name_'.$locale;
        $isEdited = ! in_array($name['value'], ['', $name['original']], true);
        $error = $errors->first($field);
        $help = $stageName['projects'] === [] ? null : __('admin.content.stage_name_shared', ['projects' => implode(app()->isLocale('ar') ? '، ' : ', ', $stageName['projects'])]);
        $describedBy = trim(($help ? $field.'-help ' : '').($error ? $field.'-error' : ''));
    @endphp
    <div data-locale="{{ $locale }}" data-text-block="stage_name">
        <x-admin.field :for="$field" :label="__('admin.content.stage_name')" :help="$help" :error="$error">
            <x-slot:actions>
                <button type="button" data-reset-text="{{ $field }}" @class(['text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073]', $focusRing, 'hidden' => ! $isEdited])>{{ __('admin.workspace.restore') }}<span class="sr-only">: {{ __('admin.content.stage_name') }}</span></button>
                <x-admin.badge tone="peach" :class="$isEdited ? '' : 'hidden'" data-edited-badge="{{ $field }}">{{ __('admin.content.lessons.edited') }}</x-admin.badge>
            </x-slot:actions>
            <x-admin.input :id="$field" :name="$field" :lang="$locale" :dir="$locale === 'ar' ? 'rtl' : 'ltr'" :maxlength="\App\Support\StageNames::MAX_LENGTH" :value="$name['value']" :placeholder="$name['original']"
                           :data-saved="$name['saved']" :data-default="$name['original']" data-empty-is-original :aria-describedby="$describedBy ?: null" :invalid="(bool) $error" />
        </x-admin.field>
    </div>
@endforeach
