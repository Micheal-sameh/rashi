<?php

namespace App\Services;

use App\Repositories\InfoVideoRepository;

class InfoVideoService
{
    public function __construct(protected InfoVideoRepository $infoVideoRepository) {}

    public function visible()
    {
        return $this->infoVideoRepository->visible();
    }

    public function index()
    {
        return $this->infoVideoRepository->index();
    }

    public function show($id)
    {
        return $this->infoVideoRepository->findOrFail($id);
    }

    public function store(array $data)
    {
        return $this->infoVideoRepository->store($this->fields($data));
    }

    public function update($id, array $data)
    {
        return $this->infoVideoRepository->update($id, $this->fields($data));
    }

    public function delete($id): void
    {
        $this->infoVideoRepository->delete($id);
    }

    public function updateRanks(array $ranks): void
    {
        $this->infoVideoRepository->updateRanks($ranks);
    }

    protected function fields(array $data): array
    {
        return [
            'name' => $data['name'],
            'link' => $data['link'],
            'appear' => $data['appear'],
        ];
    }
}
