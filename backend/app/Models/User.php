<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    public const ROLE_CLIENT = 'client';

    public const ROLE_INSTRUCTOR = 'formateur';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SUPER_ADMIN = 'super_admin';

    /**
     * @var array<string, string>
     */
    public const ADMIN_SECTIONS = [
        'dashboard' => 'T B Admin',
        'instructor_dashboard' => 'T B Formateur',
        'users' => 'Utilisateurs (Clients)',
        'admins' => 'Administrateurs & Formateurs',
        'categories' => 'Catégories',
        'services' => 'Services',
        'modules' => 'Modules',
        'formations' => 'Formations',
        'courses' => 'Cours & Ressources',
        'video_sessions' => 'Visioconférences',
        'quizzes' => 'Quiz & Certificats',
        'service_requests' => 'Demandes de services',
        'formation_enrollments' => 'Inscriptions aux formations',
        'payments' => 'Paiements',
        'accounting' => 'Comptabilité',
        'banners' => 'Bannières & Promos',
        'announcements' => 'Actualités & Notifs',
        'blog' => 'Blog',
        'faq' => 'FAQ',
        'exports' => 'Export des données',
        'configuration' => 'Configuration',
    ];

    /**
     * Default sections granted when creating a Formateur if none are checked.
     *
     * @var list<string>
     */
    public const INSTRUCTOR_DEFAULT_SECTIONS = [
        'instructor_dashboard',
        'courses',
        'video_sessions',
        'quizzes',
    ];

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /**
     * @return HasMany<FormationEnrollment, $this>
     */
    public function formationEnrollments(): HasMany
    {
        return $this->hasMany(FormationEnrollment::class);
    }

    /**
     * @return HasMany<FormationPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(FormationPayment::class);
    }

    /**
     * Modules assigned to this instructor (role = formateur).
     *
     * @return BelongsToMany<Module, $this>
     */
    public function assignedModules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'module_instructor')->withTimestamps();
    }

    /**
     * @return list<int>
     */
    public function assignedModuleIds(): array
    {
        return $this->assignedModules()->pluck('modules.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Legacy direct formation assignments (kept for backward compatibility).
     *
     * @return BelongsToMany<Formation, $this>
     */
    public function assignedFormations(): BelongsToMany
    {
        return $this->belongsToMany(Formation::class, 'formation_instructor')->withTimestamps();
    }

    /**
     * All formation IDs accessible to this instructor via their assigned modules.
     *
     * @return list<int>
     */
    public function assignedFormationIds(): array
    {
        $moduleIds = $this->assignedModuleIds();
        if ($moduleIds === []) {
            return [];
        }

        return Formation::query()
            ->whereIn('module_id', $moduleIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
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
            'is_active' => 'boolean',
            'admin_permissions' => 'array',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_recovery_codes' => 'array',
            'terms_accepted_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null
            && is_string($this->two_factor_secret)
            && $this->two_factor_secret !== '';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN, self::ROLE_INSTRUCTOR], true)
            && $this->is_active;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN && $this->is_active;
    }

    public function isInstructor(): bool
    {
        return $this->role === self::ROLE_INSTRUCTOR && $this->is_active;
    }

    public function canAccessAdminSection(string $section): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($section === 'audit') {
            return false;
        }

        if ($section === 'instructor_dashboard' && $this->isInstructor()) {
            return true;
        }

        if (is_array($this->admin_permissions) && $this->admin_permissions !== []) {
            return in_array($section, $this->admin_permissions, true);
        }

        // Refus par défaut pour tout compte hors super_admin sans permissions explicites.
        return false;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN => 'Administrateur',
            self::ROLE_INSTRUCTOR => 'Formateur',
            default => 'Client',
        };
    }
}
