<?php

namespace Database\Seeders;

use App\Domain\Catalog\Models\AcademicYear;
use App\Domain\Catalog\Models\Cycle;
use App\Domain\FollowUps\Actions\CloseFollowUp;
use App\Domain\FollowUps\Actions\SaveFollowUp;
use App\Domain\FollowUps\Enums\FollowUpAttendee;
use App\Domain\FollowUps\Enums\FollowUpType;
use App\Domain\FollowUps\Models\FollowUp;
use App\Domain\FollowUps\Support\FollowUpData;
use App\Domain\Identity\Actions\SendStudentAccess;
use App\Domain\Identity\Enums\Role;
use App\Domain\Placements\Actions\ChangeInstructor;
use App\Domain\Placements\Enums\Modality;
use App\Domain\Placements\Enums\PlacementSource;
use App\Domain\Placements\Models\Company;
use App\Domain\Placements\Models\Placement;
use App\Domain\Placements\Models\PlacementTutor;
use App\Domain\Placements\Models\Student;
use App\Domain\Placements\Support\InstructorData;
use App\Domain\Reflections\Models\StudentReflection;
use App\Domain\Reflections\Support\ReflectionMonths;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Data for the Playwright + axe suite (ADR-0014). LOCAL ONLY. DatabaseSeeder (+ DevSeeder) plus:
 *  - admin@dual.test with a known TOTP secret (the test computes the code, SEC-09 stays on);
 *  - admin2@dual.test without 2FA (lands on the 2FA set-up page);
 *  - more placements for tutor1: with instructor, without instructor, with a closed follow-up
 *    flagged as incident, an incomplete one without tutor, and a pending student invitation
 *    whose signed URL is written to storage/app/e2e/invitation.json.
 */
