{{-- Search-by-name-or-membership-code form. Expects $action (form URL) and optional $search. --}}
<form method="GET" action="{{ $action }}" class="row g-3">
    <div class="col-md-8">
        <label for="search" class="rs-label-md form-label">{{ __('messages.search') }}</label>
        <input type="text" name="search" id="search" class="form-control"
            placeholder="{{ __('messages.search_by_name_or_code') }}"
            value="{{ $search ?? '' }}" required>
    </div>

    <div class="col-md-4 d-flex align-items-end">
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-search me-1"></i>{{ __('messages.search') }}
        </button>
    </div>
</form>
