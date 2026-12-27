            <div class="d-lg-none">
                <div class="row g-3">
                    @foreach ($rewards as $reward)
                        <div class="col-12" id="reward-card-{{ $reward->id }}">
                            <div class="card rounded-4 shadow-soft">
                                <div class="card-body p-0">
                                    <div class="d-flex align-items-start p-4">
                                        <div class="position-relative me-3">
                                            @include('rewards._image', ['reward' => $reward, 'size' => 80])
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div>
                                                    <h6 class="fw-bold mb-1">{{ $reward->name }}</h6>
                                                    <small class="text-muted">#{{ $reward->id }}</small></br>
                                                    @if ($reward->group)
                                                        <small class="text-muted d-block">{{ __('messages.group_label') }} {{ $reward->group->name }}</small>
                                                    @endif
                                                    @if ($reward->service)
                                                        <small class="text-muted d-block">{{ __('messages.service') }}: {{ $reward->service->name }}</small>
                                                    @endif
                                                </div>
                                                @include('rewards._status_badge', ['reward' => $reward, 'badgeId' => 'status-badge-mobile-' . $reward->id])
                                            </div>

                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <div class="bg-light rounded-3 p-2 text-center">
                                                        <small
                                                            class="text-muted d-block">{{ __('messages.quantity') }}</small>
                                                        <span id="quantity-mobile-{{ $reward->id }}"
                                                            class="fw-bold fs-5">{{ $reward->quantity }}</span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="bg-light rounded-3 p-2 text-center">
                                                        <small
                                                            class="text-muted d-block">{{ __('messages.points') }}</small>
                                                        <span class="fw-bold fs-5 text-warning">
                                                            <i class="fa fa-star fa-xs"></i>
                                                            {{ $reward->points + 0 }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            @include('rewards._card_actions', ['reward' => $reward])
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
