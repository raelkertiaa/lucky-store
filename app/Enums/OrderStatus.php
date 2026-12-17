<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingCheck = 'pending_check';
    case AwaitingPayment = 'awaiting_payment';
    case WaitingVerification = 'waiting_verification';
    case Processing = 'processing';
    case Ready = 'ready';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingCheck => 'Menunggu cek',
            self::AwaitingPayment => 'Menunggu pembayaran',
            self::WaitingVerification => 'Menunggu verifikasi',
            self::Processing => 'Diproses',
            self::Ready => 'Siap diantar',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Status berikutnya yang boleh dituju dari status ini.
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::PendingCheck => [self::AwaitingPayment, self::Cancelled],
            self::AwaitingPayment => [self::WaitingVerification, self::Processing, self::Cancelled],
            self::WaitingVerification => [self::Processing, self::AwaitingPayment, self::Cancelled],
            self::Processing => [self::Ready, self::Cancelled],
            self::Ready => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],   // status akhir
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /** Pelanggan masih boleh membatalkan sendiri? */
    public function customerCanCancel(): bool
    {
        return in_array($this, [self::PendingCheck, self::AwaitingPayment], true);
    }
}