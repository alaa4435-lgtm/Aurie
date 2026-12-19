{{--
    The fields of one learning resource form (admin content page).
    $prefix: unique id prefix; $errorsBag: this form's MessageBag; $value: fn (string $field) => the value to show.
--}}
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
    <x-admin.field :for="$prefix.'-title_en'" :label="__('admin.labels.title').' ('.__('admin.content.english').')'" :error="$errorsBag->first('title_en')" class="lg:col-span-3">
        <x-admin.input :id="$prefix.'-title_en'" name="title_en" lang="en" dir="ltr" required :value="$value('title_en')" :invalid="$errorsBag->has('title_en')" />
    </x-admin.field>

    <x-admin.field :for="$prefix.'-title_ar'" :label="__('admin.labels.title').' ('.__('admin.content.arabic').')'" :error="$errorsBag->first('title_ar')" class="lg:col-span-3">
        <x-admin.input :id="$prefix.'-title_ar'" name="title_ar" lang="ar" dir="rtl" required :value="$value('title_ar')" :invalid="$errorsBag->has('title_ar')" />
    </x-admin.field>

    <x-admin.field :for="$prefix.'-url'" :label="__('admin.labels.url')" :error="$errorsBag->first('url')" class="sm:col-span-2 lg:col-span-4">
        <x-admin.input :id="$prefix.'-url'" name="url" type="url" dir="ltr" required placeholder="https://" :value="$value('url')" :invalid="$errorsBag->has('url')" />
    </x-admin.field>

    <x-admin.field :for="$prefix.'-type'" :label="__('admin.labels.type')" :error="$errorsBag->first('type')">
        <x-admin.select :id="$prefix.'-type'" name="type" :invalid="$errorsBag->has('type')">
            @foreach (__('admin.content.types') as $type => $label)
                <option value="{{ $type }}" @selected(($value('type') ?? 'article') === $type)>{{ $label }}</option>
            @endforeach
        </x-admin.select>
    </x-admin.field>

    <x-admin.field :for="$prefix.'-sort_order'" :label="__('admin.labels.sort_order')" :error="$errorsBag->first('sort_order')">
        <x-admin.input :id="$prefix.'-sort_order'" name="sort_order" type="number" min="0" max="999" :value="$value('sort_order') ?? 0" :invalid="$errorsBag->has('sort_order')" />
    </x-admin.field>
</div>
