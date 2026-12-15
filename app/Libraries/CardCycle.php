<?php

namespace App\Libraries;

/**
 * Fechas de una tarjeta de crédito: día de corte, día de pago y calendario de cuotas.
 * Si el día no existe en el mes (p. ej. 31 en febrero) se usa el último día del mes.
 */
class CardCycle
{
    public static function dateOf(int $day, int $year, int $month): string
    {
        $dim = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
        return sprintf('%04d-%02d-%02d', $year, $month, min(max($day, 1), $dim));
    }

    /** Último corte ocurrido en $date o antes. */
    public static function lastCut(int $cutDay, string $date): string
    {
        [$y, $m] = array_map('intval', explode('-', $date));
        $cut = self::dateOf($cutDay, $y, $m);
        if ($cut <= $date) {
            return $cut;
        }
        return self::shift($cutDay, $cut, -1);
    }

    /** Primer corte en $date o después (el ciclo que incluye una compra hecha ese día). */
    public static function firstCutOnOrAfter(int $cutDay, string $date): string
    {
        [$y, $m] = array_map('intval', explode('-', $date));
        $cut = self::dateOf($cutDay, $y, $m);
        return $cut >= $date ? $cut : self::shift($cutDay, $cut, 1);
    }

    /** El corte $n meses después (o antes, si es negativo) de otro corte. */
    public static function shift(int $cutDay, string $cut, int $n): string
    {
        [$y, $m] = array_map('intval', explode('-', $cut));
        $t = mktime(0, 0, 0, $m + $n, 1, $y);
        return self::dateOf($cutDay, (int) date('Y', $t), (int) date('n', $t));
    }

    /** Fecha límite de pago del estado de cuenta que cierra en $cut. */
    public static function dueDate(int $cutDay, int $payDay, string $cut): string
    {
        [$y, $m] = array_map('intval', explode('-', $cut));
        if ($payDay > $cutDay) {
            return self::dateOf($payDay, $y, $m);
        }
        $t = mktime(0, 0, 0, $m + 1, 1, $y);
        return self::dateOf($payDay, (int) date('Y', $t), (int) date('n', $t));
    }

    /** El día siguiente a una fecha (Y-m-d). */
    public static function nextDay(string $date): string
    {
        return date('Y-m-d', strtotime($date . ' +1 day'));
    }

    /**
     * Calendario de cuotas de una compra: [[n, cut, applied, amount], ...] solo de las cuotas aún no pagadas antes.
     *
     * La primera cuota se aplica DESPUÉS del siguiente corte: si el corte cae el 27, la cuota entra a la
     * medianoche del 27 al 28 (applied = día 28) y por eso se carga (no se paga sola) en el estado de cuenta del corte
     * siguiente (cut = el del mes que sigue). Cada cuota posterior corre un mes.
     *
     * $amounts (opcional): montos a criterio de las cuotas pendientes, en orden. Sin ellos, cuotas
     * iguales y la última absorbe el redondeo.
     */
    public static function schedule(int $cutDay, string $purchaseDate, float $total, int $installments, int $paidBefore = 0, ?array $amounts = null): array
    {
        $base = self::firstCutOnOrAfter($cutDay, $purchaseDate);
        $each = round($total / $installments, 2);
        $out  = [];
        for ($k = $paidBefore + 1; $k <= $installments; $k++) {
            $i = $k - $paidBefore - 1;
            if ($amounts !== null && isset($amounts[$i])) {
                $amount = round((float) $amounts[$i], 2);
            } else {
                $amount = $k === $installments ? round($total - $each * ($installments - 1), 2) : $each;
            }
            $appliedCut = self::shift($cutDay, $base, $k - 1);
            $out[] = [
                'n'       => $k,
                'applied' => self::nextDay($appliedCut),
                'cut'     => self::shift($cutDay, $base, $k),
                'amount'  => $amount,
            ];
        }
        return $out;
    }
}
