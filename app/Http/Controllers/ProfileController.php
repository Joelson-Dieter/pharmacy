<?php
namespace App\Http\Controllers;

use App\Models\PharmacyDetail;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile', ['profile' => PharmacyDetail::first()]);
    }

    public function update(Request $request)
    {
        $rules = ['logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:500', 'remove_logo' => 'nullable'];
        foreach (PharmacyDetail::SECTIONS as $fields) {
            foreach (array_keys($fields) as $f) $rules[$f] = 'nullable|string|max:200';
        }
        $rules['email'] = 'nullable|email|max:200';
        $rules['licence_expires_on'] = 'nullable|date';

        $data = $request->validate($rules);
        unset($data['logo'], $data['remove_logo']);

        if ($request->boolean('remove_logo')) $data['logo'] = null;
        if ($file = $request->file('logo')) {
            $data['logo'] = 'data:'.$file->getMimeType().';base64,'.base64_encode($file->get());
        }

        PharmacyDetail::first()->update($data);

        return back()->with('message', 'Pharmacy profile saved.');
    }
}
