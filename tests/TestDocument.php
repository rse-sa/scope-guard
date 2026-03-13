<?php

namespace RSE\ScopeGuard\Tests;

use Illuminate\Database\Eloquent\Model;
use RSE\ScopeGuard\Models\Traits\HasScopedAccess;

class TestDocument extends Model
{
    use HasScopedAccess;

    protected $table = 'test_documents';

    protected $fillable = ['id', 'title', 'folder_id', 'project_id', 'status'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = 'doc-'.strtolower((string) \Illuminate\Support\Str::ulid());
            }
        });
    }
}
