<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type',
    'category',
    'label',
    'amount',
    'payment_method',
    'entry_date',
    'reference',
    'formation_payment_id',
    'formation_enrollment_id',
    'service_request_id',
    'notes',
    'created_by',
])]
class AccountingEntry extends Model
{
    public const TYPE_INCOME = 'entree';

    public const TYPE_EXPENSE = 'sortie';

    public const TYPE_REFUND = 'remboursement';

    /**
     * @var array<string, string>
     */
    public const TYPE_LABELS = [
        self::TYPE_INCOME => 'Entrée manuelle',
        self::TYPE_EXPENSE => 'Dépense / Sortie',
        self::TYPE_REFUND => 'Remboursement client',
    ];

    /**
     * @var array<string, string>
     */
    public const CATEGORIES = [
        'depense_hebergement' => 'Hébergement, domaine & serveurs',
        'depense_marketing' => 'Publicité & marketing (Meta, TikTok...)',
        'depense_formateur' => 'Rémunération formateurs & prestataires',
        'depense_equipement' => 'Matériel, fournitures & bureau',
        'depense_telecom' => 'Internet, téléphone & logiciels',
        'depense_frais' => 'Frais bancaires / Mobile Money / Chariow',
        'depense_autre' => 'Autre dépense / sortie',
        'remboursement_trop_percu' => 'Remboursement de trop-perçu',
        'remboursement_annulation' => 'Remboursement suite à annulation',
        'entree_prestation' => 'Recette directe hors application',
        'entree_partenariat' => 'Partenariat, subvention ou apport',
        'entree_autre' => 'Autre entrée',
    ];

    /**
     * @var list<string>
     */
    public const PAYMENT_METHODS = [
        'Wave',
        'Chariow',
        'Espèces',
        'Orange Money',
        'MTN MoMo',
        'Virement bancaire',
        'Autre',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<FormationPayment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(FormationPayment::class, 'formation_payment_id');
    }

    /**
     * @return BelongsTo<FormationEnrollment, $this>
     */
    public function formationEnrollment(): BelongsTo
    {
        return $this->belongsTo(FormationEnrollment::class, 'formation_enrollment_id');
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'entry_date' => 'date',
        ];
    }
}
