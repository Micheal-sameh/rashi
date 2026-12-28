    <div class="container-fluid px-3 px-lg-4 py-4">
        <!-- Header Section -->
        <x-page-header icon="fa-video" :title="$title" :subtitle="$subtitle">
            <x-slot:actions>
                <x-back-button :href="route('info-videos.index')" />
            </x-slot>
        </x-page-header>

        <x-card plain>
            <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
                @csrf
                @if (isset($infoVideo))
                    @method('PUT')
                @endif

                <div class="row mb-4">
                    <x-form-field col="col-md-6" label-class="form-label rs-label-md" error="name">
                        <x-slot:label>
                            {{ __('messages.name') }} <span class="text-danger">*</span>
                        </x-slot>

                        <input type="text"
                               name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $infoVideo->name ?? '') }}"
                               placeholder="{{ __('messages.enter_name') }}"
                               required>
                    </x-form-field>

                    <x-form-field col="col-md-6" label-class="form-label rs-label-md" error="appear">
                        <x-slot:label>
                            {{ __('messages.status') }} <span class="text-danger">*</span>
                        </x-slot>

                        <x-select name="appear" :class="$errors->has('appear') ? 'is-invalid' : ''" required>
                            @foreach($appearanceStatuses as $status)
                                <option value="{{ $status['value'] }}" {{ old('appear', $infoVideo->appear ?? 1) == $status['value'] ? 'selected' : '' }}>
                                    {{ $status['name'] }}
                                </option>
                            @endforeach
                        </x-select>
                    </x-form-field>
                </div>

                <x-form-field col="mb-4" label-class="form-label rs-label-md" error="link">
                    <x-slot:label>
                        {{ __('messages.link') }} <span class="text-danger">*</span>
                    </x-slot>

                    <textarea name="link"
                              rows="3"
                              class="form-control @error('link') is-invalid @enderror"
                              placeholder="{{ __('messages.enter_video_link') }}"
                              required>{{ old('link', $infoVideo->link ?? '') }}</textarea>
                </x-form-field>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save me-1"></i> {{ $submitLabel }}
                    </button>
                </div>
            </form>
        </x-card>
    </div>
