<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, Loggable;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array
    {
        return ['password' => 'hashed', 'permissions' => 'array', 'is_active' => 'boolean'];
    }

    public function hasPerm(string $perm): bool
    {
        if ($this->role === 'admin') return true;
        $list = $this->permissions ?: (config('csc.roles')[$this->role] ?? []);
        return in_array('*', $list) || in_array($perm, $list);
    }
    public function transactions() { return $this->hasMany(Transaction::class); }
}
