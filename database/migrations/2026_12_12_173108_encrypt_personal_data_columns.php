<?php

use App\DataEncrypter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $encrypter = app(DataEncrypter::class);

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['email']);
            $table->text('name')->change();
            $table->text('email')->change();
            $table->string('email_hash', 64)->nullable()->after('email');
            $table->unique('email_hash');
        });

        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            DB::table('users')->where('id', $user->id)->update([
                'name' => $encrypter->encrypt($user->name),
                'email' => $encrypter->encrypt($user->email),
                'email_hash' => $encrypter->hash($user->email),
            ]);
        }

        Schema::table('families', function (Blueprint $table): void {
            $table->text('name')->change();
        });

        foreach (DB::table('families')->orderBy('id')->get() as $family) {
            DB::table('families')->where('id', $family->id)->update([
                'name' => $encrypter->encrypt($family->name),
                'description' => $encrypter->encrypt($family->description),
            ]);
        }

        Schema::table('persons', function (Blueprint $table): void {
            $table->text('name')->change();
            $table->text('born_date')->nullable()->change();
            $table->text('died_date')->nullable()->change();
            $table->text('spouse_name')->nullable()->change();
        });

        foreach (DB::table('persons')->orderBy('id')->get() as $person) {
            DB::table('persons')->where('id', $person->id)->update([
                'name' => $encrypter->encrypt($person->name),
                'born_date' => $encrypter->encrypt($person->born_date),
                'died_date' => $encrypter->encrypt($person->died_date),
                'spouse_name' => $encrypter->encrypt($person->spouse_name),
                'notes' => $encrypter->encrypt($person->notes),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $encrypter = app(DataEncrypter::class);

        foreach (DB::table('persons')->orderBy('id')->get() as $person) {
            DB::table('persons')->where('id', $person->id)->update([
                'name' => $encrypter->decrypt($person->name),
                'born_date' => $encrypter->decrypt($person->born_date),
                'died_date' => $encrypter->decrypt($person->died_date),
                'spouse_name' => $encrypter->decrypt($person->spouse_name),
                'notes' => $encrypter->decrypt($person->notes),
            ]);
        }

        Schema::table('persons', function (Blueprint $table): void {
            $table->string('name')->change();
            $table->date('born_date')->nullable()->change();
            $table->date('died_date')->nullable()->change();
            $table->string('spouse_name')->nullable()->change();
        });

        foreach (DB::table('families')->orderBy('id')->get() as $family) {
            DB::table('families')->where('id', $family->id)->update([
                'name' => $encrypter->decrypt($family->name),
                'description' => $encrypter->decrypt($family->description),
            ]);
        }

        Schema::table('families', function (Blueprint $table): void {
            $table->string('name')->change();
        });

        foreach (DB::table('users')->orderBy('id')->get() as $user) {
            DB::table('users')->where('id', $user->id)->update([
                'name' => $encrypter->decrypt($user->name),
                'email' => $encrypter->decrypt($user->email),
            ]);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['email_hash']);
            $table->dropColumn('email_hash');
            $table->string('name')->change();
            $table->string('email')->change();
            $table->unique('email');
        });
    }
};