class E2eSeeder extends Seeder
{
    /** Base32 TOTP secret of admin@dual.test (e2e/support/totp.ts uses the same). */
    public const TOTP_SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public function run(): void
    {
        if (! app()->isLocal() && ! app()->runningUnitTests()) {
            throw new RuntimeException('E2eSeeder only runs in the local environment.');
        }

        $this->call(DatabaseSeeder::class);
        if (! User::query()->where('email', 'tutor1@dual.test')->exists()) {
            $this->call(DevSeeder::class);
        }

        $admin = User::query()->where('email', 'admin@dual.test')->firstOrFail();
        $admin->forceFill([
            'two_factor_secret' => encrypt(self::TOTP_SECRET),
            'two_factor_recovery_codes' => encrypt((string) json_encode(['e2e-recovery-0001', 'e2e-recovery-0002'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $admin2 = User::query()->firstOrNew(['email' => 'admin2@dual.test']);
        $admin2->name = 'Jone Administratzailea';
        $admin2->password = DevSeeder::PASSWORD;
        $admin2->active = true;
        $admin2->email_verified_at = now();
        $admin2->save();
        $admin2->syncRoles([Role::Admin->value]);

        $tutor = User::query()->where('email', 'tutor1@dual.test')->firstOrFail();
        $year = AcademicYear::query()->current()->firstOrFail();
        $wag = Cycle::query()->where('code', 'WAG')->firstOrFail();
        $company = Company::query()->where('cif', 'B12345674')->firstOrFail();

        // The DevSeeder student gets an instructor in force since the start of the year.
        $sample = Placement::query()->whereHas('student', fn ($q) => $q->where('user_id', User::query()->where('email', 'ikaslea@dual.test')->value('id')))->firstOrFail();
        app(ChangeInstructor::class)($sample, new InstructorData('Miren', 'Instruktorea Etxeberria', '943 000 000', 'miren@adibide.test', 'Garapen arduraduna'), $tutor, $year->starts_on);

        // E12: a submitted reflection of last month for the sample student (tutor tab, RF-SEG-03).
        $lastMonth = ReflectionMonths::of(CarbonImmutable::now()->startOfMonth()->subMonth());
        if (ReflectionMonths::belongsTo($sample, $lastMonth)) {
            $reflection = StudentReflection::query()->firstOrNew(['placement_id' => $sample->id, 'month' => $lastMonth]);
            $reflection->fill([
                'answers' => ['done' => 'Web orri baten formularioak egin ditut.', 'learned' => 'Laravel eta Livewire.', 'difficulties' => 'Proben idazketa.'],
                'rating' => 4,
                'wants_meeting' => false,
            ]);
            $reflection->submitted_at = CarbonImmutable::now()->startOfMonth()->subDays(3);
            $reflection->save();
        }

        // E11: WAG catalogue + an active plan with a graded follow-up for the sample student.
        $this->call(PlanningDemoSeeder::class, false, ['placement' => $sample, 'tutor' => $tutor]);

        $mikel = $this->placement('11111111H', 'Mikel', 'Lasa', $wag, $year, $company, $tutor, Modality::Orokorra);

        $leire = $this->placement('22222222J', 'Leire', 'Arana', $wag, $year, $company, $tutor);
        app(ChangeInstructor::class)($leire, new InstructorData('Jon', 'Instruktorea Goikoetxea'), $tutor, $year->starts_on);
        $first = FollowUp::query()->where('placement_id', $leire->id)->where('sequence', 1)->firstOrFail();
        app(SaveFollowUp::class)($first, new FollowUpData(
            heldOn: CarbonImmutable::today()->subDays(3),
            type: FollowUpType::Presential,
            attendees: [FollowUpAttendee::Student, FollowUpAttendee::Instructor],
            observations: 'Ikasleak ondo egiten du lan.',
            incidents: 'Ordutegi arazo bat izan da.',
            agreements: 'Ordutegia berrikusi.',
            hasIncident: true,
        ));
        app(CloseFollowUp::class)($first->refresh(), $tutor);

        // E13/E14: a placement with an active plan, kept for the evaluation and report journeys.
        $ane = $this->placement('55555555K', 'Ane', 'Ebaluazioa', $wag, $year, $company, $tutor);
        app(ChangeInstructor::class)($ane, new InstructorData('Itziar', 'Instruktorea Azpeitia', '943 111 111', 'itziar@adibide.test'), $tutor, $year->starts_on);
        $this->call(PlanningDemoSeeder::class, false, ['placement' => $ane, 'tutor' => $tutor]);

        // Incomplete: no tutor (admin lists).
        $this->placement('33333333P', 'Jon', 'Tutorgabe', $wag, $year, $company, null);

        // Pending student invitation (activation screen).
        $unai = $this->placement('44444444A', 'Unai', 'Gonzalez', $wag, $year, $company, $tutor, email: 'unai@dual.test');
        $issued = app(SendStudentAccess::class)($unai, $tutor);

        File::ensureDirectoryExists(storage_path('app/e2e'));
        File::put(storage_path('app/e2e/invitation.json'), (string) json_encode([
            'url' => $issued->url,
            'email' => 'unai@dual.test',
            'mikel' => $mikel->id,
            'leire' => $leire->id,
            'sample' => $sample->id,
            'ane' => $ane->id,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function placement(string $dni, string $first, string $last, Cycle $cycle, AcademicYear $year, Company $company, ?User $tutor, Modality $modality = Modality::Intentsiboa, ?string $email = null): Placement
    {
        $student = Student::query()->whereDni($dni)->first() ?? new Student(['dni' => $dni]);
        $student->fill(['first_name' => $first, 'last_name_1' => $last, 'last_name_2' => null, 'sex' => 'M', 'email' => $email]);
        $student->save();

        $placement = Placement::query()->firstOrNew(['student_id' => $student->id, 'academic_year_id' => $year->id]);
        $placement->fill([
            'cycle_id' => $cycle->id,
            'company_id' => $company->id,
            'modality' => $modality,
            'source' => PlacementSource::Manual,
            'starts_on' => $year->starts_on,
            'ends_on' => $year->ends_on,
        ]);
        $placement->tutor_id = $tutor?->id;
        $placement->save();

        if ($tutor !== null) {
            PlacementTutor::query()->firstOrCreate(
                ['placement_id' => $placement->id, 'user_id' => $tutor->id],
                ['from_date' => $year->starts_on],
            );
        }

        return $placement->refresh();
    }
}
