        <!-- Stats Cards (Bento) -->
        <div class="row g-4 mb-5">
            <div class="col-md-3 col-sm-6">
                <x-stat-card icon="fa fa-gift" :label="__('messages.total_rewards')">{{ $rewards->total() }}</x-stat-card>
            </div>

            <div class="col-md-3 col-sm-6">
                <x-stat-card icon="fa fa-check-circle" tone="success" :label="__('messages.active_rewards')">{{ $activeRewardsCount }}</x-stat-card>
            </div>

            <div class="col-md-3 col-sm-6">
                <x-stat-card icon="fa fa-star" tone="warning" :label="__('messages.total_points_value')">{{ $totalPointsValue }}</x-stat-card>
            </div>

            <div class="col-md-3 col-sm-6">
                <x-stat-card icon="fa fa-box" tone="secondary" :label="__('messages.available_quantity')">{{ $totalQuantity }}</x-stat-card>
            </div>
        </div>
