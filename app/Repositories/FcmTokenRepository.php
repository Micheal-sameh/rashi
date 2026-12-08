<?php

namespace App\Repositories;

use App\Models\FcmToken;

class FcmTokenRepository extends BaseRepository
{
    protected function model(): string
    {
        return FcmToken::class;
    }

    public function __construct(FcmToken $model)
    {
        parent::__construct($model);
    }

    public function store($data)
    {
        return $this->model->create($data);
    }

    public function updateOrCreate($data)
    {
        $this->model->where('token', $data['token'])
            ->where('user_id', '!=', $data['user_id'])
            ->delete();

        // imei is optional for clients but NOT NULL in the table: without one,
        // key the row on the FCM token itself instead of the device.
        $imei = $data['imei'] ?? null;
        $keys = $imei !== null
            ? ['user_id' => $data['user_id'], 'imei' => $imei]
            : ['user_id' => $data['user_id'], 'token' => $data['token']];

        return $this->model->updateOrCreate($keys, array_merge($data, ['imei' => $imei ?? '']));
    }

    public function getTokensByUserId($userId)
    {
        return $this->model->where('user_id', $userId)->pluck('token')->unique()->values()->toArray();
    }

    public function deleteByToken($token)
    {
        return $this->model->where('token', $token)->where('user_id', auth()->id())->delete();
    }

    public function deleteByUserId($userId)
    {
        return $this->model->where('user_id', $userId)->delete();
    }
}
