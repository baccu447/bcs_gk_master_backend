<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Question;
use App\Models\Category;

class FetchDailyQuestions extends Command
{
    protected $signature = 'ai:fetch-daily-questions';
    protected $description = 'Fetch 10 fresh GK questions from Gemini API and insert into DB';

    public function handle()
    {
        $this->info('Fetching questions from Gemini API...');

        $apiKey = env('GEMINI_API_KEY');
        if (!$apiKey) {
            $this->error('GEMINI_API_KEY is not set.');
            return;
        }

        $category = Category::firstOrCreate(['name' => 'Daily Quiz'], ['icon_url' => '', 'is_active' => true]);

        // Prompt for Gemini
        $prompt = "Generate 10 multiple-choice general knowledge questions suitable for BCS exam preparation. Return ONLY a valid JSON array of objects without any markdown formatting. Each object must have these exact keys: 'question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer' (which must be 'A', 'B', 'C', or 'D'), and 'explanation'.";

        $response = Http::post("https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}", [
            'contents' => [
                ['parts' => [['text' => $prompt]]]
            ]
        ]);

        if ($response->successful()) {
            $data = $response->json();
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            
            // Try to parse JSON from the response text
            $text = str_replace(['```json', '```'], '', $text);
            $questions = json_decode(trim($text), true);

            if (is_array($questions)) {
                foreach ($questions as $q) {
                    Question::create([
                        'category_id' => $category->id,
                        'question_text' => $q['question_text'],
                        'option_a' => $q['option_a'],
                        'option_b' => $q['option_b'],
                        'option_c' => $q['option_c'],
                        'option_d' => $q['option_d'],
                        'correct_answer' => $q['correct_answer'],
                        'explanation' => $q['explanation'],
                        'type' => 'daily_quiz',
                        'difficulty' => 'medium',
                        'ai_generated_metadata' => json_encode(['source' => 'gemini-pro', 'prompt_ref' => 'daily_bcs_10']),
                    ]);
                }
                $this->info('Successfully inserted 10 fresh GK questions.');
            } else {
                $this->error('Failed to parse JSON response.');
            }
        } else {
            $this->error('Failed to connect to Gemini API.');
        }
    }
}
