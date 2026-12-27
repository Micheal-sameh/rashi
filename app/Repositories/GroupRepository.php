<?php

namespace App\Repositories;

use App\Models\Group;

class GroupRepository extends BaseRepository
{
    public function __construct(Group $model)
    {
        $this->model = $model;
    }

    public int $perPage = 20;

    public function index()
    {
        $query = $this->model->query();

        return $this->execute($query);
    }

    public function store($name, $abbreviation, $users)
    {
        $group = $this->model->create([
            'name' => $name,
            'abbreviation' => $abbreviation,
        ]);

        if (! empty($users)) {
            $group->users()->sync($users);
        }

        return $group;
    }

    public function update($id, $name, $abbreviation)
    {
        $group = $this->findById($id);
        $group->update([
            'name' => $name,
            'abbreviation' => $abbreviation,
        ]);

        return $group;
    }

    public function updateUsers($id, $users)
    {
        $group = $this->findById($id);
        $group->users()->sync($users);

        return $group;
    }

    public function show($id)
    {
        $group = $this->findById($id);
        $group->load('users');

        return $group;
    }

    public function dropdown()
    {
        return $this->model->all();
    }

    public function getTotalCount()
    {
        return $this->model->count();
    }

    public function all()
    {
        return $this->model->orderBy('name')->get();
    }
}
