<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'google_id',
    'avatar_url',
    'password',
    'role',
    'phone',
    'shipping_address',
    'shipping_city',
    'shipping_postal_code',
    'shipping_country',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_SHOP_OWNER = 'shop_owner';

    public const ROLE_CUSTOMER = 'customer';

    public const ROLES = [
        self::ROLE_CUSTOMER,
        self::ROLE_SHOP_OWNER,
        self::ROLE_ADMIN,
    ];

    /**
     * Determine whether the user has system administrator privileges.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Determine whether the user is a shop owner.
     */
    public function isShopOwner(): bool
    {
        return $this->role === self::ROLE_SHOP_OWNER;
    }

    /**
     * Determine whether the user is a storefront customer.
     */
    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    /**
     * Determine whether the user can operate store catalog, promotions, and orders.
     */
    public function canManageShop(): bool
    {
        return $this->isShopOwner() || $this->isAdmin();
    }

    /**
     * Human-readable badge/label for the user's role.
     */
    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin',
            self::ROLE_SHOP_OWNER => 'Shop Owner',
            default => 'Customer',
        };
    }

    /**
     * Default landing route name after authentication.
     */
    public function homeRouteName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_SHOP_OWNER => 'shop.dashboard',
            default => 'home',
        };
    }

    /**
     * Determine whether the user has a local password configured.
     */
    public function hasPassword(): bool
    {
        return ! empty($this->password);
    }

    /**
     * Determine whether the account is currently suspended by an administrator.
     */
    public function isSuspended(): bool
    {
        return ! ($this->is_active ?? true);
    }

    /**
     * Return a human-readable blocker when deleting the user would break marketplace records.
     */
    public function deletionBlockerReason(): ?string
    {
        $blockers = [
            'Cannot delete an account with order history. Suspend it instead.' => fn (): bool => $this->orders()->exists(),
            'Cannot delete an account that owns a partner shop. Suspend it instead.' => fn (): bool => $this->shop()->exists(),
            'Cannot delete an account with product reviews. Suspend it instead.' => fn (): bool => $this->reviews()->exists(),
            'Cannot delete an account with merchant application history. Suspend it instead.' => fn (): bool => $this->merchantApplications()->exists()
                || MerchantApplication::where('reviewed_by', $this->id)->exists(),
            'Cannot delete an account with return request history. Suspend it instead.' => fn (): bool => $this->returnRequests()->exists()
                || ReturnRequest::where('resolved_by', $this->id)->exists(),
            'Cannot delete an account referenced in payout audit logs. Suspend it instead.' => fn (): bool => ShopPayout::where('paid_by', $this->id)->exists(),
        ];

        foreach ($blockers as $message => $check) {
            if ($check()) {
                return $message;
            }
        }

        return null;
    }

    /**
     * Determine whether the account has zero marketplace history and may be permanently deleted.
     */
    public function canBeDeleted(): bool
    {
        return $this->deletionBlockerReason() === null;
    }

    public function shop(): HasOne
    {
        return $this->hasOne(Shop::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function wishlistProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function merchantApplications(): HasMany
    {
        return $this->hasMany(MerchantApplication::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
