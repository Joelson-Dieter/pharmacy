<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $t) { $t->string('code', 10)->primary(); $t->string('name', 100); $t->string('type', 10); });
        Schema::create('journals', function (Blueprint $t) {
            $t->id(); $t->date('dated_on'); $t->string('memo'); $t->foreignId('user_id')->constrained();
            $t->foreignId('reverses_id')->nullable()->unique()->constrained('journals'); $t->timestamps();
        });
        Schema::create('journal_lines', function (Blueprint $t) {
            $t->id(); $t->foreignId('journal_id')->constrained(); $t->string('account_code', 10);
            $t->decimal('debit', 14, 2)->default(0); $t->decimal('credit', 14, 2)->default(0);
        });
        $chart = [
            'asset' => ['1000' => 'Cash on hand', '1010' => 'Bank', '1020' => 'M-Pesa', '1100' => 'Customers (debtors)', '1200' => 'Stock', '1500' => 'Equipment and furniture', '1900' => 'Transfers to be matched'],
            'liability' => ['2000' => 'Suppliers (creditors)', '2100' => 'Unpaid expenses', '2200' => 'VAT on sales', '2300' => 'Loans', '2400' => 'Outside money held'],
            'equity' => ['3000' => 'Owner capital', '3100' => 'Owner drawings', '3200' => 'Opening balance equity'],
            'income' => ['4000' => 'Sales'],
            'expense' => ['5000' => 'Cost of goods sold', '5100' => 'Stock losses and gains', '6000' => 'Small cash expenses', '6010' => 'Rent', '6020' => 'Salaries', '6030' => 'Electricity',
                '6040' => 'Water', '6050' => 'Internet and phone', '6060' => 'Transport', '6070' => 'Licences', '6080' => 'Repairs', '6090' => 'Bank and M-Pesa charges', '6900' => 'Other', '6990' => 'Cash short or over'],
        ];
        foreach ($chart as $type => $list) foreach ($list as $code => $name) DB::table('accounts')->insert(['code' => $code, 'name' => $name, 'type' => $type]);
    }
};
