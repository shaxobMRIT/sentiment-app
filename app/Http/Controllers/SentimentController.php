<?php

namespace App\Http\Controllers;

use App\Models\SentimentHistory;
use App\Services\SentimentService;
use Illuminate\Http\Request;

class SentimentController extends Controller
{
    public function __construct(private SentimentService $service) {}

    public function index()
    {
        $history = SentimentHistory::latest()->take(10)->get();
        $stats   = $this->getStats();
        return view('sentiment.index', compact('history', 'stats'));
    }

    public function analyze(Request $request)
    {
        $request->validate([
            'text' => ['required', 'string', 'min:2', 'max:2000'],
        ], [
            'text.required' => 'Iltimos, matn kiriting.',
            'text.min'      => 'Matn kamida 2 ta belgidan iborat bo\'lishi kerak.',
            'text.max'      => 'Matn 2000 belgidan oshmasligi kerak.',
        ]);

        try {
            $result = $this->service->analyze($request->text);

            $record = SentimentHistory::create([
                'text'       => $request->text,
                'sentiment'  => $result['sentiment'],
                'confidence' => $result['confidence'],
                'emotions'   => $result['emotions'],
                'summary'    => $result['summary'],
            ]);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'id'      => $record->id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(SentimentHistory $sentimentHistory)
    {
        $sentimentHistory->delete();
        return response()->json(['success' => true]);
    }

    private function getStats(): array
    {
        return [
            'total'    => SentimentHistory::count(),
            'positive' => SentimentHistory::where('sentiment', 'positive')->count(),
            'negative' => SentimentHistory::where('sentiment', 'negative')->count(),
            'neutral'  => SentimentHistory::where('sentiment', 'neutral')->count(),
        ];
    }
}
