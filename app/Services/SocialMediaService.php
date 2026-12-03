<?php

namespace App\Services;

use App\Repositories\SocialMediaRepository;

class SocialMediaService
{
    public function __construct(protected SocialMediaRepository $socialMediaRepository) {}

    public function index()
    {
        return $this->socialMediaRepository->index();
    }

    public function show($id)
    {
        return $this->socialMediaRepository->findOrFail($id);
    }

    public function updateLink($id, $link)
    {
        return $this->socialMediaRepository->updateLink($id, $link);
    }
}
