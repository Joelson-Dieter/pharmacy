<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class PharmacyDetail extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];

    const SECTIONS = [
        'Business' => ['legal_name' => 'Registered business name', 'tagline' => 'Tagline', 'kra_pin' => 'KRA PIN', 'opening_hours' => 'Opening hours'],
        'Contacts and location' => ['phone' => 'Phone', 'phone_alt' => 'Other phone', 'email' => 'Email', 'website' => 'Website',
            'address' => 'Building and street', 'town' => 'Town', 'county' => 'County', 'postal_address' => 'P.O. Box'],
        'Licences' => ['ppb_licence' => 'PPB premises licence number', 'licence_expires_on' => 'Licence expiry date', 'county_permit' => 'County business permit',
            'superintendent' => 'Superintendent pharmacist or technologist', 'superintendent_reg' => 'Their registration number'],
        'Payments and receipt' => ['mpesa_till' => 'M-Pesa till', 'mpesa_paybill' => 'Paybill and account', 'bank_details' => 'Bank details', 'receipt_footer' => 'Receipt footer'],
    ];
}
