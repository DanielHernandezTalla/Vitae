<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * La hora y el día del usuario, en su zona horaria. "Hoy" depende de la hora local del usuario,
 * no de la del servidor: nada en Vitae llama a now() o today() directo.
 *
 * Se resuelve del contenedor con el usuario en sesión: app(UserClock::class)->today().
 * Para otro usuario (scheduler, siembra): UserClock::for($usuario).
 */
class UserClock
{
    public const ZONA_DEFAULT = 'America/Hermosillo';

    public function __construct(private readonly ?User $user = null) {}

    public static function for(?User $user): self
    {
        return new self($user);
    }

    public function timezone(): string
    {
        return $this->user?->timezone ?: self::ZONA_DEFAULT;
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone());
    }

    /** Medianoche de hoy en la zona del usuario. */
    public function today(): CarbonImmutable
    {
        return $this->now()->startOfDay();
    }

    /** Hoy como 'Y-m-d', listo para comparar con columnas DATE. */
    public function todayString(): string
    {
        return $this->today()->toDateString();
    }

    /** Lunes de la semana de la fecha dada (o de hoy). Las semanas van de lunes a domingo. */
    public function mondayOf(DateTimeInterface|string|null $fecha = null): CarbonImmutable
    {
        return $this->parse($fecha)->startOfWeek(CarbonImmutable::MONDAY);
    }

    /** Día de la semana ISO: 1 lunes … 7 domingo. */
    public function isoDay(DateTimeInterface|string|null $fecha = null): int
    {
        return $this->parse($fecha)->dayOfWeekIso;
    }

    /**
     * Un día (Y-m-d) como medianoche en la zona del usuario; null = hoy. De un DateTime se toma su fecha
     * de calendario tal cual (las columnas DATE no tienen zona): no se convierte, para no cambiar de día.
     */
    public function parse(DateTimeInterface|string|null $fecha = null): CarbonImmutable
    {
        if ($fecha === null) {
            return $this->today();
        }

        $dia = $fecha instanceof DateTimeInterface ? $fecha->format('Y-m-d') : $fecha;

        return CarbonImmutable::parse($dia, $this->timezone())->startOfDay();
    }

    /** Para fechas que llegan en la URL: Y-m-d de verdad (no 2026-13-01). Si no, 404. */
    public function deRuta(?string $fecha): ?CarbonImmutable
    {
        if ($fecha === null) {
            return null;
        }
        $partes = explode('-', $fecha);
        abort_unless(count($partes) === 3 && checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0]), 404);

        return $this->parse($fecha);
    }

    /** Un instante (p. ej. completed_at, guardado en UTC) en la hora local del usuario. */
    public function local(DateTimeInterface $instante): CarbonImmutable
    {
        return CarbonImmutable::instance($instante)->setTimezone($this->timezone());
    }

    public function isFuture(DateTimeInterface|string $fecha): bool
    {
        return $this->parse($fecha)->greaterThan($this->today());
    }
}
