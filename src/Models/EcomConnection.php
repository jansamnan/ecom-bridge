<?php

namespace Selomic\EcomBridge\Models;

use Illuminate\Database\Eloquent\Model;

class EcomConnection extends Model
{
    protected $table = 'ecom_connections';

    protected $fillable = [
        'user_id',
        'source',
        'external_shop_id',
        'name',
        'domain',
        'access_token',
        'refresh_token',
        'token_type',
        'token_expires_at',
        'scopes',
        'meta',
        'status',
        'connected_at',
        'revoked_at',
    ];

    protected $casts = [
        'access_token'      => 'encrypted',
        'refresh_token'     => 'encrypted',
        'scopes'            => 'array',
        'meta'              => 'array',
        'token_expires_at'  => 'datetime',
        'connected_at'      => 'datetime',
        'revoked_at'        => 'datetime',
    ];
}
