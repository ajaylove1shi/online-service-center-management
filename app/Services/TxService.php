<?php
namespace App\Services;

use App\Models\{ActivityLog, Setting, Transaction};
use Illuminate\Support\Facades\DB;

class TxService
{
    /** Derive total / income / profit. Portal fee and GST are pass-through (not income). */
    public static function totals(Transaction $t, bool $gst): void
    {
        $base = (float) $t->service_charge + (float) $t->additional_charge - (float) $t->discount;
        $t->gst_amount = ($gst && Setting::get('gst_enabled') == '1') ? round(max($base, 0) * (float) Setting::get('gst_percent', 18) / 100, 2) : 0;
        $t->total = round((float) $t->service_charge + (float) $t->portal_fee + (float) $t->additional_charge + $t->gst_amount - (float) $t->discount, 2);
        $t->income = round($base + (float) $t->commission, 2);
        $t->profit = round($t->income - (float) $t->service_cost, 2);
    }

    protected static function fill(Transaction $t, array $d): void
    {
        $t->fill([
            'date' => $d['date'], 'customer_id' => $d['customer_id'] ?? null,
            'walk_in_name' => $d['customer_id'] ? null : ($d['walk_in_name'] ?? null),
            'walk_in_mobile' => $d['customer_id'] ? null : ($d['walk_in_mobile'] ?? null),
            'service_id' => $d['service_id'], 'quantity' => max(1, (int) ($d['quantity'] ?? 1)),
            'service_charge' => $d['service_charge'] ?? 0, 'portal_fee' => $d['portal_fee'] ?? 0,
            'additional_charge' => $d['additional_charge'] ?? 0, 'discount' => $d['discount'] ?? 0,
            'service_cost' => $d['service_cost'] ?? 0, 'commission' => $d['commission'] ?? 0,
            'status' => $d['status'], 'due_date' => $d['due_date'] ?? null, 'reference_no' => $d['reference_no'] ?? null,
            'remarks' => $d['remarks'] ?? null, 'provider_id' => $d['provider_id'] ?? null,
            'extra_data' => json_encode(array_filter($d['extra'] ?? [], fn($v) => $v !== null && $v !== '')),
        ]);
        self::totals($t, !empty($d['apply_gst']));
    }

    public static function create(array $d, int $userId): Transaction
    {
        return DB::transaction(function () use ($d, $userId) {
            $t = new Transaction();
            self::fill($t, $d);
            $t->receipt_no = Numbering::next('receipt', Setting::get('receipt_prefix', 'RCP') . '-' . date('ym') . '-', 5);
            $t->user_id = $userId; $t->paid = 0; $t->due = $t->total;
            $t->save();
            ProviderService::deduct($t);
            if (($d['use_advance'] ?? 0) && $t->customer_id) PaymentService::useAdvance($t, (float) $t->total);
            if ((float) ($d['paid_amount'] ?? 0) > 0) {
                abort_unless(!empty($d['account_id']), 422, 'Select the account that received the payment.');
                PaymentService::receive($t, (float) $d['paid_amount'], (int) $d['account_id'], $d['payment_ref'] ?? null, $d['date']);
            }
            $t->recalc();
            ActivityLog::note("Created transaction {$t->receipt_no} for ₹{$t->total}", $t);
            return $t;
        });
    }

    public static function update(Transaction $t, array $d): void
    {
        abort_if(!$t->isValid(), 422, 'Cancelled / failed transactions cannot be edited.');
        DB::transaction(function () use ($t, $d) {
            ProviderService::reverse($t);
            $d['status'] = $d['status'] ?? $t->status;
            self::fill($t, $d);
            $t->save();
            ProviderService::deduct($t);
            $t->recalc();
        });
    }
}
