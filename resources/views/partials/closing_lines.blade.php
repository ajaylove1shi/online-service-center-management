<table class="tbl">
<tr><td>Opening cash balance</td><td class="text-right">@inr($c['opening'])</td></tr>
<tr><td>+ Cash received from customers</td><td class="text-right">@inr($c['cash_received'])</td></tr>
<tr><td>+ Cash withdrawn from bank (to cash)</td><td class="text-right">@inr($c['cash_withdrawn'])</td></tr>
<tr><td>+ Other cash in (manual entries)</td><td class="text-right">@inr($c['cash_other_in'])</td></tr>
<tr><td>- Cash expenses</td><td class="text-right">@inr($c['cash_expenses'])</td></tr>
<tr><td>- Cash deposited to bank / other accounts</td><td class="text-right">@inr($c['cash_deposited'])</td></tr>
<tr><td>- Cash purchases, refunds & other cash out</td><td class="text-right">@inr($c['cash_refunds'] + $c['cash_other_out'])</td></tr>
<tr class="font-bold bg-slate-50"><td>Expected closing cash</td><td class="text-right">@inr($c['expected'])</td></tr>
<tr><td colspan="2" class="bg-slate-50 text-xs text-slate-500">Other collections today</td></tr>
<tr><td>UPI received</td><td class="text-right">@inr($c['upi_received'])</td></tr>
<tr><td>Bank receipts</td><td class="text-right">@inr($c['bank_received'])</td></tr>
<tr><td>Wallet / other receipts</td><td class="text-right">@inr($c['wallet_received'])</td></tr>
<tr><td>Total expenses (all accounts)</td><td class="text-right">@inr($c['all_expenses'])</td></tr>
<tr><td>Bills today ({{ $c['tx_count'] }}) - billed</td><td class="text-right">@inr($c['billed'])</td></tr>
<tr><td>Daily revenue (income)</td><td class="text-right">@inr($c['revenue'])</td></tr>
<tr class="font-bold"><td>Daily net profit (after expenses & purchases)</td><td class="text-right">@inr($c['profit'])</td></tr></table>
