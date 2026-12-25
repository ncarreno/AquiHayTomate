<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;

class RoomMember implements Authenticatable
{
    public function __construct(
        public int $roomId,
        public int $seat,
    ) {}

    public function getAuthIdentifierName(): string
    {
        return 'room_member';
    }

    public function getAuthIdentifier(): string
    {
        return $this->roomId.':'.$this->seat;
    }

    public function getAuthIdentifierForBroadcasting(): string
    {
        return $this->getAuthIdentifier();
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void
    {
        // Room membership lives in the HTTP session, not in a remember token.
    }

    public function getRememberTokenName(): string
    {
        return '';
    }
}
