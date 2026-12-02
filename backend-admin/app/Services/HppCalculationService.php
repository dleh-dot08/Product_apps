<?php

namespace App\Services;

use App\Models\Shift;

class HppCalculationService
{

    /**
     * Mengambil data HPP yang sudah tersimpan di database, 
     * atau menghitung ulang jika belum pernah dihitung.
     */
    public function getSavedOrCalculateProrata(Shift $shift)
    {
        $hppRitase = \App\Models\HppRitase::with('items')->where('shift_id', $shift->id)->first();
        
        if ($hppRitase) {
            $allocations = [];
            foreach ($hppRitase->items as $item) {
                $allocations[] = [
                    'task_id' => $item->task_id,
                    'reference_number' => $item->reference_number,
                    'item_description' => $item->item_description,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'line_total' => $item->line_total,
                    'hpp_per_baris' => $item->hpp_per_baris,
                    'hpp_per_qty' => $item->hpp_per_qty,
                    'percentage' => $item->percentage,
                ];
            }
            
            return [
                'costs' => [
                    'fuel' => $hppRitase->fuel_cost,
                    'manpower' => $hppRitase->manpower_cost,
                    'toll' => $hppRitase->toll_cost,
                    'parking' => $hppRitase->parking_cost,
                    'other' => $hppRitase->other_cost,
                    'depreciation' => $hppRitase->depreciation_cost ?? 0,
                    'total' => $hppRitase->total_cost
                ],
                'base_value' => $hppRitase->base_value,
                'is_prorata' => (bool)$hppRitase->is_prorata,
                'allocations' => $allocations
            ];
        }

        return $this->calculateProrata($shift);
    }

