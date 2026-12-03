<?php

namespace App\Repositories;

use App\Models\SocialMedia;
use Illuminate\Database\Eloquent\Collection;

class SocialMediaRepository extends BaseRepository
{
    public function __construct(SocialMedia $model)
    {
        $this->model = $model;
    }

    protected function model(): string
    {
        return SocialMedia::class;
    }

    public function index(): Collection
    {
        return $this->model->all();
    }

    public function updateLink($id, $link): SocialMedia
    {
        $socialMedia = $this->model->findOrFail($id);
        $socialMedia->update(['link' => $link]);

        return $socialMedia;
    }
}
