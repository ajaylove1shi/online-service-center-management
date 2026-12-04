<?php
namespace App\Http\Controllers;

use App\Models\{Account, Product, Purchase, PurchaseItem, StockMovement};
use App\Services\Ledger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    /* ---------- Purchases (stock bought and paid for immediately) ---------- */
    public function purchases(Request $r)
    {
        $q = Purchase::with(['account', 'items']);
        if ($r->filled('from')) $q->where('date', '>=', $r->from);
        if ($r->filled('to')) $q->where('date', '<=', $r->to);
        return view('purchases.index', ['rows' => $q->latest('date')->latest('id')->paginate(25)->withQueryString()]);
    }

    public function purchaseCreate()
    {
        return view('purchases.create', ['products' => Product::where('is_active', 1)->orderBy('name')->get(), 'accounts' => Account::where('is_active', 1)->get()]);
    }

    public function purchaseStore(Request $r)
    {
        $d = $r->validate(['invoice_no' => 'nullable|string|max:60', 'date' => 'required|date', 'note' => 'nullable|string', 'account_id' => 'required|exists:accounts,id',
            'items' => 'required|array|min:1', 'items.*.product_id' => 'required|exists:products,id', 'items.*.qty' => 'required|numeric|min:0.01', 'items.*.rate' => 'required|numeric|min:0']);
        return $this->attempt(function () use ($d) {
            DB::transaction(function () use ($d) {
                $total = round(collect($d['items'])->sum(fn($i) => $i['qty'] * $i['rate']), 2);
                $p = Purchase::create(['invoice_no' => $d['invoice_no'] ?? null, 'date' => $d['date'], 'note' => $d['note'] ?? null,
                    'total' => $total, 'account_id' => $d['account_id'], 'user_id' => auth()->id()]);
                foreach ($d['items'] as $i) {
                    PurchaseItem::create(['purchase_id' => $p->id, 'product_id' => $i['product_id'], 'qty' => $i['qty'], 'rate' => $i['rate'], 'amount' => round($i['qty'] * $i['rate'], 2)]);
                    $prod = Product::findOrFail($i['product_id']);
                    $prod->stock = round($prod->stock + $i['qty'], 2); $prod->purchase_price = $i['rate']; $prod->saveQuietly();
                    StockMovement::create(['product_id' => $prod->id, 'type' => 'in', 'qty' => $i['qty'], 'date' => $d['date'], 'reference_type' => Purchase::class, 'reference_id' => $p->id, 'note' => 'Purchase', 'user_id' => auth()->id()]);
                }
                Ledger::post((int) $d['account_id'], 'debit', $total, 'Stock purchase' . ($p->invoice_no ? " #{$p->invoice_no}" : " #{$p->id}"), $p, $d['date']);
            });
        }, 'Purchase recorded and stock updated.', redirect()->route('purchases.index'));
    }

    public function purchaseDestroy(Purchase $purchase)
    {
        return $this->attempt(function () use ($purchase) {
            DB::transaction(function () use ($purchase) {
                foreach ($purchase->items as $i) {
                    $prod = Product::withTrashed()->find($i->product_id);
                    if ($prod->stock < $i->qty) throw new \RuntimeException("Cannot delete: {$prod->name} stock is already used.");
                }
                foreach ($purchase->items as $i) {
                    $prod = Product::withTrashed()->find($i->product_id);
                    $prod->stock = round($prod->stock - $i->qty, 2); $prod->saveQuietly();
                    StockMovement::create(['product_id' => $prod->id, 'type' => 'out', 'qty' => $i->qty, 'date' => now()->toDateString(), 'note' => "Purchase #{$purchase->id} deleted / returned", 'user_id' => auth()->id()]);
                }
                Ledger::reverse($purchase, 'Purchase deleted / returned');
                $purchase->delete();
            });
        }, 'Purchase deleted: stock and payment reversed.');
    }

    /* ---------- Stock movements ---------- */
    public function stock(Product $product)
    {
        return view('products.stock', ['p' => $product, 'moves' => $product->movements()->latest('id')->limit(50)->get()]);
    }

    public function stockMove(Request $r, Product $product)
    {
        $d = $r->validate(['type' => 'required|in:in,out,adjust', 'qty' => 'required|numeric|min:0', 'note' => 'nullable|string|max:200', 'date' => 'required|date']);
        return $this->attempt(function () use ($d, $product) {
            DB::transaction(function () use ($d, $product) {
                $new = match ($d['type']) { 'in' => $product->stock + $d['qty'], 'out' => $product->stock - $d['qty'], 'adjust' => $d['qty'] };
                if ($new < 0) throw new \RuntimeException('Not enough stock.');
                StockMovement::create(['product_id' => $product->id, 'type' => $d['type'], 'qty' => $d['qty'], 'date' => $d['date'], 'note' => $d['note'] ?? null, 'user_id' => auth()->id()]);
                $product->stock = round($new, 2); $product->save();
            });
        }, 'Stock updated.');
    }
}
