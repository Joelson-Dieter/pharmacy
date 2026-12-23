<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacy_details', function (Blueprint $t) {
            foreach (['legal_name', 'tagline', 'phone_alt', 'website', 'town', 'county', 'postal_address', 'ppb_licence',
                'county_permit', 'superintendent', 'superintendent_reg', 'mpesa_till', 'mpesa_paybill', 'bank_details', 'opening_hours'] as $c) {
                $t->string($c)->nullable();
            }
            $t->date('licence_expires_on')->nullable();
            $t->mediumText('logo')->nullable();
        });
    }
};
