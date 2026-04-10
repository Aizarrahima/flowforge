<?php

namespace App\Services\Workflow;

class DagSorter
{
    /**
     * Topological sort menggunakan Kahn's Algorithm.
     * Returns step IDs dalam urutan eksekusi yang benar.
     */
    public function sort(array $steps): array
    {
        $inDegree = [];
        $graph = [];
        $order = [];
        $queue = [];

        // Init semua step
        foreach ($steps as $step) {
            $id = $step['id'];
            $inDegree[$id] = 0;
            $graph[$id] = [];
        }

        // Hitung in-degree tiap step
        // In-degree = jumlah dependency yang harus selesai dulu
        foreach ($steps as $step) {
            foreach ($step['depends_on'] ?? [] as $dep) {
                $graph[$dep][] = $step['id'];
                $inDegree[$step['id']]++;
            }
        }

        // Masukkan semua step yang tidak punya dependency ke queue
        foreach ($inDegree as $id => $degree) {
            if ($degree === 0) {
                $queue[] = $id;
            }
        }

        // Proses queue
        while (!empty($queue)) {
            $current = array_shift($queue);
            $order[] = $current;

            // Kurangi in-degree step berikutnya
            foreach ($graph[$current] as $neighbor) {
                $inDegree[$neighbor]--;

                // Kalau in-degree jadi 0, siap dieksekusi
                if ($inDegree[$neighbor] === 0) {
                    $queue[] = $neighbor;
                }
            }
        }

        return $order;
    }

    /**
     * Kelompokkan step yang bisa jalan BERSAMAAN (paralel)
     * Returns array of groups, tiap group bisa dieksekusi paralel
     */
    public function getParallelGroups(array $steps): array
    {
        $inDegree = [];
        $graph = [];
        $groups = [];

        foreach ($steps as $step) {
            $id = $step['id'];
            $inDegree[$id] = 0;
            $graph[$id] = [];
        }

        foreach ($steps as $step) {
            foreach ($step['depends_on'] ?? [] as $dep) {
                $graph[$dep][] = $step['id'];
                $inDegree[$step['id']]++;
            }
        }

        // Grouping berdasarkan level
        while (count($inDegree) > 0) {
            // Ambil semua step yang siap dieksekusi sekarang
            $readyNow = array_keys(array_filter($inDegree, fn($d) => $d === 0));

            if (empty($readyNow)) break;

            $groups[] = $readyNow;

            // Hapus dari inDegree dan update tetangganya
            foreach ($readyNow as $id) {
                unset($inDegree[$id]);
                foreach ($graph[$id] as $neighbor) {
                    $inDegree[$neighbor]--;
                }
            }
        }

        return $groups;
    }
}