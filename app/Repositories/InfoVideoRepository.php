<?php

namespace App\Repositories;

use App\Models\InfoVideo;
use Illuminate\Database\Eloquent\Collection;

class InfoVideoRepository extends BaseRepository
{
    public function __construct(InfoVideo $model)
    {
        $this->model = $model;
    }

    protected function model(): string
    {
        return InfoVideo::class;
    }

    public function visible(): Collection
    {
        return $this->model->where('appear', 1)->orderBy('rank', 'asc')->get();
    }

    public function index(): Collection
    {
        return $this->model->orderBy('rank', 'asc')->get();
    }

    public function store(array $data): InfoVideo
    {
        return $this->model->create($data);
    }

    public function update($id, array $data): InfoVideo
    {
        $infoVideo = $this->model->findOrFail($id);
        $infoVideo->update($data);

        return $infoVideo;
    }

    public function delete($id): void
    {
        $this->model->findOrFail($id)->delete();
    }

    public function updateRanks(array $ranks): void
    {
        foreach ($ranks as $id => $rank) {
            $this->model->where('id', $id)->update(['rank' => $rank]);
        }
    }
}
