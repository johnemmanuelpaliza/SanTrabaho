<?php
/**
 * Matching.php
 * Reusable job–jobseeker matching algorithm.
 * Score breakdown (0–100):
 *   - Skills overlap:   60 pts max
 *   - Education level:  20 pts max
 *   - Experience years: 20 pts max
 */
class Matching {

    private static array $eduRank = [
        'High School'       => 1,
        'Vocational'        => 2,
        'College Level'     => 3,
        "Bachelor's Degree" => 4,
        "Master's Degree"   => 5,
    ];

    /**
     * @param array $jobseekerSkillIds  array of skill_id (int) na taglay ng jobseeker
     * @param array $jobSkillIds        array of skill_id (int) na required ng job
     * @param string $jobseekerEdu      education_level ng jobseeker
     * @param string $jobEdu            minimum education_level required ng job
     * @param int $jobseekerExp         experience_years ng jobseeker
     * @param int $jobMinExp            min_experience_years required ng job
     * @return int match score, 0–100
     */
    public static function breakdown(
        array $jobseekerSkillIds,
        array $jobSkillIds,
        string $jobseekerEdu,
        string $jobEdu,
        int $jobseekerExp,
        int $jobMinExp
    ): array {
        // --- Skills overlap (60 pts) ---
        $skillScore = 0;
        if (!empty($jobSkillIds)) {
            $matched = count(array_intersect($jobseekerSkillIds, $jobSkillIds));
            $skillScore = ($matched / count($jobSkillIds)) * 60;
        }

        // --- Education level (20 pts) ---
        $jsRank  = self::$eduRank[$jobseekerEdu] ?? 1;
        $jobRank = self::$eduRank[$jobEdu] ?? 1;
        $eduScore = $jsRank >= $jobRank ? 20 : max(0, 20 - (($jobRank - $jsRank) * 7));

        // --- Experience years (20 pts) ---
        if ($jobMinExp <= 0) {
            $expScore = 20;
        } elseif ($jobseekerExp >= $jobMinExp) {
            $expScore = 20;
        } else {
            $expScore = max(0, ($jobseekerExp / $jobMinExp) * 20);
        }

        return [
            'skills'           => round($skillScore, 1),
            'education'        => round($eduScore, 1),
            'experience'       => round($expScore, 1),
            'total'            => (int) round($skillScore + $eduScore + $expScore),
            'max'              => ['skills' => 60, 'education' => 20, 'experience' => 20],
            'meets_education'  => $jsRank >= $jobRank,
            'meets_experience' => $jobMinExp <= 0 || $jobseekerExp >= $jobMinExp,
        ];
    }

    /** Wrapper — ginagamit ng suggestions list at ng ibang pages. */
    public static function calculateScore(
        array $jobseekerSkillIds,
        array $jobSkillIds,
        string $jobseekerEdu,
        string $jobEdu,
        int $jobseekerExp,
        int $jobMinExp
    ): int {
        return self::breakdown($jobseekerSkillIds, $jobSkillIds, $jobseekerEdu, $jobEdu, $jobseekerExp, $jobMinExp)['total'];
    }
}