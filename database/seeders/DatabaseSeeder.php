<?php
namespace Database\Seeders;

use App\Models\{Account, ExpenseCategory, Provider, Service, ServiceCategory, Setting, User};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Administrator', 'role' => 'admin', 'password' => 'password', 'is_active' => true]);

        foreach (['business_name' => 'My Online Service Center', 'business_address' => 'Shop No. 1, Main Road', 'business_phone' => '', 'receipt_prefix' => 'RCP',
            'receipt_footer' => 'Thank you for visiting! Please keep this receipt for future reference.', 'receipt_paper' => 'a5', 'gst_enabled' => '0', 'gst_percent' => '18',
            'fy_start_month' => '4', 'show_portal_fee_on_receipt' => '1'] as $k => $v) Setting::firstOrCreate(['key' => $k], ['value' => $v]);

        if (Account::count() === 0) {
            Account::create(['name' => 'Cash in Hand', 'type' => 'cash']);
            Account::create(['name' => 'Main Bank Account', 'type' => 'bank']);
            Account::create(['name' => 'UPI', 'type' => 'upi']);
        }
        if (ExpenseCategory::count() === 0) foreach (['Shop Rent', 'Electricity Bill', 'Internet Bill', 'Paper & Stationery', 'Printer Ink / Toner', 'Equipment Maintenance', 'Employee Salary', 'Salary Advance', 'Transportation', 'Bank Charges', 'Other'] as $n) ExpenseCategory::create(['name' => $n]);

        if (ServiceCategory::count() === 0) {
            $wallet = Provider::create(['name' => 'MP Online Portal Wallet', 'low_balance_alert' => 1000]);
            $cats = [
                ['Government & MP Online', 'government', [
                    ['GOV-CASTE', 'Caste Certificate Application', 50, 0, 0], ['GOV-INCOME', 'Income Certificate Application', 50, 0, 0], ['GOV-DOMI', 'Domicile Certificate Application', 50, 0, 0],
                    ['GOV-SCHEME', 'Government Scheme Application', 50, 0, 0], ['GOV-EXAM', 'Exam Form / Admit Card / Result', 40, 0, 0], ['GOV-PAN', 'PAN Card Service', 150, 107, 0], ['GOV-VOTER', 'Voter ID Service', 50, 0, 0]]],
                ['Banking & Financial', 'banking', [
                    ['BNK-DEP', 'Cash Deposit (commission)', 0, 0, 0], ['BNK-WD', 'AEPS Cash Withdrawal (commission)', 0, 0, 0], ['BNK-TRF', 'Money Transfer', 10, 0, 0], ['BNK-BAL', 'Balance Enquiry', 5, 0, 0]]],
                ['Document & Printing', 'document', [
                    ['DOC-BW', 'B/W Photocopy (per page)', 2, 0, 0.5], ['DOC-CLR', 'Color Photocopy (per page)', 10, 0, 3], ['DOC-PRBW', 'B/W Printout (per page)', 5, 0, 1], ['DOC-PRCL', 'Color Printout (per page)', 15, 0, 4],
                    ['DOC-SCAN', 'Scanning (per page)', 5, 0, 0], ['DOC-LAM', 'Lamination', 20, 0, 8], ['DOC-PHOTO', 'Passport Photos (set)', 60, 0, 20], ['DOC-PDF', 'PDF Edit / Conversion', 30, 0, 0], ['DOC-TYPE', 'Document Typing (per page)', 40, 0, 0]]],
                ['Other Online Services', 'other', [
                    ['OTH-ELEC', 'Electricity Bill Payment', 10, 0, 0], ['OTH-RECH', 'Mobile / DTH Recharge', 0, 0, 0], ['OTH-INS', 'Insurance Service', 0, 0, 0], ['OTH-TKT', 'Ticket Booking', 30, 0, 0], ['OTH-REG', 'Online Registration / Application', 50, 0, 0]]],
            ];
            foreach ($cats as [$name, $group, $svcs]) {
                $c = ServiceCategory::create(['name' => $name, 'group' => $group]);
                foreach ($svcs as [$code, $sn, $chg, $fee, $cost]) Service::create(['code' => $code, 'name' => $sn, 'service_category_id' => $c->id, 'pricing_type' => $chg == 0 ? 'variable' : 'fixed',
                    'default_charge' => $chg, 'portal_fee' => $fee, 'service_cost' => $cost, 'provider_id' => ($group === 'government' && $fee > 0) ? $wallet->id : null,
                    'custom_fields' => $group === 'government' ? "Application / Reference No\nAadhaar No" : null]);
            }
        }
    }
}
