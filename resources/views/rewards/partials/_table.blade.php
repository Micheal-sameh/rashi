            <div class="d-none d-lg-block">
                <div class="card rounded-4 shadow-soft">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-semibold">{{ __('messages.rewards_list') }}</h5>
                            <div class="d-flex gap-2">
                                <input type="text" id="searchInput" class="form-control"
                                    placeholder="{{ __('messages.search_rewards') }}" style="width: 250px;">
                                <button class="btn btn-secondary px-3">
                                    <i class="fa fa-filter me-1"></i>
                                    {{ __('messages.filter') }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4 py-3 fw-semibold text-muted">{{ __('messages.reward') }}</th>
                                        <th class="py-3 fw-semibold text-muted">{{ __('messages.quantity') }}</th>
                                        <th class="py-3 fw-semibold text-muted">{{ __('messages.points') }}</th>
                                        <th class="py-3 fw-semibold text-muted">{{ __('messages.group') }}</th>
                                        <th class="py-3 fw-semibold text-muted">{{ __('messages.status') }}</th>
                                        <th class="pe-4 py-3 fw-semibold text-muted text-end">{{ __('messages.actions') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rewards as $reward)
                                        <tr class="border-bottom border-light" id="reward-row-{{ $reward->id }}">
                                            <td class="ps-4 py-3">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="position-relative">
                                                        @include('rewards._image', ['reward' => $reward, 'size' => 60])
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-semibold mb-1">{{ $reward->name }}</h6>
                                                        <small class="text-muted">#{{ $reward->id }}</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span id="quantity-{{ $reward->id }}"
                                                        class="fw-bold fs-5">{{ $reward->quantity }}</span>
                                                    @if ($reward->status == \App\Enums\RewardStatus::ACTIVE || $reward->status == \App\Enums\RewardStatus::CANCELLED)
                                                        <button class="btn btn-sm btn-outline-primary rounded-circle p-1"
                                                            onclick="addQuantity({{ $reward->id }})"
                                                            data-bs-toggle="tooltip"
                                                            title="{{ __('messages.add_quantity') }}">
                                                            <i class="fa fa-plus fa-xs"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-3">
                                                <span
                                                    class="badge bg-warning-subtle text-warning px-3 py-2">
                                                    <i class="fa fa-star me-1"></i>
                                                    {{ $reward->points }}
                                                </span>
                                            </td>
                                            <td class="py-3">
                                                @if ($reward->group)
                                                    <span class="badge bg-secondary-subtle text-secondary px-3 py-2">
                                                        <i class="fa fa-users me-1"></i>
                                                        {{ $reward->group->name }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="py-3">
                                                @include('rewards._status_badge', ['reward' => $reward, 'badgeId' => 'status-badge-' . $reward->id])
                                            </td>
                                            <td class="pe-4 py-3 text-end">
                                                @php
                                                    $isActive = $reward->status == \App\Enums\RewardStatus::ACTIVE;
                                                    $canAdd = $isActive || $reward->status == \App\Enums\RewardStatus::CANCELLED;
                                                    $canActivate = $reward->status == \App\Enums\RewardStatus::INACTIVE;
                                                @endphp
                                                <div class="d-flex justify-content-end gap-2">
                                                    @foreach ([
                                                        ['show' => $canAdd, 'class' => 'primary', 'icon' => 'plus', 'fn' => 'addQuantity', 'label' => 'add'],
                                                        ['show' => $isActive, 'class' => 'danger', 'icon' => 'times', 'fn' => 'cancelReward', 'label' => 'cancel'],
                                                        ['show' => $canActivate, 'class' => 'success', 'icon' => 'check', 'fn' => 'activateReward', 'label' => 'activate'],
                                                    ] as $action)
                                                        @if ($action['show'])
                                                            <button
                                                                class="btn btn-sm btn-outline-{{ $action['class'] }} rounded-pill px-3 d-flex align-items-center gap-1"
                                                                onclick="{{ $action['fn'] }}({{ $reward->id }})">
                                                                <i class="fa fa-{{ $action['icon'] }}"></i>
                                                                <span>{{ __('messages.' . $action['label']) }}</span>
                                                            </button>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
