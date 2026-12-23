<?php

namespace App\Console\Commands;

use App\Support\Shiprocket;
use App\Support\ShiprocketException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('shiprocket:check {--add-pickup : Save the warehouse from .env as the pickup address if it is missing}')]
#[Description('Sign in to Shiprocket with the .env details and check the pickup address')]
class ShiprocketCheck extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(Shiprocket $shiprocket): int
    {
        $wanted = config('services.shiprocket.pickup_location');

        try {
            $locations = $shiprocket->pickupLocations();
        } catch (ShiprocketException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Signed in to Shiprocket.');

        if ($locations === []) {
            $this->warn('There are no pickup addresses in Shiprocket yet.');
        } else {
            $this->table(['Pickup name', 'Address', 'City', 'PIN'], array_map(fn (array $location): array => [
                $location['pickup_location'] ?? '',
                $location['address'] ?? '',
                $location['city'] ?? '',
                $location['pin_code'] ?? '',
            ], $locations));
        }

        if (in_array($wanted, array_column($locations, 'pickup_location'), true)) {
            $this->info("The pickup address \"{$wanted}\" (SHIPROCKET_PICKUP_LOCATION) exists. Orders can be sent.");

            return self::SUCCESS;
        }

        if (! $this->option('add-pickup')) {
            $this->error("There is no pickup address named \"{$wanted}\". Add it in Shiprocket, or run this command with --add-pickup to save the SHIPROCKET_WAREHOUSE_* address under that name.");

            return self::FAILURE;
        }

        try {
            $shiprocket->addPickupLocation();
        } catch (ShiprocketException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Saved the warehouse as pickup address \"{$wanted}\". Shiprocket may ask you to verify its phone number before the first pickup.");

        return self::SUCCESS;
    }
}
