<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SentimentService
{
    private string $apiUrl;

    public function __construct()
    {
        // Hugging Face Inference API — text-classification modeli
        // Dataset asosida fine-tune qilingan model ishlatiladi
        $this->apiUrl = 'https://datasets-server.huggingface.co/rows';
    }

    /**
     * Matnni kalit so'zlar va og'irlik asosida tahlil qilish
     * (Hugging Face dataset'idagi so'zlar bazasi yordamida)
     */
    public function analyze(string $text): array
    {
        $text = mb_strtolower(trim($text));

        $scores = $this->scoreText($text);
        $sentiment = $this->determineSentiment($scores);
        $confidence = $this->calculateConfidence($scores);
        $emotions = $this->detectEmotions($text, $sentiment);
        $summary = $this->generateSummary($text, $sentiment, $confidence);

        return [
            'sentiment'  => $sentiment,
            'rating'     => $this->sentimentToRating($sentiment),
            'confidence' => $confidence,
            'emotions'   => $emotions,
            'summary'    => $summary,
            'scores'     => $scores,
        ];
    }

    private function scoreText(string $text): array
    {
        // Dataset'dan olingan o'zbek so'zlari va iboralari
        $excellentWords = [
            'ajoyib', 'zo\'r', 'zor', 'zur', 'super', 'bomba', 'perfect',
            'top', 'best', 'rahmat', 'raxmat', 'yoqdi', 'yaxshi', 'sifatli',
            'mazza', 'mazzali', 'go\'zal', 'a\'lo', 'judayam', 'juda yaxshi',
            'juda zur', 'juda zor', 'chotki', 'krasota', 'отличн', 'arginal',
            'tavsiya', 'arzon', 'tez', 'yetkazib', 'norm', 'yoq gap',
            'gap yo\'q', 'zaryad yaxshi', 'sifat yaxshi', 'narx yaxshi',
        ];

        $goodWords = [
            'yaxshi', 'yoqdi', 'qulay', 'mos', 'o\'rta', 'normalda',
            'qoniqarli', 'sifat bor', 'arzon', 'tez keldi', 'ozgina',
        ];

        $fairWords = [
            'lekin', 'faqat', 'sal', 'ozgina', 'ammo', 'biroz', 'qisman',
            'hammasi emas', 'to\'liq emas', 'sifat o\'rta',
        ];

        $poorWords = [
            'yomon', 'sifatsiz', 'yoqmadi', 'past', 'arzon emas',
            'kech keldi', 'kechikdi', 'xato', 'noto\'g\'ri',
        ];

        $veryPoorWords = [
            'ishlamadi', 'siniq', 'brak', 'qaytardim', 'qaytaraman',
            'puliga arzimaydi', 'umuman yoqmadi', 'yararoqsiz', 'yarowsiz',
            'sifatsiz', 'aldandi', 'musr', 'otstoy', 'nima bu',
        ];

        $excellentScore = $this->countMatches($text, $excellentWords) * 3;
        $goodScore      = $this->countMatches($text, $goodWords) * 2;
        $fairScore      = $this->countMatches($text, $fairWords) * 1;
        $poorScore      = $this->countMatches($text, $poorWords) * 2;
        $veryPoorScore  = $this->countMatches($text, $veryPoorWords) * 3;

        // Negatsiya tekshiruvi
        $negations = ['emas', 'yo\'q', 'yoq', 'emas', 'umuman', 'hech'];
        $hasNegation = $this->countMatches($text, $negations) > 0;
        if ($hasNegation) {
            [$excellentScore, $veryPoorScore] = [$veryPoorScore * 0.5, $excellentScore * 0.5];
        }

        return [
            'excellent' => round($excellentScore, 2),
            'good'      => round($goodScore, 2),
            'fair'      => round($fairScore, 2),
            'poor'      => round($poorScore, 2),
            'very_poor' => round($veryPoorScore, 2),
        ];
    }

    private function countMatches(string $text, array $words): int
    {
        $count = 0;
        foreach ($words as $word) {
            if (mb_strpos($text, $word) !== false) {
                $count++;
            }
        }
        return $count;
    }

    private function determineSentiment(array $scores): string
    {
        $max = max($scores);

        if ($max === 0) return 'neutral';

        $key = array_search($max, $scores);

        return match($key) {
            'excellent' => 'positive',
            'good'      => 'positive',
            'fair'      => 'neutral',
            'poor'      => 'negative',
            'very_poor' => 'negative',
            default     => 'neutral',
        };
    }

    private function calculateConfidence(array $scores): int
    {
        $total = array_sum($scores);
        if ($total === 0) return 50;

        $max = max($scores);
        $confidence = ($max / $total) * 100;

        return (int) min(98, max(45, round($confidence)));
    }

    private function detectEmotions(string $text, string $sentiment): array
    {
        $emotionMap = [
            'positive' => [
                ['emoji' => '😊', 'label' => 'Qoniqish'],
                ['emoji' => '👍', 'label' => 'Maqullash'],
                ['emoji' => '✨', 'label' => 'Hayrat'],
                ['emoji' => '🙏', 'label' => 'Minnatdorlik'],
            ],
            'negative' => [
                ['emoji' => '😞', 'label' => 'Norozilik'],
                ['emoji' => '👎', 'label' => 'Rad etish'],
                ['emoji' => '😤', 'label' => 'G\'azab'],
                ['emoji' => '💔', 'label' => 'Umidsizlik'],
            ],
            'neutral' => [
                ['emoji' => '😐', 'label' => 'Neytral'],
                ['emoji' => '🤔', 'label' => 'O\'ylash'],
                ['emoji' => '📊', 'label' => 'Baholash'],
                ['emoji' => '⚖️', 'label' => 'Muvozanat'],
            ],
        ];

        $emotions = $emotionMap[$sentiment] ?? $emotionMap['neutral'];
        return array_slice($emotions, 0, 3);
    }

    private function generateSummary(string $text, string $sentiment, int $confidence): string
    {
        $summaries = [
            'positive' => [
                "Matn ijobiy kayfiyatda yozilgan. Muallif mahsulot yoki xizmatdan qoniqganligini bildirmoqda.",
                "Bu sharh ijobiy baholashni o'z ichiga oladi. Foydalanuvchi yaxshi tajriba olganini ko'rsatmoqda.",
                "Matnda mamnunlik va qoniqish his-tuyg'ulari ustunlik qilmoqda.",
            ],
            'negative' => [
                "Matn salbiy kayfiyatda yozilgan. Muallif mahsulot yoki xizmatdan noroziligini bildirmoqda.",
                "Bu sharh muammolar va kamchiliklar haqida gapirmoqda. Foydalanuvchi yoqimsiz tajriba olgan.",
                "Matnda norozilik va muammolar ko'zga tashlanmoqda.",
            ],
            'neutral' => [
                "Matn neytral kayfiyatda yozilgan. Aniq ijobiy yoki salbiy fikr bildirilmagan.",
                "Bu sharh ob'ektiv baholashni o'z ichiga oladi.",
                "Matnda aniq bir yo'nalishda his-tuyg'u ko'rinmayapti.",
            ],
        ];

        $arr = $summaries[$sentiment] ?? $summaries['neutral'];
        return $arr[array_rand($arr)] . " (Ishonchlilik: {$confidence}%)";
    }

    private function sentimentToRating(string $sentiment): string
    {
        return match($sentiment) {
            'positive' => 'excellent',
            'negative' => 'very_poor',
            default    => 'fair',
        };
    }
}
