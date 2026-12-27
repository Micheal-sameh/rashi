@extends('layouts.sideBar')

@section('content')
    <div class="container-fluid px-3 px-lg-4 py-4">
        <x-page-header icon="fa-users" :title="__('messages.users')" :subtitle="__('messages.manage_admin_users')">
            <x-slot:actions>
                <a href="{{ route('users.admins') }}" class="btn btn-secondary">
                    <i class="fas fa-user-shield me-2"></i>{{ __('messages.admin_users') }}
                </a>
                <a href="{{ route('users.export', request()->query()) }}" class="btn btn-success">
                    <i class="fa fa-file-excel me-2"></i>{{ __('messages.export_excel') }}
                </a>
            </x-slot>
        </x-page-header>

        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="rs-stat-card tone-primary">
                    <div class="rs-stat-top">
                        <span class="rs-label-md">{{ __('messages.total_users') }}</span>
                        <div class="rs-stat-icon"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="rs-stat-value">{{ number_format($totalUsers) }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="rs-stat-card tone-success">
                    <div class="rs-stat-top">
                        <span class="rs-label-md">{{ __('messages.total_families') }}</span>
                        <div class="rs-stat-icon"><i class="fas fa-home"></i></div>
                    </div>
                    <div class="rs-stat-value">{{ number_format($totalFamilies) }}</div>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="card rounded-4 shadow-soft mb-4">
            <div class="card-body">
                <div class="row g-3">
                    <div class="{{ $services->isNotEmpty() ? 'col-md-4' : 'col-md-6' }}">
                        <label class="rs-label-md">{{ __('messages.filter_by_name') }}</label>
                        <input type="text" id="nameFilter" class="form-control"
                            placeholder="{{ __('messages.filter_by_name') }}" value="{{ request('name') }}">
                    </div>
                    <div class="{{ $services->isNotEmpty() ? 'col-md-4' : 'col-md-6' }}">
                        <label class="rs-label-md">{{ __('messages.groups') }}</label>
                        <select id="groupFilter" class="form-select">
                            <option value="">{{ __('messages.groups') }}</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->id }}" @selected(request('group_id') == $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($services->isNotEmpty())
                        <div class="col-md-4">
                            <label class="rs-label-md">{{ __('messages.services') }}</label>
                            <select id="serviceFilter" class="form-select">
                                <option value="">{{ __('messages.all_services') }}</option>
                                @foreach ($services as $service)
                                    <option value="{{ $service->id }}" @selected(request('service_id') == $service->id)>{{ $service->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- User Table -->
        <div id="userTableWrapper" class="rounded-4 shadow-soft overflow-hidden">
            @include('users.user-table', ['users' => $users])
        </div>
    </div>

    <!-- Popup Modal -->
    <div id="popupModal" class="popup-modal" style="display:none; justify-content:center; align-items:center;">
        <div class="popup-content shadow-lg">
            <span class="popup-close" onclick="closePopup()">&times;</span>
            <img id="popupImage" src="" alt="{{ __('messages.image') }}" />
        </div>
    </div>

    <!-- Popup & Table CSS -->
    <style>
        /* Table hover and styling */
        table.table-hover tbody tr:hover {
            background-color: var(--color-surface-container);
            cursor: pointer;
            transition: background 0.2s;
        }

        .zoomable-image {
            transition: transform 0.2s;
            cursor: pointer;
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .zoomable-image:hover {
            transform: scale(1.05);
        }

        /* Popup modal styling */
        .popup-modal {
            position: fixed;
            z-index: 1050;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background-color: rgba(0, 0, 0, 0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.2s ease-in-out;
        }

        .popup-content {
            background: var(--color-surface-container-lowest);
            padding: 20px;
            border-radius: 12px;
            max-width: 600px;
            width: 90%;
            text-align: center;
            position: relative;
            animation: scaleIn 0.2s ease-in-out;
        }

        .popup-content img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .popup-close {
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 28px;
            font-weight: bold;
            color: inherit;
            cursor: pointer;
            transition: color 0.2s;
        }

        .popup-close:hover {
            color: #ff4d4f;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes scaleIn {
            from {
                transform: scale(0.9);
            }

            to {
                transform: scale(1);
            }
        }

        /* Responsive tweaks */
        @media (max-width: 768px) {
            .popup-content {
                padding: 15px;
            }

            #nameFilter,
            #groupFilter {
                margin-bottom: 10px;
            }
        }
    </style>

    <!-- JS -->
    <script>
        function openPopup(src) {
            document.getElementById('popupImage').src = src;
            document.getElementById('popupModal').style.display = 'flex';
        }

        function closePopup() {
            document.getElementById('popupModal').style.display = 'none';
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') closePopup();
        });

        // Filtering with debounce
        let debounceTimeout;
        let currentSortBy = '{{ request('sort_by', '') }}';
        let currentSortDirection = '{{ request('direction', 'asc') }}';

        document.getElementById('nameFilter').addEventListener('input', function() {
            clearTimeout(debounceTimeout);
            debounceTimeout = setTimeout(applyFilters, 500);
        });

        document.getElementById('groupFilter').addEventListener('change', applyFilters);
        document.getElementById('serviceFilter')?.addEventListener('change', applyFilters);

        function applySort(column) {
            if (currentSortBy === column) {
                currentSortDirection = currentSortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                currentSortBy = column;
                currentSortDirection = 'asc';
            }
            applyFilters();
        }

        function applyFilters() {
            const name = document.getElementById('nameFilter').value.trim();
            const group = document.getElementById('groupFilter').value;
            const query = new URLSearchParams();

            if (name) query.append('name', name);
            if (group) query.append('group_id', group);
            const service = document.getElementById('serviceFilter')?.value;
            if (service) query.append('service_id', service);
            if (currentSortBy) {
                query.append('sort_by', currentSortBy);
                query.append('direction', currentSortDirection);
            }
            query.append('is_filter', 1);

            const wrapper = document.getElementById('userTableWrapper');
            wrapper.style.opacity = '0.5';
            wrapper.setAttribute('aria-busy', 'true');

            fetch(`{{ route('users.index') }}?${query.toString()}`)
                .then(res => {
                    if (!res.ok) throw new Error(res.status);
                    return res.text();
                })
                .then(html => {
                    wrapper.innerHTML = html;
                })
                .catch(err => {
                    console.error(err);
                    alert(@json(__('messages.error_loading_data')));
                })
                .finally(() => {
                    wrapper.style.opacity = '';
                    wrapper.removeAttribute('aria-busy');
                });
        }
    </script>
@endsection
