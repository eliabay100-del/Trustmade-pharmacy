<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Branch extends Model
{
    use LogsActivity;

    protected $fillable = ['name', 'address', 'phone'];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected static function booted(): void
    {
        // The single branch is read on almost every request. Keep it for an
        // hour, and drop the cached copy the moment it is edited.
        static::saved(fn () => Cache::forget('branch.current'));
        static::deleted(fn () => Cache::forget('branch.current'));
    }

    /**
     * This is a single-branch install. Branch management (the CRUD screen and
     * every branch picker) was removed, but the branch_id columns were kept so
     * existing records, reports and the row-scoping checks keep working. Every
     * new record is stamped with this one branch instead of asking the user to
     * choose one. Null only on a database with no branch row yet.
     */
    public static function current(): ?self
    {
        $cached = Cache::get('branch.current');

        // Cache only the attributes, never the Eloquent object. Laravel's
        // default cache config refuses to unserialize PHP classes, so a
        // cached model comes back as __PHP_Incomplete_Class.
        if (is_array($cached)) {
            return (new static)->newFromBuilder($cached);
        }

        // An older deploy may have stored the model itself. Use it when the
        // host allows object unserialization, otherwise drop it and re-read.
        if ($cached instanceof self) {
            return $cached;
        }

        if ($cached !== null) {
            Cache::forget('branch.current');
        }

        $branch = static::query()->orderBy('id')->first();

        if ($branch) {
            Cache::put('branch.current', $branch->getAttributes(), 3600);
        }

        return $branch;
    }

    /**
     * The branch_id to stamp on a new record: whatever the request supplied,
     * otherwise the signed-in user's own branch, otherwise the single branch.
     */
    public static function resolveId($requested = null, $userBranchId = null): ?int
    {
        if ($requested) {
            return (int) $requested;
        }

        if ($userBranchId) {
            return (int) $userBranchId;
        }

        return static::current()?->id;
    }

    public function purchaseBatches(): HasMany
    {
        return $this->hasMany(PurchaseBatch::class);
    }

    public function stockCards(): HasMany
    {
        return $this->hasMany(StockCard::class);
    }

    public function issuedItems(): HasMany
    {
        return $this->hasMany(IssuedItem::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function ledgers(): HasMany
    {
        return $this->hasMany(Ledger::class);
    }
}
