<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'abbreviation',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_groups')->withTimestamps(); // Pivot table 'user_groups'
    }

    /**
     * Get admin users in this group
     */
    public function admins()
    {
        return $this->users()->role('admin');
    }

    public function rewards()
    {
        return $this->hasMany(Reward::class);
    }

    public function competitions()
    {
        return $this->belongsToMany(Competition::class, 'competition_groups')->withTimestamps();
    }
}
