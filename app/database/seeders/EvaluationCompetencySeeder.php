<?php

namespace Database\Seeders;

use App\Domain\Evaluation\Models\EvaluationCompetency;
use Illuminate\Database\Seeder;

/**
 * The 5 personal and social competencies of the official ficha (RF-EVA-03, sheet 3
 * "GAITASUN PERTSONALEN ETA GIZARTE GAITASUNEN EBALUAZIOA / EVALUACIÓN DE LAS COMPETENCIAS
 * PERSONALES Y SOCIALES").
 *
 * Source: the current Excel template transcribed in "Prompt-a Aplikazioa.md" (Ebaluazio orria).
 * The texts are LITERAL (not provisional). Only typographical fixes from the transcription:
 * trailing full stops dropped, hyphenation of
 * "responsabili- dad" / "co- munica" joined, the missing ")" after "teknologikoak…" and
 * "tecnológicos…." added/normalised. One doubt kept as in the original and to be confirmed by
 * the centre: "jarrera batere profesionala" (Basque) vs. "actitudes poco profesionales" (Spanish).
 *
 * Bands follow the columns of the ficha: each descriptor spans the grade boxes under it,
 * 0–2 · 3–4 · 5–7 · 8–9 · 10 (the same anchors as the 0 · 3 · 5 · 8 · 10 learning-outcome scale).
 *
 * Idempotent (updateOrCreate by position): safe to run in every environment.
 */
class EvaluationCompetencySeeder extends Seeder
{
    /** @var list<array{int, int}> */
    private const BANDS = [[0, 2], [3, 4], [5, 7], [8, 9], [10, 10]];

    public function run(): void
    {
        foreach (self::competencies() as $position => $competency) {
            $descriptors = [];
            foreach ($competency['descriptors'] as $i => [$eu, $es]) {
                $descriptors[] = ['min' => self::BANDS[$i][0], 'max' => self::BANDS[$i][1], 'eu' => $eu, 'es' => $es];
            }

            EvaluationCompetency::query()->updateOrCreate(
                ['position' => $position + 1],
                [
                    'key' => $competency['key'],
                    'name_eu' => $competency['eu'],
                    'name_es' => $competency['es'],
                    'descriptors' => $descriptors,
                    'active' => true,
                ],
            );
        }
    }

    /**
     * @return list<array{key: string, eu: string, es: string, descriptors: list<array{string, string}>}>
     */
    public static function competencies(): array
    {
        return [
            [
                'key' => 'initiative',
                'eu' => 'Ekimena',
                'es' => 'Iniciativa',
                'descriptors' => [
                    ['Arazoen aurrean ez du erabakirik hartzen', 'Ante los problemas no toma decisiones'],
                    ['Arazoen aurrean batzuetan ekimena du', 'Ante los problemas presenta resolución a veces'],
                    ['Zerbait eskatzen zaionean laguntzeko jarrera azaltzen du', 'Cuando se le pide muestra disposición'],
                    ['Arazoen aurrean ekimena erakusten du', 'Manifiesta iniciativa ante los problemas'],
                    ['Eredugarria da arazoen aurrean', 'Es ejemplar ante problemas'],
                ],
            ],
            [
                'key' => 'method',
                'eu' => 'Lanaren garapen metodikoa, antolaketa eta ordena',
                'es' => 'Desarrollo metódico del trabajo, organización y orden',
                'descriptors' => [
                    ['Batere ez', 'En absoluto'],
                    ['Noizean behin', 'Los aplica de forma irregular'],
                    ['Eskatzen zaionean', 'Los aplica cuando se le pide'],
                    ['Ohiko eran aplikatzen ditu', 'Los aplica de forma regular'],
                    ['Eredugarria da', 'Es ejemplar por su rigor en la aplicación'],
                ],
            ],
            [
                'key' => 'adaptation',
                'eu' => 'Aldaketetara egokitzeko gaitasuna (antolakuntzakoak, teknologikoak…)',
                'es' => 'Capacidad de adaptación al cambio (organizativos, tecnológicos…)',
                'descriptors' => [
                    ['Arazo handiak (lan egiteko modu berrira, lanpostu berrira… egokitzeko)', 'Gran dificultad para adaptarse a una nueva manera de trabajar, a un nuevo puesto o a un cambio'],
                    ['Zailtasunak ditu', 'Tiene dificultades'],
                    ['Eskatzen zaionean', 'Cuando se le pide'],
                    ['Naturaltasunez egokitzen da', 'Se adapta con naturalidad'],
                    ['Gaitasun handia', 'Gran capacidad'],
                ],
            ],
            [
                'key' => 'involvement',
                'eu' => 'Inplikazioa eta erantzukizuna',
                'es' => 'Implicación y responsabilidad',
                'descriptors' => [
                    ['Ez ditu helburuak betetzen, jarrera batere profesionala', 'No cumple los objetivos y tiene actitudes poco profesionales'],
                    ['Irregularra da, batzuetan jarrera desegokia', 'Es irregular en el alcance'],
                    ['Esaten eta eskatzen zaionean, helburuak lortzen ditu eta arduratsua da', 'Cuando se le dice o se le pide, alcanza los objetivos y actúa de forma responsable'],
                    ['Ohiko eran helburuak lortzen ditu eta arduratsua da', 'Es regular en el logro de los objetivos y actúa con responsabilidad'],
                    ['Eredugarria da, efikazia handikoa eta oso arduratsua', 'Es un ejemplo a seguir por su eficacia y por su forma responsable de actuar con el equipo y con las tareas'],
                ],
            ],
            [
                'key' => 'teamwork',
                'eu' => 'Talde-lana',
                'es' => 'Trabajo en equipo',
                'descriptors' => [
                    ['Batere ez, erabakiak hartzeko orduan ez du kontsultatzen', 'En absoluto, no consulta a la hora de tomar decisiones'],
                    ['Noizean behin', 'De forma irregular'],
                    ['Zirkunstantziak eskatzen dutenean bai', 'Cuando las circunstancias lo exigen cumple'],
                    ['Ohiko eran talde lanean moldatzen da', 'De manera regular sabe trabajar en equipo'],
                    ['Eredugarria da talde-lanean (besteei entzuten daki, talde erabakiak hartzen ditu)', 'Es un ejemplo en la manera de trabajar en equipo (escucha activa, decisiones grupales, comunica)'],
                ],
            ],
        ];
    }
}
