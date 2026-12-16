<?php

namespace App\Models;

use CodeIgniter\Model;

class ReceiptModel extends Model
{
    protected $table         = 'receipts';
    protected $primaryKey    = 'id';
    protected $useTimestamps = true;
    protected $returnType    = 'object';

    protected $allowedFields = [
        'year', 'number', 'receipt_date', 'client_name', 'total',
        'voided_at', 'void_reason', 'user_id',
    ];

    /** Quien firma y recibe el dinero. */
    public const ISSUER = 'Carlos Ernesto Estrada';

    /** Número de recibo legible: 0007-2026 (el número reinicia cada año). */
    public static function code($receipt): string
    {
        return str_pad((string) $receipt->number, 4, '0', STR_PAD_LEFT) . '-' . $receipt->year;
    }

    /** Fecha larga en español: martes, 15 de diciembre de 2026. */
    public static function longDate(string $date): string
    {
        $dias  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $t     = strtotime($date);

        return $dias[(int) date('w', $t)] . ', ' . (int) date('j', $t) . ' de ' . $meses[(int) date('n', $t)] . ' de ' . date('Y', $t);
    }
}
