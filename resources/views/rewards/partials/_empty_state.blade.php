    <!-- Empty State -->
    <div class="text-center py-8">
        <div class="mb-4">
            <i class="fa fa-gift fa-4x text-muted opacity-25 mb-3"></i>
        </div>
        <h3 class="text-muted mb-3">{{ __('messages.no_rewards_found') }}</h3>
        <p class="text-muted mb-4">{{ __('messages.start_creating_rewards_to_get_started') }}</p>
        <a href="{{ route('rewards.create') }}" class="btn btn-primary btn-lg px-5">
            {{ __('messages.create_first_reward') }}
        </a>
    </div>
