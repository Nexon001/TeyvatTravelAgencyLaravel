<?php

namespace App\Models;

use App\Models\Concerns\MapsLegacyAttributes;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'subject', 'body', 'message', 'sent_at'])]
class InquiryReply extends Model
{
    use MapsLegacyAttributes;

    protected array $legacyColumns = ['body' => 'message'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    /** The admin who sent the reply. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
