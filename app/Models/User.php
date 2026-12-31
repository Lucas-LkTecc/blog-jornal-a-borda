<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Roles aceitas pelo sistema (mesma lista validada no UserController).
     */
    public const ROLES = [
        'admin',
        'editor',
        'author',
        'reviewer',
        'social_media',
        'communication',
        'designer',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'bio',
        'avatar',
        'position',
        'department',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'is_active' => 'boolean',
        ];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function isAdmin(): bool
    {
        return strtolower(trim((string) $this->role)) === 'admin';
    }

    public function isEditor(): bool
    {
        $role = strtolower(trim((string) $this->role));
        return in_array($role, ['editor', 'redator']);
    }

    public function isAuthor(): bool
    {
        $role = strtolower(trim((string) $this->role));
        return in_array($role, ['author', 'autor']);
    }

    public function isReviewer(): bool
    {
        return $this->role === 'reviewer';
    }

    /**
     * Vê e edita posts de QUALQUER autor (listagem, estatísticas,
     * filtro de autor, show, edit, update, preview).
     */
    public function canManageAllPosts(): bool
    {
        return $this->isAdmin() || $this->isEditor() || $this->isReviewer();
    }

    /**
     * Exclui posts de outros autores. Revisor NÃO exclui posts alheios.
     * (Para permitir, adicione "|| $this->isReviewer()".)
     */
    public function canDeleteAllPosts(): bool
    {
        return $this->isAdmin() || $this->isEditor();
    }

    public function getAvatarAttribute(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        // Converte URLs antigas (ex: http://localhost/storage/...) para caminho relativo
        if (preg_match('#^https?://[^/]+(/storage/.+)$#i', $value, $matches)) {
            return $matches[1];
        }

        return $value;
    }
}