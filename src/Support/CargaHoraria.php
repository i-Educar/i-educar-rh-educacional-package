<?php

namespace iEducar\Packages\BuritiRhEducacional\Support;

/**
 * Formata carga horária do núcleo (double em pmieducar.servidor e interval em alocação)
 * para exibição legível (ex.: 40h, 40h30).
 */
final class CargaHoraria
{
    /** Carga semanal do servidor (double) → "40h" / "40h30". */
    public static function semanal(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_numeric($valor)) {
            $n = (float) $valor;
            if ($n < 0) {
                return null;
            }
            $horas = (int) $n;
            $minutos = (int) round(($n - $horas) * 60);
            if ($minutos >= 60) {
                $horas++;
                $minutos = 0;
            }
            if ($minutos <= 0) {
                return $horas.'h';
            }

            return $horas.'h'.sprintf('%02d', $minutos);
        }

        return self::intervalo($valor);
    }

    /** Texto completo: "40h semanais" ou "—". */
    public static function semanalRotulo(mixed $valor): string
    {
        $fmt = self::semanal($valor);

        return $fmt === null ? '—' : $fmt.' semanais';
    }

    /** Intervalo PostgreSQL / "HH:MM[:SS]" → "40h" / "40h30". */
    public static function intervalo(mixed $carga): ?string
    {
        if ($carga === null || $carga === '') {
            return null;
        }

        $s = trim((string) $carga);

        if (preg_match('/^(\d{1,3}):(\d{2})(?::(\d{2}))?$/', $s, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            // Drivers às vezes devolvem "00:00:40" para 40 segundos — tratar como 40h se h=0 e min=0
            if ($h === 0 && $min === 0 && isset($m[3]) && (int) $m[3] > 0) {
                return ((int) $m[3]).'h';
            }
            if ($h === 0 && $min > 0) {
                return $min.'min';
            }
            if ($min <= 0) {
                return $h.'h';
            }

            return $h.'h'.sprintf('%02d', $min);
        }

        if (is_numeric($s)) {
            return self::semanal($s);
        }

        return $s;
    }
}
