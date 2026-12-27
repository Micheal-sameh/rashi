<?php

namespace App\Http\Controllers;

use App\Enums\ServiceRole;
use App\Models\Service;

/** Read only: the SSO decides which services exist and who is in them. */
class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::query()
            ->withCount([
                'users as servants_count' => fn ($q) => $q->where('service_user.role', ServiceRole::Servant->value),
                'users as students_count' => fn ($q) => $q->where('service_user.role', ServiceRole::Student->value),
            ])
            ->orderBy('name')
            ->paginate(20);

        return view('services.index', compact('services'));
    }

    public function show($id)
    {
        $service = Service::findOrFail($id);
        $members = $service->users()->orderBy('service_user.role')->orderBy('users.name')->paginate(20);

        return view('services.show', compact('service', 'members'));
    }
}
