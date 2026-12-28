<!-- Question Type Toggle -->
<x-form-field col="mb-4">
    <x-slot:label>
        <i class="fa fa-image text-primary me-1"></i> {{ __('messages.question_type') }}
    </x-slot>

    <div class="btn-group w-100" role="group">
        <input type="radio" class="btn-check" name="question_type" id="text_type" value="text"
            {{ $isImage ? '' : 'checked' }}>
        <label class="btn btn-outline-primary" for="text_type">
            <i class="fa fa-font me-1"></i> {{ __('messages.text_type') }}
        </label>
        <input type="radio" class="btn-check" name="question_type" id="image_type" value="image"
            {{ $isImage ? 'checked' : '' }}>
        <label class="btn btn-outline-primary" for="image_type">
            <i class="fa fa-image me-1"></i> {{ __('messages.image') }}
        </label>
    </div>
</x-form-field>
