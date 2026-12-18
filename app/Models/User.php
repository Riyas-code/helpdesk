<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public const ROLES = ['admin', 'agent', 'viewer'];

    public function canWorkTickets(): bool
    {
        return in_array($this->role, ['admin', 'agent'], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function createdTickets()  
    { 
        return $this->hasMany(Ticket::class, 'created_by'); 
    }

    public function assignedTickets() 
    { 
        return $this->hasMany(Ticket::class, 'assigned_to'); 
    }

    public function comments()        
    { 
        return $this->hasMany(Comment::class); 
    }
}
