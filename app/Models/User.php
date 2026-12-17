<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasRoles;
    use HasSenhaunica;

    protected $guard_name = 'senhaunica';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const NIVEIS = [
        1 => 'Registrado', 2 => 'Autorizado', 3 => 'Pesquisador', 4 => 'Moderador', 5 => 'Administrador',
    ];

    /** Nível de acesso do manual (4.1). Quem está em SENHAUNICA_ADMINS é sempre administrador. */
    public function nivel(): int
    {
        return $this->env === 'admin' ? 5 : max(1, (int) $this->nivel);
    }

    public function nomeNivel(): string
    {
        return self::NIVEIS[$this->nivel()];
    }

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
}