    /**
     * Menghitung HPP (Harga Pokok Penjualan) Prorata per Barang dalam 1 Ritase (Shift)
     */
    public function calculateProrata(Shift $shift)
    {
        // Pastikan relasi diload
        $shift->loadMissing(['pickupTasks.items', 'deliveryAssignments.salesOrder.items', 'expenses']);
        $tasks = collect()->merge($shift->pickupTasks)->merge($shift->deliveryAssignments);
        
        // 1. Hitung BBM (Otomatis - Teoritis berdasarkan Master Vehicle)
        $fuelCost = 0;
        
        $shift->loadMissing(['vehicle', 'driver']);
        // Logic lama (prioritas snapshot shift saat check-in):
        // $kmPerLiter = $shift->km_per_liter > 0 ? $shift->km_per_liter : ($shift->vehicle ? $shift->vehicle->km_per_liter : 0);
        // $fuelPrice = $shift->fuel_price_per_liter > 0 ? $shift->fuel_price_per_liter : ($shift->vehicle ? $shift->vehicle->fuel_price_per_liter : 0);

        // Logic baru (prioritas data master vehicle terbaru, fallback ke snapshot shift jika kosong):
        $kmPerLiter = ($shift->vehicle && $shift->vehicle->km_per_liter > 0) ? $shift->vehicle->km_per_liter : ($shift->km_per_liter ?? 0);
        $fuelPrice = ($shift->vehicle && $shift->vehicle->fuel_price_per_liter > 0) ? $shift->vehicle->fuel_price_per_liter : ($shift->fuel_price_per_liter ?? 0);
        
        if ($shift->end_odometer !== null && $shift->start_odometer !== null && $kmPerLiter > 0) {
            $distance = max(0, $shift->end_odometer - $shift->start_odometer);
            $fuelCost = ($distance / $kmPerLiter) * $fuelPrice;
        }

        // 2. Hitung Manpower (Otomatis)
        $manpowerCost = 0;
        if ($shift->check_in_at && $shift->check_out_at) {
            $driverRateHour = $shift->driver ? ($shift->driver->manpower_rate_per_hour ?? 0) : 0;
            
            // Fallback ke tabel validasi_mp_deliverypickup jika rate di driver/shift 0
            if ($driverRateHour <= 0) {
                $validasiMP = \App\Models\ValidasiMpDeliveryPickup::first();
                if ($validasiMP) {
                    $driverRateHour = $validasiMP->rate_per_hour;
                }
            }

            $rateHour = $shift->manpower_rate_per_hour > 0 ? $shift->manpower_rate_per_hour : $driverRateHour;
            $rateMinute = $shift->manpower_rate_per_minute > 0 ? $shift->manpower_rate_per_minute : ($rateHour / 60);
            $rateSecond = $shift->manpower_rate_per_second > 0 ? $shift->manpower_rate_per_second : ($rateHour / 3600);

            $diff = $shift->check_in_at->diff($shift->check_out_at);
            
            // Total hours, minutes, and seconds directly from the difference
            // diff->days * 24 + diff->h is the total hours
            $hours = ($diff->days * 24) + $diff->h;
            $minutes = $diff->i;
            $seconds = $diff->s;

            $driverManpowerCount = $shift->driver ? ($shift->driver->manpower_count ?? 1) : 1;
            $manpowerCount = $shift->manpower_count > 0 ? $shift->manpower_count : $driverManpowerCount;
            
            // Calculate total manpower cost exactly
            $manpowerCost = (($hours * $rateHour) + ($minutes * $rateMinute) + ($seconds * $rateSecond)) * $manpowerCount;
        }

        // 3. Biaya Manual dari Expenses
        $expenses = $shift->expenses;
        $tollCost = $expenses->where('category', 'toll')->sum('amount');
        $parkingCost = $expenses->where('category', 'parking')->sum('amount');
        $otherCost = $expenses->whereNotIn('category', ['toll', 'parking', 'fuel'])->sum('amount');

        // 4. Depresiasi Kendaraan (Berdasarkan daily_rate kendaraan & durasi trip)
        $depreciationCost = 0;
        $dailyRate = $shift->vehicle ? (float) ($shift->vehicle->daily_rate ?? 0) : 0;
        if ($dailyRate > 0) {
            $tripDays = 1;
            $shiftMinutes = 0;
            if ($shift->check_in_at && $shift->check_out_at) {
                $shiftMinutes = max(1, $shift->check_in_at->diffInMinutes($shift->check_out_at));
                $diffInHours = $shiftMinutes / 60;
                $tripDays = max(1, (int) ceil($diffInHours / 24));
            }

            // Jika 1 mobil dipakai >1 shift pada hari yang sama, alokasikan depresiasi harian proporsional jam kerja shift
            if ($shift->vehicle_id && $shift->work_date && $tripDays === 1) {
                $sameDayShifts = \App\Models\Shift::where('vehicle_id', $shift->vehicle_id)
                    ->whereDate('work_date', $shift->work_date->toDateString())
                    ->get();

                if ($sameDayShifts->count() > 1) {
                    $totalDayMinutes = $sameDayShifts->sum(function ($s) {
                        if ($s->check_in_at && $s->check_out_at) {
                            return max(1, $s->check_in_at->diffInMinutes($s->check_out_at));
                        }
                        return 0;
                    });

                    if ($totalDayMinutes > 0 && $shiftMinutes > 0) {
                        $depreciationCost = $dailyRate * ($shiftMinutes / $totalDayMinutes);
                    } else {
                        $depreciationCost = $dailyRate / $sameDayShifts->count();
                    }
                } else {
                    $depreciationCost = $dailyRate * $tripDays;
                }
            } else {
                $depreciationCost = $dailyRate * $tripDays;
            }
        }

        // Total Biaya Ritase
        $totalCost = $fuelCost + $manpowerCost + $tollCost + $parkingCost + $otherCost + $depreciationCost;
        
        $allItems = collect();

        foreach ($tasks as $task) {
            $isDelivery = $task instanceof \App\Models\DeliveryAssignment;
            if ($isDelivery) {
                $parent = $task->salesOrder;
                if ($parent && $parent->items && $parent->items->count() > 0) {
                    foreach ($parent->items as $item) {
                        $item->task_id = $task->id;
                        $item->refNumber = $parent->so_number ?? '-';
                        $allItems->push($item);
                    }
                } else {
                    $fallbackItem = new \stdClass();
                    $fallbackItem->task_id = $task->id;
                    $fallbackItem->refNumber = $parent->so_number ?? '-';
                    $fallbackItem->item_description = $parent->item_description ?? 'Barang Pengiriman';
                    $fallbackItem->quantity = $parent->ordered_quantity ?? 0;
                    $fallbackItem->unit = $parent->unit ?? 'pcs';
                    $fallbackItem->line_total = $parent->total_amount ?? 0;
                    $allItems->push($fallbackItem);
                }
            } else {
                if ($task->items && $task->items->count() > 0) {
                    foreach ($task->items as $item) {
                        $item->task_id = $task->id;
                        $item->refNumber = $task->reference_number ?? '-';
                        $allItems->push($item);
                    }
                } else {
                    $fallbackItem = new \stdClass();
                    $fallbackItem->task_id = $task->id;
                    $fallbackItem->refNumber = $task->reference_number ?? '-';
                    $fallbackItem->item_description = $task->item_description ?? 'Paket/Barang';
                    $fallbackItem->quantity = $task->quantity ?? 0;
                    $fallbackItem->unit = $task->unit ?? 'pcs';
                    $fallbackItem->line_total = $task->line_total ?? 0;
                    $allItems->push($fallbackItem);
                }
            }
        }
        
        // Bobot Komposisi Pembebanan
        $bobotJarak = 0.20; // 20% Beban Jarak
        $bobotNilai = 0.80; // 80% Beban Nilai / Jumlah Barang
        
        // 1. Hitung Total Nilai Barang & Total Baris Tugas dalam 1 Ritase
        $totalNilai = $allItems->sum('line_total');
        $totalItemsCount = $allItems->count();

        // 1b. Hitung Jarak Segmen per Task berdasarkan completed_odometer (urut ascending)
        $taskSegmentRatio = [];
        $tasksWithOdo = collect($tasks)->filter(fn($t) => ($t->completed_odometer ?? 0) > 0)
            ->sortBy('completed_odometer')
            ->values();

        if ($tasksWithOdo->isNotEmpty()) {
            $prevKm = (float) ($shift->start_odometer ?? 0);
            $taskDistances = [];
            $totalBerangkat = 0;

            foreach ($tasksWithOdo as $t) {
                $odo = (float) $t->completed_odometer;
                $seg = max(0, $odo - $prevKm);
                $taskDistances[$t->id] = $seg;
                $totalBerangkat += $seg;
                $prevKm = max($prevKm, $odo);
            }

            if ($totalBerangkat > 0) {
                $itemCountPerTask = $allItems->groupBy('task_id')->map->count();
                foreach ($taskDistances as $tId => $seg) {
                    $cnt = max(1, $itemCountPerTask[$tId] ?? 1);
                    $taskSegmentRatio[$tId] = ($seg / $totalBerangkat) / $cnt;
                }
            }
        }
        
        $result = [];
        
        foreach ($allItems as $item) {
            $qtyBaris = $item->quantity ?? 0;
            $nilaiBaris = $item->line_total ?? 0;
            $refNumber = $item->refNumber;
            $description = $item->item_description ?? 'Paket/Barang';
            $unit = $item->unit ?? 'pcs';
            
            // a. Rasio Jarak (20%): Berdasarkan jarak segmen completed_odometer antar titik stop (fallback: bagi rata per baris)
            $rasioJarak = !empty($taskSegmentRatio)
                ? ($taskSegmentRatio[$item->task_id] ?? 0)
                : ($totalItemsCount > 0 ? (1 / $totalItemsCount) : 0);

            // b. Rasio Nilai Barang (80%): Berdasarkan proporsi nilai rupiah barang
            $rasioNilai = $totalNilai > 0 ? ($nilaiBaris / $totalNilai) : ($totalItemsCount > 0 ? (1 / $totalItemsCount) : 0);
            
            // c. Kombinasi Bobot Gabungan (20% Jarak + 80% Nilai Barang)
            $rasioGabungan = ($bobotJarak * $rasioJarak) + ($bobotNilai * $rasioNilai);
            
            // 2. Hitung HPP per Baris
            $hppPerBaris = $totalCost * $rasioGabungan;
            
            // 3. Hitung HPP per QTY
            $hppPerQty = $qtyBaris > 0 ? ($hppPerBaris / $qtyBaris) : 0;
            
            $result[] = [
                'task_id' => $item->task_id,
                'reference_number' => $refNumber,
                'item_description' => $description,
                'quantity' => $qtyBaris,
                'unit' => $unit,
                'line_total' => $nilaiBaris,
                'hpp_per_baris' => $hppPerBaris,
                'hpp_per_qty' => $hppPerQty,
                'percentage' => $rasioGabungan * 100
            ];
        }
        
        $hppRitase = \App\Models\HppRitase::updateOrCreate(
            ['shift_id' => $shift->id],
            [
                'fuel_cost' => $fuelCost,
                'manpower_cost' => $manpowerCost,
                'toll_cost' => $tollCost,
                'parking_cost' => $parkingCost,
                'other_cost' => $otherCost,
                'depreciation_cost' => $depreciationCost,
                'total_cost' => $totalCost,
                'base_value' => $totalNilai,
                'is_prorata' => true,
            ]
        );

        // Hapus item lama jika ada
        $hppRitase->items()->delete();
        
        foreach ($result as $item) {
            $hppRitase->items()->create($item);
        }

        return [
            'costs' => [
                'fuel' => $fuelCost,
                'manpower' => $manpowerCost,
                'toll' => $tollCost,
                'parking' => $parkingCost,
                'other' => $otherCost,
                'depreciation' => $depreciationCost,
                'total' => $totalCost
            ],
            'base_value' => $totalNilai,
            'is_prorata' => true,
            'allocations' => $result
        ];
    }

