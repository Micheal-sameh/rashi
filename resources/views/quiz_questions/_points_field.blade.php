<x-form-field col="mb-4" for="points">
    <x-slot:label>
        <i class="fa fa-star text-warning me-1"></i> {{ __('messages.points') }}
    </x-slot>

    <input type="number" name="points" id="points" class="form-control" value="{{ $value }}" min="1" required>
</x-form-field>
