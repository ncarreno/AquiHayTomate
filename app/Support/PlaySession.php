<?php

namespace App\Support;

use App\Enums\CardIntensity;
use App\Enums\LimitChoice;
use App\Enums\PlayMode;
use App\Models\AccessPass;

class PlaySession
{
    public function key(): string
    {
        return (string) config('game.play_session_key');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function current(?AccessPass $pass = null): ?array
    {
        $data = session($this->key());

        if (! is_array($data)) {
            return null;
        }

        if ($pass !== null && (int) ($data['pass_id'] ?? 0) !== $pass->id) {
            $this->forget();

            return null;
        }

        return $data;
    }

    public function isReady(?AccessPass $pass = null): bool
    {
        $data = $this->current($pass);

        if ($data === null) {
            return false;
        }

        $safeword = $data['safeword'] ?? null;
        $intensity = CardIntensity::tryFrom((string) ($data['max_intensity'] ?? ''));
        $mode = PlayMode::tryFrom((string) ($data['mode'] ?? ''));

        return is_string($safeword) && $safeword !== '' && $intensity !== null && $mode !== null;
    }

    /**
     * @param  array{
     *     partner_one?: string|null,
     *     partner_two?: string|null,
     *     limits: array<string, string>,
     *     max_intensity: string,
     *     safeword: string,
     *     mode: string
     * }  $payload
     */
    public function start(AccessPass $pass, array $payload): void
    {
        session([$this->key() => [
            'pass_id' => $pass->id,
            'partner_one' => $this->nullableName($payload['partner_one'] ?? null),
            'partner_two' => $this->nullableName($payload['partner_two'] ?? null),
            'limits' => $payload['limits'],
            'max_intensity' => $payload['max_intensity'],
            'safeword' => $payload['safeword'],
            'mode' => $payload['mode'],
            'paused' => false,
            'discrete' => false,
        ]]);
    }

    public function forget(): void
    {
        session()->forget($this->key());
    }

    public function pause(): void
    {
        $this->putFlag('paused', true);
    }

    public function resume(): void
    {
        $this->putFlag('paused', false);
    }

    public function hide(): void
    {
        $this->putFlag('discrete', true);
    }

    public function reveal(): void
    {
        $this->putFlag('discrete', false);
    }

    public function isPaused(?AccessPass $pass = null): bool
    {
        return (bool) ($this->current($pass)['paused'] ?? false);
    }

    public function isDiscrete(?AccessPass $pass = null): bool
    {
        return (bool) ($this->current($pass)['discrete'] ?? false);
    }

    public function safeword(?AccessPass $pass = null): ?string
    {
        $safeword = $this->current($pass)['safeword'] ?? null;

        return is_string($safeword) && $safeword !== '' ? $safeword : null;
    }

    public function maxIntensity(?AccessPass $pass = null): ?CardIntensity
    {
        return CardIntensity::tryFrom((string) ($this->current($pass)['max_intensity'] ?? ''));
    }

    public function mode(?AccessPass $pass = null): ?PlayMode
    {
        return PlayMode::tryFrom((string) ($this->current($pass)['mode'] ?? ''));
    }

    public function partnerOne(?AccessPass $pass = null): ?string
    {
        return $this->nullableName($this->current($pass)['partner_one'] ?? null);
    }

    public function partnerTwo(?AccessPass $pass = null): ?string
    {
        return $this->nullableName($this->current($pass)['partner_two'] ?? null);
    }

    /**
     * @return array<string, string>
     */
    public function limits(?AccessPass $pass = null): array
    {
        $limits = $this->current($pass)['limits'] ?? [];

        if (! is_array($limits)) {
            return [];
        }

        $normalized = [];

        foreach ($limits as $key => $value) {
            if (! is_string($key) || ! is_string($value) || LimitChoice::tryFrom($value) === null) {
                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaultPayload(): array
    {
        $limits = [];

        foreach (array_keys(config('game.limits', [])) as $key) {
            $limits[$key] = LimitChoice::Maybe->value;
        }

        return [
            'pass_id' => 0,
            'partner_one' => null,
            'partner_two' => null,
            'limits' => $limits,
            'max_intensity' => CardIntensity::Suave->value,
            'safeword' => 'tomate',
            'mode' => PlayMode::Shared->value,
            'paused' => false,
            'discrete' => false,
        ];
    }

    private function putFlag(string $flag, bool $value): void
    {
        $data = $this->current();

        if ($data === null) {
            return;
        }

        $data[$flag] = $value;
        session([$this->key() => $data]);
    }

    private function nullableName(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $name = trim($value);

        return $name === '' ? null : $name;
    }
}
