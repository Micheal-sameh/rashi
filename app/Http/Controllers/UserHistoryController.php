<?php

namespace App\Http\Controllers;

use App\Services\UserHistoryService;
use Illuminate\Http\Request;

class UserHistoryController extends Controller
{
    public function __construct(protected UserHistoryService $userHistoryService) {}

    public function index(Request $request)
    {
        $search = $request->search;

        return view('user-history.index', [
            ...$this->userHistoryService->search($search),
            'search' => $search,
        ]);
    }
}
