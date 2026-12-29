<?php

namespace App\Services;

use App\Models\{Booking, Pallet, PalletContent, PlacementDetail};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarehouseInventory
{
    public static function audit(string $action, string $type, int $id, array $details = []): void
    {
        DB::table('operational_audit_events')->insert([
            'admin_id' => auth('admin')->id(), 'action' => $action, 'subject_type' => $type,
            'subject_id' => $id, 'details' => json_encode($details), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public static function assertConsistent(Pallet $slot): void
    {
        $contents = $slot->contents()->lockForUpdate()->get();
        if ($contents->contains(fn ($row) => $row->quantity <= 0)
            || (int) $slot->filled_boxes !== (int) $contents->sum('quantity')
            || $slot->status !== ($contents->isEmpty() ? 'empty' : 'filled')) {
            throw ValidationException::withMessages(['inventory' => "Inventory at Line {$slot->line} / Slot {$slot->slot_section} needs reconciliation."]);
        }
    }

    public static function sync(Pallet $slot): void
    {
        $quantity = (int) $slot->contents()->orderBy('id')->lockForUpdate()->get()->sum('quantity');
        // Legacy cache only. Display quantities grouped by unit from contents, never this mixed total.
        $slot->update(['filled_boxes' => $quantity, 'status' => $quantity ? 'filled' : 'empty', 'current_booking_id' => null]);
    }

    /** Remove only this order's active warehouse rows and return a restorable manifest. */
    public static function archiveBookingStock(Booking $booking): array
    {
        $contents=DB::table('pallet_contents')->where('booking_id',$booking->id)->orderBy('pallet_id')->lockForUpdate()->get();
        $placements=DB::table('placement_details')->where('booking_id',$booking->id)->where('status','placed')->orderBy('line')->orderBy('slot_section')->orderBy('id')->lockForUpdate()->get();
        if ($contents->isEmpty() && $placements->isEmpty()) return ['contents'=>[],'placements'=>[]];
        $coordinates=$placements->map(fn($row)=>['line'=>$row->line,'slot_section'=>$row->slot_section])->unique(fn($row)=>$row['line'].'|'.$row['slot_section'])->values();
        $palletIds=$contents->pluck('pallet_id')->unique()->map(fn($id)=>(int)$id)->values();
        $slotsQuery=Pallet::query()->where(function($query) use ($palletIds,$coordinates) {
            if ($palletIds->isNotEmpty()) $query->whereIn('id',$palletIds);
            foreach ($coordinates as $index=>$coordinate) {
                $callback=fn($part)=>$part->where('line',$coordinate['line'])->where('slot_section',$coordinate['slot_section']);
                $palletIds->isNotEmpty() || $index>0
                    ? $query->orWhere($callback)
                    : $query->where($callback);
            }
        });
        $slots=$slotsQuery->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($palletIds->contains(fn($id)=>!$slots->has((int)$id))) {
            throw ValidationException::withMessages(['booking'=>__('A warehouse location for this order is missing. Reconcile the location before moving the order to Trash.')]);
        }
        foreach ($coordinates as $coordinate) {
            if (!$slots->contains(fn($slot)=>$slot->line===$coordinate['line'] && (int)$slot->slot_section===(int)$coordinate['slot_section'])) {
                throw ValidationException::withMessages(['booking'=>__('A warehouse location for this order is missing. Reconcile the location before moving the order to Trash.')]);
            }
        }
        foreach ($slots as $slot) self::assertConsistent($slot);

        $manifest=['contents'=>$contents->map(fn($row)=>(array)$row)->all(),'placements'=>$placements->map(fn($row)=>(array)$row)->all()];
        if ($contents->isNotEmpty()) DB::table('pallet_contents')->where('booking_id',$booking->id)->delete();
        if ($placements->isNotEmpty()) DB::table('placement_details')->where('booking_id',$booking->id)->where('status','placed')->delete();
        foreach ($slots as $slot) self::sync($slot);

        if ($contents->isNotEmpty() || $placements->isNotEmpty()) {
            self::audit('order.trash.warehouse_removed','booking',$booking->id,[
                'contents'=>count($manifest['contents']),
                'quantities_by_unit'=>$contents->groupBy(fn($row)=>$row->unit ?: 'unspecified')->map(fn($rows)=>(int)$rows->sum('quantity'))->all(),
                'locations'=>$slots->map(fn($slot)=>['line'=>$slot->line,'slot_section'=>$slot->slot_section])->values()->all(),
            ]);
        }
        return $manifest;
    }

    /** Reapply an archived order's inventory if its original warehouse locations remain active. */
    public static function restoreBookingStock(Booking $booking, array $manifest): void
    {
        $contents=collect($manifest['contents'] ?? []);
        $placements=collect($manifest['placements'] ?? []);
        if ($contents->isEmpty() && $placements->isEmpty()) return;
        if (DB::table('pallet_contents')->where('booking_id',$booking->id)->exists()
            || DB::table('placement_details')->where('booking_id',$booking->id)->where('status','placed')->exists()) {
            throw ValidationException::withMessages(['restore'=>__('This order already has active warehouse records. Reconcile inventory before restoring its archived stock.')]);
        }

        $coordinates=$placements->map(fn($row)=>['line'=>$row['line'] ?? null,'slot_section'=>$row['slot_section'] ?? null])->unique(fn($row)=>$row['line'].'|'.$row['slot_section'])->values();
        $palletIds=$contents->pluck('pallet_id')->unique()->map(fn($id)=>(int)$id)->values();
        $slotsQuery=Pallet::query()->where(function($query) use ($palletIds,$coordinates) {
            if ($palletIds->isNotEmpty()) $query->whereIn('id',$palletIds);
            foreach ($coordinates as $index=>$coordinate) {
                $callback=fn($part)=>$part->where('line',$coordinate['line'])->where('slot_section',$coordinate['slot_section']);
                $palletIds->isNotEmpty() || $index>0 ? $query->orWhere($callback) : $query->where($callback);
            }
        });
        $slots=$slotsQuery->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($palletIds->contains(fn($id)=>!$slots->has((int)$id)) || $coordinates->contains(fn($coordinate)=>!$slots->contains(fn($slot)=>$slot->line===$coordinate['line'] && (int)$slot->slot_section===(int)$coordinate['slot_section']))) {
            throw ValidationException::withMessages(['restore'=>__('Restore the original warehouse location before restoring this order and its stock.')]);
        }
        foreach ($slots as $slot) self::assertConsistent($slot);

        $now=now();
        $contentRows=$contents->map(function($row) use ($booking,$now) {
            return [
                'pallet_id'=>(int)$row['pallet_id'],'booking_id'=>$booking->id,
                'booking_product_id'=>$row['booking_product_id'] ?? null,'unit'=>$row['unit'] ?? null,
                'product_name'=>$row['product_name'],'quantity'=>(int)$row['quantity'],
                'created_at'=>$row['created_at'] ?? $now,'updated_at'=>$now,
            ];
        })->all();
        $placementRows=$placements->map(function($row) use ($booking,$now) {
            return [
                'booking_id'=>$booking->id,'booking_product_id'=>$row['booking_product_id'] ?? null,
                'unit'=>$row['unit'] ?? null,'sequence'=>(int)$row['sequence'],'quantity'=>(int)$row['quantity'],
                'line'=>$row['line'] ?? null,'slot_section'=>$row['slot_section'] ?? null,'status'=>'placed',
                'created_at'=>$row['created_at'] ?? $now,'updated_at'=>$now,
            ];
        })->all();
        if ($contentRows) DB::table('pallet_contents')->insert($contentRows);
        if ($placementRows) DB::table('placement_details')->insert($placementRows);
        foreach ($slots as $slot) self::sync($slot);

        self::audit('order.trash.warehouse_restored','booking',$booking->id,[
            'contents'=>count($contentRows),
            'quantities_by_unit'=>$contents->groupBy(fn($row)=>$row['unit'] ?? 'unspecified')->map(fn($rows)=>(int)$rows->sum('quantity'))->all(),
            'locations'=>$slots->map(fn($slot)=>['line'=>$slot->line,'slot_section'=>$slot->slot_section])->values()->all(),
        ]);
    }

    public function receive(int $bookingId, array $allocations, array $staff): void
    {
        DB::transaction(function () use ($bookingId, $allocations, $staff) {
            $booking = Booking::whereKey($bookingId)->lockForUpdate()->firstOrFail();
            if ($booking->booking_type !== 'regular' || !WorkflowState::canReceive($booking)) {
                throw ValidationException::withMessages(['receiving' => __('This order has already been received or cannot receive goods.')]);
            }
            $products = $booking->products()->lockForUpdate()->get()->keyBy('id');
            $requested = collect($allocations)->groupBy('product_id');
            if ($requested->keys()->map(fn ($id) => (int) $id)->sort()->values()->all() !== $products->keys()->sort()->values()->all()) {
                throw ValidationException::withMessages(['allocations' => __('Allocate every ordered product, using products from this order only.')]);
            }
            foreach ($products as $product) {
                if ((int) $requested[$product->id]->sum('quantity') !== (int) $product->quantity) {
                    throw ValidationException::withMessages(['allocations' => "Allocated quantity must match {$product->product_name}: {$product->quantity} {$product->unit}."]);
                }
            }
            $previousSlots = SuperadminAccess::overriding() ? PalletContent::where('booking_id',$bookingId)->pluck('pallet_id') : collect();
            $ids = collect($allocations)->pluck('pallet_id')->merge($previousSlots)->unique()->sort();
            $slots = Pallet::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($slots->count() !== $ids->count()) throw ValidationException::withMessages(['allocations' => __('A selected warehouse location no longer exists.')]);
            foreach ($slots as $slot) { if (SuperadminAccess::overriding()) self::sync($slot); self::assertConsistent($slot); }
            if (SuperadminAccess::overriding()) {
                PalletContent::where('booking_id',$bookingId)->delete();
                PlacementDetail::where('booking_id',$bookingId)->where('status','placed')->delete();
            }
            foreach ($allocations as $i => $allocation) {
                $product = $products[$allocation['product_id']];
                $slot = $slots[$allocation['pallet_id']];
                if ((int) $allocation['quantity'] <= 0) throw ValidationException::withMessages(['allocations' => __('Quantities must be positive whole numbers.')]);
                $ownership = ['booking_id' => $bookingId, 'booking_product_id' => $product->id,
                    'unit' => $product->unit, 'quantity' => (int) $allocation['quantity']];
                PalletContent::create($ownership + ['pallet_id' => $slot->id, 'product_name' => $product->product_name]);
                PlacementDetail::create($ownership + ['line' => $slot->line, 'slot_section' => $slot->slot_section, 'sequence' => $i + 1, 'status' => 'placed']);
            }
            foreach ($slots as $slot) self::sync($slot);
            $booking->update($staff + ['arrival_time' => now()]);
            if (SuperadminAccess::overriding()) {
                DB::table('order_dispatches')->where('booking_id',$bookingId)->where('status','dispatched')
                    ->update(['status'=>'reopened','updated_at'=>now()]);
            }
            self::audit('goods.received', 'booking', $bookingId, ['allocations' => $allocations]);
        }, 3);
    }
}
