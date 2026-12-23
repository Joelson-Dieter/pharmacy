<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $t) {
            $t->id(); $t->string('name', 150);
            foreach (['phone', 'id_no', 'gender'] as $c) $t->string($c, 30)->nullable();
            $t->date('dob')->nullable();
            foreach (['address', 'allergies', 'conditions'] as $c) $t->string($c)->nullable();
            $t->timestamps();
        });
        Schema::table('prescriptions', fn (Blueprint $t) => $t->foreignId('patient_id')->nullable()->constrained());

        foreach (DB::table('prescriptions')->orderBy('id')->get()->groupBy(fn ($r) => strtolower($r->patient).'|'.$r->phone) as $group) {
            $last = $group->last();
            $id = DB::table('patients')->insertGetId(['name' => $last->patient, 'phone' => $last->phone,
                'allergies' => $group->pluck('allergies')->filter()->unique()->join(', ') ?: null, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('prescriptions')->whereIn('id', $group->pluck('id'))->update(['patient_id' => $id]);
        }
    }
};