    /**
     * Menghitung alokasi HPP untuk Ekspedisi (Vendor 3PL).
     * 100% biaya dibebankan dari cost_amount ekspedisi dan dialokasikan proporsional ke barang kiriman.
     */
    public function calculateExpeditionProrata(\App\Models\Expedition $expedition)
    {
        $expedition->loadMissing(['items', 'vendor']);
        $cost = (float) ($expedition->cost_amount ?? 0);
        $items = $expedition->items;
        $totalValue = (float) $items->sum('total_price');
        $totalQty = (float) $items->sum('quantity');
        $count = $items->count();

        $allocations = [];

        if ($count > 0) {
            foreach ($items as $item) {
                $qty = (float) ($item->quantity ?? 1);
                $lineTotal = (float) ($item->total_price ?? 0);

                // Prorata berdasarkan total_price jika ada, atau quantity jika nilai harga kosong
                if ($totalValue > 0) {
                    $ratio = $lineTotal / $totalValue;
                } elseif ($totalQty > 0) {
                    $ratio = $qty / $totalQty;
                } else {
                    $ratio = 1 / $count;
                }

                $hppPerBaris = $cost * $ratio;
                $hppPerQty = $qty > 0 ? $hppPerBaris / $qty : $hppPerBaris;

                $allocations[] = [
                    'task_id' => $expedition->id,
                    'reference_number' => $item->ref_no ?: ($expedition->reference_number ?: $expedition->expedition_number),
                    'item_description' => $item->item_description ?: 'Barang Kiriman',
                    'quantity' => $qty,
                    'unit' => $item->unit ?: 'pcs',
                    'unit_price' => (float) ($item->unit_price ?? ($qty > 0 ? $lineTotal / $qty : 0)),
                    'line_total' => $lineTotal,
                    'hpp_per_baris' => $hppPerBaris,
                    'hpp_per_qty' => $hppPerQty,
                    'percentage' => $ratio * 100,
                ];
            }
        } else {
            $qty = (float) ($expedition->total_colli ?: 1);
            $allocations[] = [
                'task_id' => $expedition->id,
                'reference_number' => $expedition->reference_number ?: ($expedition->tracking_number ?: $expedition->expedition_number),
                'item_description' => $expedition->item_description ?: 'Paket / Kargo Kiriman',
                'quantity' => $qty,
                'unit' => 'koli',
                'unit_price' => 0,
                'line_total' => 0,
                'hpp_per_baris' => $cost,
                'hpp_per_qty' => $qty > 0 ? $cost / $qty : $cost,
                'percentage' => 100,
            ];
        }

        return [
            'costs' => [
                'fuel' => 0,
                'manpower' => 0,
                'toll' => 0,
                'parking' => 0,
                'other' => 0,
                'depreciation' => 0,
                'expedition' => $cost,
                'total' => $cost,
            ],
            'base_value' => $totalValue,
            'is_prorata' => true,
            'allocations' => $allocations,
        ];
    }

    /**
     * Hitung ulang seluruh HPP untuk semua shift yang ada di sistem
     */
    public function recalculateAll()
    {
        $shifts = Shift::with(['vehicle', 'driver', 'pickupTasks.items', 'deliveryAssignments.salesOrder.items', 'expenses'])->get();
        $count = 0;
        foreach ($shifts as $shift) {
            $this->calculateProrata($shift);
            $count++;
        }
        return $count;
    }
}

