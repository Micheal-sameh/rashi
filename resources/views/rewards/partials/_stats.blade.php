        <!-- Stats Cards (Bento) -->
        <div class="row g-4 mb-5">
            <div class="col-md-3 col-sm-6">
                <div class="rs-stat-card tone-primary">
                    <div class="rs-stat-top">
                        <span class="rs-label-md">{{ __('messages.total_rewards') }}</span>
                        <div class="rs-stat-icon"><i class="fa fa-gift"></i></div>
                    </div>
                    <div class="rs-stat-value">{{ $rewards->total() }}</div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="rs-stat-card tone-success">
                    <div class="rs-stat-top">
                        <span class="rs-label-md">{{ __('messages.active_rewards') }}</span>
                        <div class="rs-stat-icon"><i class="fa fa-check-circle"></i></div>
                    </div>
                    <div class="rs-stat-value">{{ $activeRewardsCount }}</div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="rs-stat-card tone-warning">
                    <div class="rs-stat-top">
                        <span class="rs-label-md">{{ __('messages.total_points_value') }}</span>
                        <div class="rs-stat-icon"><i class="fa fa-star"></i></div>
                    </div>
                    <div class="rs-stat-value">{{ $totalPointsValue }}</div>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="rs-stat-card tone-secondary">
                    <div class="rs-stat-top">
                        <span class="rs-label-md">{{ __('messages.available_quantity') }}</span>
                        <div class="rs-stat-icon"><i class="fa fa-box"></i></div>
                    </div>
                    <div class="rs-stat-value">{{ $totalQuantity }}</div>
                </div>
            </div>
        </div>
