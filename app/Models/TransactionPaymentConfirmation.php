<?php

namespace App\Models;

use App\Enums\PaymentConfirmationDecision;
use Database\Factories\TransactionPaymentConfirmationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'transaction_id',
    'admin_id',
    'admin_name',
    'decision',
    'reason',
    'payment_proof_disk',
    'payment_proof_path',
])]
class TransactionPaymentConfirmation extends Model
{
    /** @use HasFactory<TransactionPaymentConfirmationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'decision' => PaymentConfirmationDecision::class,
        ];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function paymentProofUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $disk = $this->payment_proof_disk;
            $path = $this->payment_proof_path;

            if (! is_string($disk) || $disk === '' || ! is_string($path) || $path === '') {
                return null;
            }

            if (! is_array(config('filesystems.disks.'.$disk))) {
                return null;
            }

            return Storage::disk($disk)->url($path);
        });
    }

    /**
     * @return BelongsTo<Transaction, $this>
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
