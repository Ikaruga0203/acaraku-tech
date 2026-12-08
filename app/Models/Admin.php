<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Tabel admin (DPPL 3.1.1): akun admin/penyelenggara event. */
class Admin extends Authenticatable
{
    protected $table = 'admin';
    protected $primaryKey = 'id_admin';

    public const UPDATED_AT = null;   // tabel hanya punya created_at

    protected $fillable = ['nama_lengkap', 'username', 'email', 'password_hash'];
    protected $hidden = ['password_hash'];
    protected $rememberTokenName = '';   // fitur "ingat saya" tidak dipakai

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function event(): HasMany
    {
        return $this->hasMany(Event::class, 'id_admin', 'id_admin');
    }
}
