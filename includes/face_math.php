<?php
declare(strict_types=1);

/**
 * Pure PHP biometric vector math utilities for AI-SAMS.
 *
 * Supports two 128-D face embedding models:
 *  - faceapi-128d (in-browser face-api.js ResNet-34): Euclidean distance (lower = closer)
 *  - sface-128d   (Python OpenCV YuNet + SFace ONNX): Cosine similarity (higher = closer)
 */

const SAMS_SUPPORTED_FACE_MODELS = ['faceapi-128d', 'sface-128d'];
const SAMS_EMBEDDING_DIM = 128;

function sams_is_supported_model(string $model): bool
{
    return in_array($model, SAMS_SUPPORTED_FACE_MODELS, true);
}

/**
 * Validate and coerce a 128-D numeric embedding vector.
 *
 * @param mixed $raw
 * @return array<int, float>
 */
function sams_validate_embedding($raw, int $expectedDim = SAMS_EMBEDDING_DIM): array
{
    if (!is_array($raw) || count($raw) !== $expectedDim) {
        throw new InvalidArgumentException("Embedding must be an array of exactly {$expectedDim} finite numbers.");
    }

    $vector = [];
    foreach ($raw as $val) {
        if (!is_int($val) && !is_float($val) && !(is_string($val) && is_numeric($val))) {
            throw new InvalidArgumentException('Embedding contains a non-numeric element.');
        }
        $floatVal = (float) $val;
        if (!is_finite($floatVal)) {
            throw new InvalidArgumentException('Embedding contains NaN or infinite values.');
        }
        $vector[] = $floatVal;
    }

    return $vector;
}

/**
 * Compute L2 norm of a vector.
 *
 * @param array<int, float> $v
 */
function sams_l2_norm(array $v): float
{
    $sum = 0.0;
    foreach ($v as $x) {
        $sum += $x * $x;
    }
    return sqrt($sum);
}

/**
 * Return an L2-normalized copy of a vector.
 *
 * @param array<int, float> $v
 * @return array<int, float>
 */
function sams_l2_normalize(array $v): array
{
    $norm = sams_l2_norm($v);
    if ($norm <= 1e-12) {
        throw new InvalidArgumentException('Embedding vector has zero magnitude.');
    }

    $out = [];
    foreach ($v as $x) {
        $out[] = $x / $norm;
    }
    return $out;
}

/**
 * Average multiple validated embeddings (e.g., 3 webcam samples during student enrollment).
 *
 * @param array<int, array<int, float>> $samples
 * @return array<int, float>
 */
function sams_average_embeddings(array $samples, bool $l2Normalize = false): array
{
    if (count($samples) === 0) {
        throw new InvalidArgumentException('At least one embedding sample is required.');
    }

    $validated = [];
    foreach ($samples as $sample) {
        $validated[] = sams_validate_embedding($sample);
    }

    $dim = count($validated[0]);
    $count = count($validated);
    $avg = array_fill(0, $dim, 0.0);

    foreach ($validated as $vec) {
        for ($i = 0; $i < $dim; $i++) {
            $avg[$i] += $vec[$i];
        }
    }

    for ($i = 0; $i < $dim; $i++) {
        $avg[$i] /= $count;
    }

    return $l2Normalize ? sams_l2_normalize($avg) : $avg;
}

/**
 * Euclidean (L2) distance between two equal-length vectors.
 *
 * @param array<int, float> $a
 * @param array<int, float> $b
 */
function sams_euclidean_distance(array $a, array $b): float
{
    $n = count($a);
    if ($n !== count($b) || $n === 0) {
        throw new InvalidArgumentException('Vectors must have equal non-zero length.');
    }

    $sum = 0.0;
    for ($i = 0; $i < $n; $i++) {
        $diff = $a[$i] - $b[$i];
        $sum += $diff * $diff;
    }
    return sqrt($sum);
}

/**
 * Cosine similarity between two equal-length vectors in [-1, 1].
 *
 * @param array<int, float> $a
 * @param array<int, float> $b
 */
function sams_cosine_similarity(array $a, array $b): float
{
    $n = count($a);
    if ($n !== count($b) || $n === 0) {
        throw new InvalidArgumentException('Vectors must have equal non-zero length.');
    }

    $dot = 0.0;
    $normA = 0.0;
    $normB = 0.0;
    for ($i = 0; $i < $n; $i++) {
        $dot += $a[$i] * $b[$i];
        $normA += $a[$i] * $a[$i];
        $normB += $b[$i] * $b[$i];
    }

    $denom = sqrt($normA) * sqrt($normB);
    if ($denom <= 1e-12) {
        return 0.0;
    }
    return $dot / $denom;
}

/**
 * Convert raw metric score into a human-friendly confidence percentage [0, 100].
 */
function sams_score_to_confidence(string $model, float $score, float $threshold): float
{
    if ($model === 'sface-128d') {
        // Cosine similarity: threshold (~0.38) -> ~70%, 1.0 -> 100%
        if ($score <= 0.0) {
            return 0.0;
        }
        $normalized = ($score >= $threshold)
            ? 70.0 + (30.0 * min(1.0, ($score - $threshold) / max(0.01, 1.0 - $threshold)))
            : 70.0 * max(0.0, $score / max(0.01, $threshold));
        return round(max(0.0, min(100.0, $normalized)), 1);
    }

    // Euclidean distance (faceapi-128d): 0.0 -> 100%, threshold (~0.52) -> ~70%, >= 1.0 -> 0%
    if ($score <= $threshold) {
        $normalized = 100.0 - (30.0 * ($score / max(0.01, $threshold)));
    } else {
        $normalized = 70.0 * max(0.0, 1.0 - (($score - $threshold) / max(0.01, 1.0 - $threshold)));
    }
    return round(max(0.0, min(100.0, $normalized)), 1);
}

/**
 * Find the best matching student profile from candidates enrolled in a class.
 *
 * Each candidate must have keys: STUDENT_ID, STUDENT_NAME, STUDENT_EMAIL, EMBEDDING (float[]).
 *
 * @param array<int, float> $probe
 * @param array<int, array<string, mixed>> $candidates
 * @return array<string, mixed>
 */
function sams_find_best_face_match(
    array $probe,
    array $candidates,
    string $model,
    float $threshold
): array {
    $metric = ($model === 'sface-128d') ? 'cosine' : 'euclidean';
    $best = null;
    $bestScore = ($metric === 'cosine') ? -INF : INF;

    foreach ($candidates as $candidate) {
        $emb = $candidate['EMBEDDING'];
        if ($metric === 'cosine') {
            $score = sams_cosine_similarity($probe, $emb);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        } else {
            $score = sams_euclidean_distance($probe, $emb);
            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $candidate;
            }
        }
    }

    if ($best === null) {
        return [
            'matched' => false,
            'metric' => $metric,
            'threshold' => $threshold,
            'score' => null,
            'confidence' => 0.0,
            'candidate' => null,
        ];
    }

    $isMatch = ($metric === 'cosine')
        ? ($bestScore >= $threshold)
        : ($bestScore <= $threshold);

    return [
        'matched' => $isMatch,
        'metric' => $metric,
        'threshold' => $threshold,
        'score' => round($bestScore, 5),
        'confidence' => sams_score_to_confidence($model, $bestScore, $threshold),
        'candidate' => $best,
    ];
}
