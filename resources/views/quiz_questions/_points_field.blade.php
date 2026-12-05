<div class="mb-4">
    <label for="points" class="form-label">
        <i class="fa fa-star text-warning me-1"></i> {{ __('messages.points') }}
    </label>
    <input type="number" name="points" id="points" class="form-control" value="{{ $value }}" min="1" required>
</div>
