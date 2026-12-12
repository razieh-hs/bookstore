<?php

namespace App\Services;

class TfIdfVectorizer
{
    private array $idf = [];
    private int $docCount = 0;

    public function fit(array $documents): void
    {
        $this->idf = [];
        $this->docCount = count($documents);
        if ($this->docCount === 0) return;

        $df = [];
        foreach ($documents as $tokens) {
            foreach (array_unique(array_keys($tokens)) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        foreach ($df as $term => $freq) {
            $this->idf[$term] = log(($this->docCount + 1) / ($freq + 1)) + 1;
        }
    }

    public function transform(array $tokensWithWeights): array
    {
        if (empty($tokensWithWeights)) return [];

        $tf = [];
        foreach ($tokensWithWeights as $term => $weight) {
            if (!isset($this->idf[$term])) continue;
            $tf[$term] = ($tf[$term] ?? 0) + $weight;
        }

        $vector = [];
        foreach ($tf as $term => $count) {
            $vector[$term] = (1 + log($count)) * $this->idf[$term];
        }

        return $this->l2Normalize($vector);
    }

    public function cosineSimilarity(array $a, array $b): float
    {
        if (empty($a) || empty($b)) return 0.0;

        $dot = 0.0;
        foreach ($a as $term => $val) {
            if (isset($b[$term])) $dot += $val * $b[$term];
        }

        $normA = 0.0;
        $normB = 0.0;
        foreach ($a as $val) $normA += $val * $val;
        foreach ($b as $val) $normB += $val * $val;

        if ($normA == 0 || $normB == 0) return 0.0;
        return $dot / (sqrt($normA) * sqrt($normB));
    }

    public function l2Normalize(array $vector): array
    {
        if (empty($vector)) return [];

        $norm = 0.0;
        foreach ($vector as $val) $norm += $val * $val;
        $norm = sqrt($norm);

        if ($norm == 0) return [];

        foreach ($vector as $term => $val) {
            $vector[$term] = $val / $norm;
        }
        return $vector;
    }

    public function addVectors(array $a, array $b): array
    {
        foreach ($b as $term => $val) {
            $a[$term] = ($a[$term] ?? 0) + $val;
        }
        return $a;
    }

    public function scaleVector(array $vector, float $factor): array
    {
        foreach ($vector as $term => $val) {
            $vector[$term] = $val * $factor;
        }
        return $vector;
    }
}