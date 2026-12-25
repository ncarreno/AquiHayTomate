<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LegalController extends Controller
{
    public function notice(): View
    {
        return view('legal.notice', $this->legalData());
    }

    public function privacy(): View
    {
        return view('legal.privacy', $this->legalData());
    }

    public function cookies(): View
    {
        return view('legal.cookies', $this->legalData());
    }

    public function terms(): View
    {
        return view('legal.terms', $this->legalData());
    }

    /**
     * @return array{hours: int, priceEuros: string, operatorName: string, taxId: string, address: string, email: string, registry: string}
     */
    private function legalData(): array
    {
        return [
            'hours' => (int) config('game.pass_hours'),
            'priceEuros' => number_format(((int) config('game.pass_price_cents')) / 100, 2, ',', ''),
            'operatorName' => (string) config('legal.operator_name'),
            'taxId' => (string) config('legal.tax_id'),
            'address' => (string) config('legal.address'),
            'email' => (string) config('legal.email'),
            'registry' => (string) config('legal.registry'),
        ];
    }
}
