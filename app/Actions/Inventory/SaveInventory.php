<?php

namespace App\Actions\Inventory;

use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Transactional, re-validated creation of a new inventory and its items.
 *
 * Deliberately tenancy-agnostic: it trusts the team id the caller already
 * proved (legacy currentTeam pointer or strict TenantContext — see
 * App\Livewire\Concerns\EnforcesTenantAccess) and does not call
 * ResolveTenant or any Gate itself. Role authorization (can this user
 * create an inventory at all) belongs to the calling component via
 * authorizeTenant(), which is gated to strict mode only. This action only
 * hardens how the write happens: every submitted key is validated and
 * every product is re-fetched by the trusted team id before anything is
 * written, and the whole document is written atomically or not at all.
 *
 * This does not change the existing difference formula, the liter
 * calculation, the meaning of an empty field, or the shortage/turnover
 * logic (see docs/phases/PHASE_01_5_VERIFICATION.md "Odstupanja").
 */
final class SaveInventory
{
    /**
     * @param  int  $teamId  The caller-resolved venue id (legacy pointer or
     *                       strict TenantContext — this action trusts
     *                       whichever the caller already proved).
     * @param  array<int|string, mixed>  $quantities  Raw quantities keyed by product id, as submitted by the form.
     * @param  array<int|string, mixed>  $volumes  Raw volumes keyed by product id, as submitted by the form.
     */
    public function execute(User $user, int $teamId, array $quantities, array $volumes): Inventory
    {
        return DB::transaction(function () use ($user, $teamId, $quantities, $volumes) {
            // Re-read under the transaction, scoped to the trusted team id:
            // a product's team must never be trusted from a hydrated
            // Livewire snapshot, which Livewire's EloquentCollectionSynth
            // refetches by id alone, without re-checking tenant scope.
            // Any product id in $quantities/$volumes that does not belong
            // to $teamId is therefore silently excluded below — it simply
            // never appears in $products, so no row is ever written for it.
            $products = Product::query()->where('team_id', $teamId)->get()->keyBy('id');

            $lastInventory = Inventory::query()->where('team_id', $teamId)->latest()->first();
            $lastItems = $lastInventory
                ? InventoryItem::query()->where('inventory_id', $lastInventory->id)->get()->keyBy('product_id')
                : collect();

            $rows = [];

            foreach ($products as $product) {
                $rows[] = $this->buildRow($teamId, $product, $lastItems->get($product->id), $quantities, $volumes);
            }

            $inventory = Inventory::create([
                'team_id' => $teamId,
                'inventory_date' => now()->toDateString(),
                'created_by' => $user->id,
            ]);

            foreach ($rows as $row) {
                InventoryItem::create($row + ['inventory_id' => $inventory->id]);
            }

            return $inventory;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRow(int $teamId, Product $product, ?InventoryItem $lastItem, array $quantities, array $volumes): array
    {
        // Defensive assertion, not a trust boundary: $product was already
        // fetched scoped to $teamId above, so this can only fire if that
        // query itself is ever changed to drop the scope.
        if ($product->team_id !== $teamId) {
            throw new RuntimeException('Product does not belong to the resolved venue.');
        }

        $previousQuantity = $lastItem?->quantity ?? 0;
        $previousVolume = $lastItem?->volume ?? 0;

        $quantity = null;
        $volume = null;
        $difference = null;
        $volumeDifference = null;

        if ($product->unit_type === 'piece') {
            $quantity = $this->validatedQuantity($product, $quantities[$product->id] ?? null);

            if ($quantity === null) {
                $quantity = $previousQuantity;
            }

            $difference = $previousQuantity - $quantity;
        }

        if ($product->unit_type === 'liter') {
            $volume = $this->validatedVolume($product, $volumes[$product->id] ?? null);

            if ($volume === null) {
                $volume = $previousVolume;
            }

            $volumeDifference = round($previousVolume - $volume, 3);
        }

        return [
            'product_id' => $product->id,
            'quantity' => $quantity,
            'previous_quantity' => $previousQuantity,
            'difference' => $difference,
            'volume' => $volume,
            'previous_volume' => $previousVolume,
            'volume_difference' => $volumeDifference,
        ];
    }

    private function validatedQuantity(Product $product, mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (! is_numeric($raw) || (float) $raw !== floor((float) $raw) || (int) $raw < 0) {
            throw ValidationException::withMessages([
                "quantities.{$product->id}" => 'Količina mora biti cijeli broj veći ili jednak nuli.',
            ]);
        }

        return (int) $raw;
    }

    private function validatedVolume(Product $product, mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (! is_numeric($raw) || (float) $raw < 0) {
            throw ValidationException::withMessages([
                "volumes.{$product->id}" => 'Volumen mora biti broj veći ili jednak nuli.',
            ]);
        }

        return round((float) $raw, 3);
    }
}
