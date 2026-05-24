<?php

namespace App\Services;

use App\Repositories\FootballMatchRepositoryInterface;
use App\Repositories\TeamRepositoryInterface;

class FixtureService implements FixtureServiceInterface
{
    public function __construct(
        private TeamRepositoryInterface $teamRepository,
        private FootballMatchRepositoryInterface $matchRepository
    ) {}

    /**
     * Mevcut fikstürü silip rastgele yeni bir çift devreli fikstür üretir.
     *
     * - Eşleşmeler round-robin (circle method) ile kurulur: herkes herkesle 2 kez.
     * - İlk devrede ev/deplasman rastgele atanır, ikinci devre bunun tersidir.
     * - Üretilen haftalar rastgele sıralanır, böylece her çağrı farklı dağılım verir.
     */
    public function generateFixture(): void
    {
        $this->matchRepository->deleteAll();

        $teamIds = $this->teamRepository->all()->pluck('id')->toArray();
        shuffle($teamIds);

        // İlk devre: tek devreli round-robin -> her round bir haftalık eşleşme listesi
        $firstHalf = $this->roundRobinRounds($teamIds);

        // Ev sahibi/deplasman'ı her eşleşmede rastgele belirle
        foreach ($firstHalf as &$round) {
            foreach ($round as &$pair) {
                if (mt_rand(0, 1) === 1) {
                    $pair = [$pair[1], $pair[0]];
                }
            }
        }
        unset($round, $pair);

        // İkinci devre: aynı eşleşmeler, ev sahibi-deplasman terslenmiş
        $secondHalf = [];
        foreach ($firstHalf as $round) {
            $mirrored = [];
            foreach ($round as $pair) {
                $mirrored[] = [$pair[1], $pair[0]];
            }
            $secondHalf[] = $mirrored;
        }

        // Tüm haftaları birleştir ve sıralamayı rastgeleleştir
        $rounds = array_merge($firstHalf, $secondHalf);
        shuffle($rounds);

        $week = 1;
        foreach ($rounds as $round) {
            foreach ($round as [$homeId, $awayId]) {
                $this->matchRepository->create([
                    'week' => $week,
                    'home_team_id' => $homeId,
                    'away_team_id' => $awayId,
                    'home_score' => null,
                    'away_score' => null,
                    'played' => false,
                ]);
            }
            $week++;
        }
    }

    /**
     * Circle method ile tek devreli round-robin üretir.
     *
     * İlk takım sabit kalır, diğerleri her turda döndürülür. n takım için
     * n-1 round döner; her round'da n/2 eşleşme bulunur ([home, away]).
     *
     * @param  array<int>  $teamIds
     * @return array<int, array<int, array{0: int, 1: int}>>
     */
    private function roundRobinRounds(array $teamIds): array
    {
        $n = count($teamIds);
        $arr = $teamIds;
        $rounds = [];

        for ($r = 0; $r < $n - 1; $r++) {
            $round = [];
            for ($i = 0; $i < $n / 2; $i++) {
                $round[] = [$arr[$i], $arr[$n - 1 - $i]];
            }
            $rounds[] = $round;

            // İlk eleman sabit; geri kalanları saat yönünde döndür
            $fixed = array_shift($arr);
            $last = array_pop($arr);
            array_unshift($arr, $last);
            array_unshift($arr, $fixed);
        }

        return $rounds;
    }
}
