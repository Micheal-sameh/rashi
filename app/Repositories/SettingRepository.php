<?php

namespace App\Repositories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SettingRepository extends BaseRepository
{
    public function __construct(Setting $model)
    {
        $this->model = $model;
    }

    protected function model(): string
    {
        return Setting::class;
    }

    public bool $pagination = true;

    public int $perPage = 10;

    protected function execute(Builder $query): Collection|LengthAwarePaginator
    {
        return $this->pagination ? $query->paginate($this->perPage) : $query->get();
    }

    public function index()
    {
        $query = $this->model->query()->where('type', '!=', 'text');

        return $this->execute($query);
    }

    public function update($settings, $files)
    {
        $models = $this->model->newQuery()
            ->with('media')
            ->whereIn('id', array_keys($settings))
            ->get()
            ->keyBy('id');

        foreach ($settings as $key => $setting) {
            $mainSetting = $models->get($key);
            abort_if($mainSetting === null, 404);

            if ($mainSetting->type == 'file' && $files) {
                $mainSetting->getMedia('app_logo')->each->delete();
                $mainSetting->addMedia($files[$key]['value'])
                    ->toMediaCollection('app_logo');
            } else {
                // save() only hits the database when the value actually changed
                $mainSetting->fill(['value' => $setting['value'] ?? null])->save();
            }
        }
    }

    public function getLogo()
    {
        $setting = $this->model->where('name', 'logo')->first();

        return $setting?->getFirstMediaUrl('app_logo') ?? asset('default-logo.png');
    }

    public function getSettingByName($name)
    {
        return $this->model->where('name', $name)->first();
    }
}
