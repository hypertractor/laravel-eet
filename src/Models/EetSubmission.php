<?php

declare(strict_types=1);

namespace Pomocnik\Eet\Models;

use Illuminate\Database\Eloquent\Model;
use Pomocnik\Eet\Exceptions\EetException;

class EetSubmission extends Model
{
    protected $fillable = [
        'receipt_id',
        'uuid_zpravy',
        'pok_code',
        'fik_code',
        'bkp_code',
        'pkp_code',
        'eet_status',
        'error_code',
        'error_message',
        'endpoint_url',
        'test_mode',
        'request_xml',
        'response_xml',
        'submitted_at',
    ];

    protected $casts = [
        'test_mode' => 'boolean',
        'submitted_at' => 'datetime',
    ];

    public function getConnectionName()
    {
        return config('eet.db_connection', 'tenant');
    }

    public function receipt()
    {
        $receiptModel = (string) config('eet.models.receipt', '');

        if ($receiptModel === '') {
            throw new EetException(
                'Receipt model not configured. Set EET_RECEIPT_MODEL in your .env file.'
            );
        }

        return $this->belongsTo($receiptModel, 'receipt_id');
    }
}
