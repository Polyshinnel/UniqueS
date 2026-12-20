<?php

namespace App\Http\Controllers\Guides;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarginSettingsController extends Controller
{
    public function edit()
    {
        return view('Guides.MarginSettingsPage', ['settings' => DB::table('margin_classification_settings')->where('id', 1)->first()]);
    }

    public function update(Request $request)
    {
        $rules = ['required', 'regex:/^\d{1,13}(?:[.]\d{1,2})?$/'];
        $values = $request->validate(['m1' => $rules, 'm2' => $rules, 'm3' => $rules, 'm4' => $rules]);
        $kopecks = array_map(static function ($value) {
            [$rubles, $fraction] = array_pad(explode('.', $value, 2), 2, '');
            return (int) $rubles * 100 + (int) str_pad($fraction, 2, '0');
        }, $values);
        if (!($kopecks['m1'] > $kopecks['m2'] && $kopecks['m2'] > $kopecks['m3'] && $kopecks['m3'] > $kopecks['m4'])) {
            throw ValidationException::withMessages(['m1' => 'Границы должны строго убывать: M1 > M2 > M3 > M4.']);
        }
        DB::table('margin_classification_settings')->where('id', 1)->update($values + ['updated_at' => now()]);
        return redirect()->route('margin-settings.edit')->with('success', 'Настройки маржинальности сохранены.');
    }
}
