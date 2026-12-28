    <!-- Empty State -->
    <x-empty-state icon="fa-gift" :title="__('messages.no_rewards_found')" class="py-5">
                    {{ __('messages.start_creating_rewards_to_get_started') }}
                    <x-slot:action>
                        <a href="{{ route('rewards.create') }}" class="btn btn-primary">{{ __('messages.create_first_reward') }}</a>
                    </x-slot>
                </x-empty-state>
