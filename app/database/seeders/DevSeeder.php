<?php

namespace Database\Seeders;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Enums\ContractType;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementTutor;
use App\Domain\Placements\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * LOCAL ONLY test accounts (credentials in README.md). Password for all: "dual-garapena-2026".
 * The admin has no 2FA: set DUAL_ADMIN_2FA_REQUIRED=false in .env (honoured only in local).
 */
class DevSeeder extends Seeder
{
    public const PASSWORD = 'dual-garapena-2026';

    public function run(): void
    {
        if (! app()->isLocal() && ! app()->runningUnitTests()) {
            throw new RuntimeException('DevSeeder only runs in the local environment.');
        }

        $this->call(FixtureCyclesSeeder::class);

        $admin = $this->user('admin@dual.test', 'Amaia Administratzailea', [Role::Admin]);
        $tutor1 = $this->user('tutor1@dual.test', 'Iker Tutorea', [Role::Tutor]);
        $this->user('tutor2@dual.test', 'Nerea Tutorea', [Role::Tutor]);
        $studentUser = $this->user('ikaslea@dual.test', 'Ane Ikaslea', [Role::Student]);

        $year = AcademicYear::query()->current()->firstOrFail();
        $wag = Cycle::query()->where('code', 'WAG')->firstOrFail();
        $tutor1->cycles()->syncWithoutDetaching([$wag->id => ['origin' => 'auto']]);

        $company = Company::query()->firstOrCreate(['cif' => 'B12345674'], ['name' => 'Adibide Softwarea S.L.', 'territory' => 'Gipuzkoa']);

        $student = Student::query()->whereDni('12345678Z')->first() ?? new Student(['dni' => '12345678Z']);
        $student->fill(['first_name' => 'Ane', 'last_name_1' => 'Ikaslea', 'last_name_2' => 'Proba', 'sex' => 'M', 'email' => $studentUser->email]);
        $student->user_id = $studentUser->id;
        $student->save();

        $placement = Placement::query()->firstOrNew(['student_id' => $student->id, 'academic_year_id' => $year->id]);
        $placement->fill([
            'cycle_id' => $wag->id,
            'company_id' => $company->id,
            'modality' => Modality::Intentsiboa,
            'contract_type' => ContractType::Beka,
            'source' => PlacementSource::Manual,
            'starts_on' => $year->starts_on,
            'ends_on' => $year->ends_on,
        ]);
        $placement->tutor_id = $tutor1->id;
        $placement->save();

        PlacementTutor::query()->firstOrCreate(
            ['placement_id' => $placement->id, 'user_id' => $tutor1->id],
            ['from_date' => CarbonImmutable::today(), 'assigned_by' => $admin->id],
        );
    }

    /**
     * @param  list<Role>  $roles
     */
    private function user(string $email, string $name, array $roles): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->password = self::PASSWORD;
        $user->active = true;
        $user->email_verified_at = now();
        $user->save();
        $user->syncRoles(array_map(fn (Role $r) => $r->value, $roles));

        return $user;
    }
}
