<?php

namespace RSE\ScopeGuard\Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RSE\ScopeGuard\Models\Traits\HasScopedPermissions;

class TestUser extends Model implements Authenticatable
{
    use HasScopedPermissions;

    protected $table = 'test_users';

    protected $fillable = ['id', 'name', 'email'];

    public $incrementing = false;

    protected $keyType = 'string';

    public function getScopedPermissionScope(): string
    {
        return 'default';
    }

    // Implement Authenticatable interface
    public function getAuthIdentifierName()
    {
        return 'id';
    }

    public function getAuthIdentifier()
    {
        return $this->getKey();
    }

    public function getAuthPasswordName()
    {
        return 'password';
    }

    public function getAuthPassword()
    {
        return $this->password;
    }

    public function getRememberTokenName()
    {
        return 'remember_token';
    }

    public function getRememberToken()
    {
        return $this->remember_token;
    }

    public function setRememberToken($value)
    {
        $this->remember_token = $value;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = 'user-'.strtolower((string) \Illuminate\Support\Str::ulid());
            }
        });
    }
}
