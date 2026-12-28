<?php

declare(strict_types=1);

namespace Tests\Feature\Keamanan;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Monolog\Handler\TestHandler;
use PDO;
use Tests\TestCase;

/**
 * Dasar tes regresi temuan pentest 25 Des 2026. Semua koneksi database dialihkan ke
 * SQLite di memori karena .env lokal menunjuk ke database bersama.
 */
abstract class KasusKeamanan extends TestCase
{
    protected TestHandler $audit;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite tidak aktif.');
        }

        $memori = ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''];
        $semua = array_map(static fn (): array => $memori, config('database.connections'));
        config(['database.connections' => $semua + ['keamanan_tes' => $memori], 'database.default' => 'keamanan_tes']);
        foreach (array_keys(config('database.connections')) as $nama) {
            DB::purge($nama);
        }
        Storage::fake('public');

        config(['logging.channels.audit' => ['driver' => 'monolog', 'handler' => TestHandler::class]]);
        app('log')->forgetChannel('audit');
        $this->audit = app('log')->channel('audit')->getLogger()->getHandlers()[0];

        $this->buatTabel();
    }

    protected function user(string $email = 'BIASA1', string $role = 'user', string ...$slug): User
    {
        $user = User::query()->forceCreate([
            'name' => 'Nama '.$email, 'email' => $email, 'role' => $role, 'password' => bcrypt('rahasia-uji'),
        ]);
        foreach ($slug as $satu) {
            $id = DB::table('roles')->where('slug', $satu)->value('id')
                ?? DB::table('roles')->insertGetId(['name' => $satu, 'slug' => $satu]);
            DB::table('user_roles')->insert(['user_id' => $user->id, 'role_id' => $id]);
        }

        return $user;
    }

    protected function tercatat(string $peristiwa): bool
    {
        foreach ($this->audit->getRecords() as $catatan) {
            if (str_contains($catatan->message.json_encode($catatan->context), $peristiwa)) {
                return true;
            }
        }

        return false;
    }

    private function buatTabel(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('role')->default('user');
            $t->string('password');
            $t->rememberToken();
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamps();
        });
        foreach (['roles', 'permissions'] as $tabel) {
            Schema::create($tabel, function (Blueprint $t): void {
                $t->id();
                $t->string('name');
                $t->string('slug');
                $t->text('description')->nullable();
                $t->timestamps();
            });
        }
        Schema::create('user_roles', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('role_id');
            $t->timestamps();
        });
        Schema::create('role_permissions', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('permission_id');
            $t->timestamps();
        });

        // Dibaca layout/middleware Evaluasi Well di setiap request.
        $this->tabelDariModel(\App\Models\EvaluasiWellMitraAssignment::class);
        $this->tabelDariModel(\App\Models\EvaluasiWellMitraAssignmentScope::class);
        $this->tabelDariModel(\App\Models\CctvData::class);
        $this->tabelDariModel(\App\Models\IntervensiControlRoom::class);
        $this->tabelDariModel(\App\Models\IntervensiAreaKerja::class);
        $this->tabelDariModel(\App\Models\DailyOperationPlan::class);
        Schema::create('intervensi_control_room_cctv', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('intervensi_id');
            $t->unsignedBigInteger('cctv_id');
            $t->boolean('status_done')->default(false);
            $t->text('resolution')->nullable();
            $t->text('evidence_path')->nullable();
            $t->timestamps();
        });
        Schema::create('vw_user', function (Blueprint $t): void {
            foreach (['id', 'username', 'nama', 'nik', 'email', 'selular'] as $kolom) {
                $t->string($kolom)->nullable();
            }
            $t->integer('is_active')->default(1);
        });
    }

    /** Kolom diambil dari $fillable, cukup untuk menguji aturan akses. */
    private function tabelDariModel(string $kelas): void
    {
        $model = new $kelas;
        Schema::create($model->getTable(), function (Blueprint $t) use ($model): void {
            $t->id();
            foreach ($model->getFillable() as $kolom) {
                $t->text($kolom)->nullable();
            }
            $t->timestamps();
        });
    }
}
