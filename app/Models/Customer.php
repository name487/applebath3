<?php

namespace App\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A shopper's account on the website. Staff sign in separately, as users.
 */
#[Fillable(['name', 'email', 'phone', 'company', 'gstin', 'address', 'city', 'state', 'pin', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Customer extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'wishlist' => 'array',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Enquiry, $this>
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /**
     * Attach orders and enquiries sent before the customer had an account, matched by email.
     *
     * Only a verified email address is trusted, so nobody can see another person's orders
     * by signing up with their address.
     */
    public function claimGuestHistory(): void
    {
        if (! $this->hasVerifiedEmail()) {
            return;
        }

        $email = strtolower($this->email);

        Order::whereNull('customer_id')->whereRaw('lower(email) = ?', [$email])->update(['customer_id' => $this->id]);
        Enquiry::whereNull('customer_id')->whereRaw('lower(email) = ?', [$email])->update(['customer_id' => $this->id]);
    }

    /**
     * The product ids (slugs) on the customer's wishlist, in the order they were saved.
     *
     * @return list<string>
     */
    public function wishlistIds(): array
    {
        return array_values($this->wishlist ?? []);
    }

    /**
     * The saved details used to fill in the checkout form.
     *
     * @return array<string, string>
     */
    public function checkoutDetails(): array
    {
        return array_filter(
            $this->only(['name', 'company', 'phone', 'email', 'address', 'city', 'state', 'pin', 'gstin']),
            fn (?string $value): bool => filled($value),
        );
    }
}
