<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Traits\VectorizesContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class FaqController extends Controller
{
    use VectorizesContent;

    public function index()
    {
        return response()->json(Faq::orderBy('sort_order', 'asc')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string|max:255',
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $faq = Faq::create($validated);
        $this->syncFaqEmbedding($faq);

        return response()->json($faq, 201);
    }

    public function show($id)
    {
        return response()->json(Faq::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $faq = Faq::findOrFail($id);

        $validated = $request->validate([
            'category' => 'sometimes|required|string|max:255',
            'question' => 'sometimes|required|string|max:255',
            'answer' => 'sometimes|required|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $faq->update($validated);
        $this->syncFaqEmbedding($faq);

        return response()->json($faq);
    }

    public function destroy($id)
    {
        Faq::findOrFail($id)->delete();
        return response()->json(['status' => 'success']);
    }

    private function syncFaqEmbedding(Faq $faq): void
    {
        try {
            if (!Schema::hasColumn('faqs', 'embedding')) {
                return;
            }
            $textToEmbed = "Category: {$faq->category}. Question: {$faq->question} Answer: {$faq->answer}";
            $embedding = $this->getGeminiEmbedding($textToEmbed);

            if ($embedding) {
                $faq->update(['embedding' => $embedding]);
            }
        } catch (\Throwable $e) {
            Log::warning('Skipped FAQ embedding sync: ' . $e->getMessage());
        }
    }
}
