<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\Concerns\HasAccountRole;

class GuestAccount extends Authenticatable
{
    use HasAccountRole, HasFactory, Notifiable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'guest_account';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */

    protected $fillable = [
        'profile',
        'role_id',
        'name',
        'user_code',
        'email',
        'phone',
        'birthday',
        'password',
        'type',
        'status',
        'account_status',
        'awaiting_email_confirmation',
        'google_id',
        'gender',
        'age',
        'deleted_time',
        'delete_by',
        'permanent_delete',
        'action',
    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'awaiting_email_confirmation' => 'boolean',
    ];

    public function imradfiles()
    {
        return $this->morphMany(MyLibrary::class, 'user', 'user_type', 'user_code');
    }
}
