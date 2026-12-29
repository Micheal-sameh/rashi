<?php

namespace App\Exports;

use App\DTOs\UsersFilterDTO;
use App\Exports\Concerns\SanitizesCells;
use App\Models\User;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UsersExport implements FromQuery, WithHeadings, WithMapping, WithStyles
{
    use SanitizesCells;

    protected $filters;

    public function __construct(UsersFilterDTO $filters)
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = User::query()->with(['groups' => function ($q) {
            $q->where('group_id', '!=', 1); // Exclude General group
        }]);

        // Apply filters
        if ($this->filters->name) {
            $query->search($this->filters->name);
        }

        if ($this->filters->group_id) {
            $query->whereIn('users.id',
                \Illuminate\Support\Facades\DB::table('user_groups')
                    ->where('group_id', $this->filters->group_id)
                    ->select('user_id'));
        }

        if ($this->filters->service_id) {
            $query->whereIn('users.id',
                \Illuminate\Support\Facades\DB::table('service_user')
                    ->where('service_id', $this->filters->service_id)
                    ->select('user_id'));
        }

        // Apply sorting
        if (in_array($this->filters->sort_by, User::SORTABLE, true)) {
            $direction = $this->filters->direction === 'desc' ? 'desc' : 'asc';
            $query->orderBy($this->filters->sort_by, $direction);
        } else {
            $query->orderBy('id', 'desc');
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Membership Code',
            'Email',
            'Phone',
            'Score',
            'Points',
            'Groups',
            'Created At',
        ];
    }

    public function map($user): array
    {
        return $this->safeRow([
            $user->id,
            $user->name,
            $user->membership_code,
            $user->email,
            $user->phone,
            $user->score,
            $user->points,
            $user->groups->pluck('name')->join(', '),
            $user->created_at->format('Y-m-d H:i:s'),
        ]);
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
