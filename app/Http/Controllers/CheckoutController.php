<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /**
     * Show the checkout page with the installation days a customer can pick.
     */
    public function show(): View
    {
        return view('pages.checkout', ['installationDays' => $this->installationDays()]);
    }

    /**
     * The next working days after the lead time, skipping Sundays and holidays.
     *
     * @return list<CarbonImmutable>
     */
    private function installationDays(): array
    {
        $holidays = config('shop.holidays');
        $day = CarbonImmutable::now(config('shop.timezone'))->startOfDay()
            ->addDays(config('shop.installation_lead_days') - 1);
        $days = [];

        while (count($days) < config('shop.installation_day_choices')) {
            $day = $day->addDay();

            if (! $day->isSunday() && ! in_array($day->toDateString(), $holidays, true)) {
                $days[] = $day;
            }
        }

        return $days;
    }
}
